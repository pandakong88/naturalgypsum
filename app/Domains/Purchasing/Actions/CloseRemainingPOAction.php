<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CloseRemainingPOAction
{
    public function __construct(
        protected ActivityLogService $activityLog
    ) {}

    /**
     * Close remaining undelivered items on a Partially Received PO.
     * Adjusts ordered quantities & PO total to match physically received goods and marks status Received.
     */
    public function execute(Pembelian $pembelian, ?string $alasan = null, ?int $userId = null): Pembelian
    {
        $userId = $userId ?? Auth::id();
        $alasanClean = filled($alasan) ? trim($alasan) : 'Sisa barang tidak dikirim / ditutup oleh manajemen';

        return DB::transaction(function () use ($pembelian, $alasanClean, $userId): Pembelian {
            /** @var Pembelian $lockedPembelian */
            $lockedPembelian = Pembelian::lockForUpdate()
                ->with(['details.produk', 'supplier'])
                ->findOrFail($pembelian->id);

            if ($lockedPembelian->status !== StatusPembelian::Partial) {
                throw new InvalidArgumentException("Hanya PO berstatus 'Diterima Sebagian' yang sisa barangnya dapat ditutup.");
            }

            $oldTotal = (float) $lockedPembelian->total;
            $nilaiDiterima = (float) $lockedPembelian->nilai_diterima;
            $nominalBayar = (float) $lockedPembelian->nominal_bayar;

            if ($nominalBayar > $nilaiDiterima + 0.01) {
                throw new InvalidArgumentException(
                    'Total pembayaran yang sudah dicatat (Rp '.number_format($nominalBayar, 0, ',', '.').') lebih besar dari nilai barang yang sudah diterima (Rp '.number_format($nilaiDiterima, 0, ',', '.').'). Sesuaikan/hapus kelebihan pembayaran terlebih dahulu sebelum menutup sisa PO.'
                );
            }

            $closedSummary = [];

            foreach ($lockedPembelian->details as $detail) {
                $ordered = (float) $detail->jumlah;
                $received = (float) $detail->jumlah_diterima;
                $remaining = max(0.0, round($ordered - $received, 3));

                if ($remaining <= 0.0001) {
                    continue;
                }

                $namaProduk = $detail->produk?->nama ?? "Produk #{$detail->produk_id}";
                $closedSummary[] = "{$namaProduk} (-{$remaining})";

                if ($received <= 0.0001) {
                    $detail->delete();
                } else {
                    $newSubtotal = $detail->nilaiDiterima();
                    $updateDetail = [
                        'jumlah' => $received,
                        'subtotal' => $newSubtotal,
                    ];

                    if ($detail->qty_lembar && $detail->panjang_meter && (float) $detail->panjang_meter > 0) {
                        $updateDetail['qty_lembar'] = round($received / (float) $detail->panjang_meter, 3);
                    }

                    $detail->update($updateDetail);
                }
            }

            $newTotal = round((float) $lockedPembelian->details()->sum('subtotal'), 2);
            $newSisaHutang = max(0.00, round($newTotal - $nominalBayar, 2));
            $newStatusPembayaran = Pembelian::resolveStatusPembayaran(
                status: StatusPembelian::Received,
                total: $newTotal,
                nilaiDiterima: $newTotal,
                nominalBayar: $nominalBayar
            );

            $oldKeterangan = $lockedPembelian->keterangan;
            $noteAddition = '[Sisa PO Ditutup '.now()->format('d/m/Y').": {$alasanClean}]";
            $newKeterangan = trim(($oldKeterangan ? $oldKeterangan.' | ' : '').$noteAddition);

            $lockedPembelian->update([
                'total' => $newTotal,
                'nilai_diterima' => $newTotal,
                'status' => StatusPembelian::Received,
                'sisa_hutang' => $newSisaHutang,
                'status_pembayaran' => $newStatusPembayaran,
                'keterangan' => $newKeterangan,
                'updated_by' => $userId,
            ]);

            $this->activityLog->log(
                action: 'close_remaining_po',
                description: "Menutup sisa barang PO {$lockedPembelian->no_pembelian} ({$lockedPembelian->supplier?->nama_supplier}). Total disesuaikan dari Rp ".number_format($oldTotal, 0, ',', '.').' menjadi Rp '.number_format($newTotal, 0, ',', '.').". Alasan: {$alasanClean}",
                subject: $lockedPembelian,
                oldValues: [
                    'status' => StatusPembelian::Partial->value,
                    'total' => $oldTotal,
                ],
                newValues: [
                    'status' => StatusPembelian::Received->value,
                    'total' => $newTotal,
                    'nilai_diterima' => $newTotal,
                    'sisa_hutang' => $newSisaHutang,
                    'status_pembayaran' => $newStatusPembayaran->value,
                    'closed_items' => $closedSummary,
                    'alasan' => $alasanClean,
                ],
                userId: $userId
            );

            return $lockedPembelian->fresh(['details.produk', 'details.gudang', 'supplier', 'penerima', 'penerimaan.details.produk', 'pembayaran']);
        });
    }
}

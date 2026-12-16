<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\PembayaranPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Support\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordPembayaranPembelianAction
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected ActivityLogService $activityLog
    ) {}

    /**
     * Record a payment (down payment, installment, or settlement) for a purchase invoice.
     */
    public function execute(
        Pembelian $pembelian,
        float $nominal,
        string|Carbon $tanggalBayar,
        string $metodePembayaran = 'transfer',
        ?string $keterangan = null,
        ?int $userId = null
    ): PembayaranPembelian {
        if ($nominal <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih besar dari nol.');
        }

        $tanggal = $tanggalBayar instanceof Carbon ? $tanggalBayar : Carbon::parse($tanggalBayar);
        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($pembelian, $nominal, $tanggal, $metodePembayaran, $keterangan, $userId) {
            /** @var Pembelian $lockedPembelian */
            $lockedPembelian = Pembelian::lockForUpdate()->findOrFail($pembelian->id);

            if ($lockedPembelian->isCancelled()) {
                throw new InvalidArgumentException("Faktur {$lockedPembelian->no_pembelian} sudah dibatalkan dan tidak dapat dibayar.");
            }

            if ($lockedPembelian->isOrdered()) {
                throw new InvalidArgumentException("PO {$lockedPembelian->no_pembelian} belum memiliki barang yang diterima di gudang. Terima barang terlebih dahulu agar tagihan aktif.");
            }

            $tagihanAktif = $lockedPembelian->tagihanAktif();
            $totalPotongRetur = $lockedPembelian->totalPotongRetur();
            $tagihanNetto = max(0.00, round($tagihanAktif - $totalPotongRetur, 2));
            $sisaHutang = max(0.00, round($tagihanNetto - (float) $lockedPembelian->nominal_bayar, 2));
            if ($nominal > $sisaHutang + 0.01) {
                throw new InvalidArgumentException(
                    'Nominal pembayaran (Rp '.number_format($nominal, 0, ',', '.').') melebihi sisa hutang aktif (Rp '.number_format($sisaHutang, 0, ',', '.').').'
                );
            }

            // Deduct supplier credit balance atomically when paying via Saldo Deposit Supplier
            if ($metodePembayaran === 'saldo_kredit') {
                /** @var Supplier $lockedSupplier */
                $lockedSupplier = Supplier::where('id', $lockedPembelian->supplier_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($nominal > (float) $lockedSupplier->saldo_kredit + 0.001) {
                    $tersedia = number_format((float) $lockedSupplier->saldo_kredit, 0, ',', '.');
                    throw new InvalidArgumentException("Saldo deposit supplier tidak mencukupi (Tersedia: Rp {$tersedia}).");
                }

                $lockedSupplier->update([
                    'saldo_kredit' => max(0.00, round((float) $lockedSupplier->saldo_kredit - $nominal, 2)),
                    'updated_by' => $userId,
                ]);
            }

            $noPembayaran = $this->documentNumberService->generate('BYR-PB', (int) $tanggal->format('Y'));

            $pembayaran = PembayaranPembelian::create([
                'pembelian_id' => $lockedPembelian->id,
                'no_pembayaran' => $noPembayaran,
                'tanggal_bayar' => $tanggal->toDateString(),
                'nominal' => $nominal,
                'metode_pembayaran' => $metodePembayaran,
                'keterangan' => $keterangan,
                'created_by' => $userId,
            ]);

            $newNominalBayar = round((float) $lockedPembelian->nominal_bayar + $nominal, 2);
            $newSisaHutang = max(0.00, round($tagihanNetto - $newNominalBayar, 2));

            $newStatusPembayaran = Pembelian::resolveStatusPembayaran(
                status: $lockedPembelian->status,
                total: max(0.00, round((float) $lockedPembelian->total - $totalPotongRetur, 2)),
                nilaiDiterima: $tagihanNetto,
                nominalBayar: $newNominalBayar
            );

            $lockedPembelian->update([
                'nominal_bayar' => $newNominalBayar,
                'sisa_hutang' => $newSisaHutang,
                'status_pembayaran' => $newStatusPembayaran,
                'updated_by' => $userId,
            ]);

            $this->activityLog->log(
                action: 'payment',
                description: "Mencatat pembayaran {$noPembayaran} sebesar Rp ".number_format($nominal, 0, ',', '.')." untuk faktur pembelian {$lockedPembelian->no_pembelian} (Sisa hutang: Rp ".number_format($newSisaHutang, 0, ',', '.').')',
                subject: $pembayaran,
                newValues: [
                    'no_pembayaran' => $noPembayaran,
                    'no_pembelian' => $lockedPembelian->no_pembelian,
                    'nominal' => $nominal,
                    'metode_pembayaran' => $metodePembayaran,
                    'sisa_hutang' => $newSisaHutang,
                    'status_pembayaran' => $newStatusPembayaran->value,
                ],
                userId: $userId
            );

            return $pembayaran;
        });
    }
}

<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\PembayaranPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeletePembayaranPembelianAction
{
    public function __construct(
        protected ActivityLogService $activityLog
    ) {}

    /**
     * Delete/void a single supplier payment record and recalculate purchase debt & status atomically.
     */
    public function execute(Pembelian $pembelian, PembayaranPembelian $pembayaran, ?int $userId = null): Pembelian
    {
        if ($pembelian->isCancelled()) {
            throw new InvalidArgumentException('Tidak dapat menghapus riwayat pembayaran pada transaksi yang sudah dibatalkan.');
        }

        if ((int) $pembayaran->pembelian_id !== (int) $pembelian->id) {
            throw new InvalidArgumentException('Riwayat pembayaran tidak cocok dengan faktur pembelian ini.');
        }

        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($pembelian, $pembayaran, $userId): Pembelian {
            /** @var Pembelian $lockedPembelian */
            $lockedPembelian = Pembelian::lockForUpdate()->findOrFail($pembelian->id);

            if ($lockedPembelian->isCancelled()) {
                throw new InvalidArgumentException('Tidak dapat menghapus riwayat pembayaran pada transaksi yang sudah dibatalkan.');
            }

            /** @var PembayaranPembelian|null $lockedPembayaran */
            $lockedPembayaran = PembayaranPembelian::where('pembelian_id', $lockedPembelian->id)
                ->lockForUpdate()
                ->find($pembayaran->id);

            if (! $lockedPembayaran) {
                throw new InvalidArgumentException('Riwayat pembayaran sudah dihapus atau tidak ditemukan.');
            }

            $oldValues = [
                'no_pembayaran' => $lockedPembayaran->no_pembayaran,
                'tanggal_bayar' => $lockedPembayaran->tanggal_bayar?->toDateString(),
                'nominal' => (float) $lockedPembayaran->nominal,
                'metode_pembayaran' => $lockedPembayaran->metode_pembayaran,
                'keterangan' => $lockedPembayaran->keterangan,
            ];

            $deletedNo = $lockedPembayaran->no_pembayaran;
            $deletedNominal = (float) $lockedPembayaran->nominal;
            $deletedMetode = (string) $lockedPembayaran->metode_pembayaran;

            $lockedPembayaran->delete();

            // Restore supplier credit balance if this deleted payment used Saldo Deposit Supplier
            if ($deletedMetode === 'saldo_kredit' && $deletedNominal > 0.00) {
                /** @var Supplier|null $lockedSupplier */
                $lockedSupplier = Supplier::where('id', $lockedPembelian->supplier_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedSupplier) {
                    $lockedSupplier->update([
                        'saldo_kredit' => round((float) $lockedSupplier->saldo_kredit + $deletedNominal, 2),
                        'updated_by' => $userId,
                    ]);
                }
            }

            $newNominalBayar = round((float) $lockedPembelian->pembayaran()->sum('nominal'), 2);
            $tagihanAktif = $lockedPembelian->tagihanAktif();
            $totalPotongRetur = $lockedPembelian->totalPotongRetur();
            $tagihanNetto = max(0.00, round($tagihanAktif - $totalPotongRetur, 2));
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
                action: 'delete_payment',
                description: "Menghapus riwayat pembayaran {$deletedNo} sebesar Rp ".number_format($deletedNominal, 0, ',', '.')." pada pembelian {$lockedPembelian->no_pembelian} (Sisa hutang kini: Rp ".number_format($newSisaHutang, 0, ',', '.').')',
                subject: $lockedPembelian,
                oldValues: $oldValues,
                newValues: [
                    'nominal_bayar' => $newNominalBayar,
                    'sisa_hutang' => $newSisaHutang,
                    'status_pembayaran' => $newStatusPembayaran->value,
                ],
                userId: $userId
            );

            return $lockedPembelian->fresh(['pembayaran.user']);
        });
    }
}

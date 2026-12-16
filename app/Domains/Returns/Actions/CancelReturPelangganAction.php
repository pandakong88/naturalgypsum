<?php

namespace App\Domains\Returns\Actions;

use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Receivables\Services\PaymentAllocationService;
use App\Domains\Returns\Models\ReturPelanggan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelReturPelangganAction
{
    public function __construct(
        protected StockService $stockService,
        protected PaymentAllocationService $allocationService
    ) {}

    /**
     * Cancel/void a customer return with full atomic reversal:
     * - Pulls back Layak Jual stock that was added
     * - Restores Tukar Barang replacement stock that was deducted
     * - Reverses customer credit balance (prevents void if already spent)
     * - Recalculates affected sales invoice sisa_piutang & status_pembayaran
     */
    public function execute(int|ReturPelanggan $retur, ?int $userId = null, ?string $alasanBatal = null): ReturPelanggan
    {
        $returId = $retur instanceof ReturPelanggan ? $retur->id : (int) $retur;
        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($returId, $userId, $alasanBatal) {
            /** @var ReturPelanggan $record */
            $record = ReturPelanggan::where('id', $returId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->firstOrFail();

            $record->load(['produk', 'gudang', 'details.produk', 'details.gudang', 'tukarDetails.produk', 'tukarDetails.gudang']);
            $now = Carbon::now();

            // 1. Validate & reverse customer credit balance if this return granted Saldo Kredit
            if ((float) $record->nilai_saldo_kredit > 0.0) {
                $pelanggan = Pelanggan::withTrashed()
                    ->where('id', $record->pelanggan_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((float) $pelanggan->saldo_kredit + 0.001 < (float) $record->nilai_saldo_kredit) {
                    throw new InvalidArgumentException('Retur tidak dapat dibatalkan karena Saldo Kredit pelanggan dari retur ini sudah terpakai untuk transaksi lain.');
                }

                $pelanggan->update([
                    'saldo_kredit' => max(0.00, round((float) $pelanggan->saldo_kredit - (float) $record->nilai_saldo_kredit, 2)),
                    'updated_by' => $userId,
                ]);
            }

            // 2. Reverse returned items stock (ONLY items that restored stock / Layak Jual)
            if ($record->details->isNotEmpty()) {
                foreach ($record->details as $detail) {
                    if ($detail->kondisi->restoresStock() && $detail->produk && $detail->gudang) {
                        $this->stockService->decrease(
                            produk: $detail->produk,
                            gudang: $detail->gudang,
                            qty: (float) $detail->jumlah,
                            jenis: JenisMutasiStok::ReturDariPelanggan,
                            referensi: $record->no_retur.' (Batal)',
                            referensiType: 'retur_pelanggan',
                            referensiId: $record->id,
                            userId: $userId,
                            tanggal: $now
                        );
                    }
                }
            } elseif ($record->produk && $record->gudang) {
                // Legacy fallback if no detail rows exist
                $this->stockService->decrease(
                    produk: $record->produk,
                    gudang: $record->gudang,
                    qty: (float) $record->jumlah,
                    jenis: JenisMutasiStok::ReturDariPelanggan,
                    referensi: $record->no_retur.' (Batal)',
                    referensiType: 'retur_pelanggan',
                    referensiId: $record->id,
                    userId: $userId,
                    tanggal: $now
                );
            }

            // 3. Reverse replacement items stock (Tukar Barang -> return replacement goods back to warehouse)
            foreach ($record->tukarDetails as $tukar) {
                if ($tukar->produk && $tukar->gudang) {
                    $this->stockService->increase(
                        produk: $tukar->produk,
                        gudang: $tukar->gudang,
                        qty: (float) $tukar->jumlah,
                        jenis: JenisMutasiStok::ReturDariPelanggan,
                        referensi: $record->no_retur.' (Batal Tukar)',
                        referensiType: 'retur_pelanggan_tukar',
                        referensiId: $record->id,
                        userId: $userId,
                        tanggal: $now
                    );
                }
            }

            // 4. Mark void metadata & soft-delete BEFORE recalculating invoice
            $record->update([
                'alasan_batal' => filled($alasanBatal) ? trim($alasanBatal) : $record->alasan_batal,
                'dibatalkan_by' => $userId,
                'dibatalkan_at' => $now,
                'updated_by' => $userId,
            ]);
            $record->delete();

            // 5. Recalculate sales invoice sisa_piutang & status_pembayaran if this return deducted receivables
            if ($record->penjualan_id && (float) $record->nilai_potong_piutang > 0.0) {
                $this->allocationService->recalculateInvoice($record->penjualan_id);
            }

            return $record;
        });
    }
}

<?php

namespace App\Domains\Returns\Actions;

use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelReturSupplierAction
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function execute(int|ReturSupplier $retur, ?int $userId = null, ?string $alasanBatal = null): ReturSupplier
    {
        $returId = $retur instanceof ReturSupplier ? $retur->id : (int) $retur;
        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($returId, $userId, $alasanBatal): ReturSupplier {
            /** @var ReturSupplier $record */
            $record = ReturSupplier::where('id', $returId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->firstOrFail();

            $record->load(['produk', 'gudang', 'details.produk', 'details.gudang', 'tukarDetails.produk', 'tukarDetails.gudang']);
            $now = Carbon::now();

            // 1. Guard supplier credit balance reversal if Saldo Kredit was granted
            $nilaiSaldoKredit = round((float) $record->nilai_saldo_kredit, 2);
            $lockedSupplier = null;
            if ($record->status === StatusReturSupplier::Selesai && $nilaiSaldoKredit > 0.00) {
                /** @var Supplier $lockedSupplier */
                $lockedSupplier = Supplier::where('id', $record->supplier_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((float) $lockedSupplier->saldo_kredit + 0.001 < $nilaiSaldoKredit) {
                    $tersedia = number_format((float) $lockedSupplier->saldo_kredit, 0, ',', '.');
                    $dibutuhkan = number_format($nilaiSaldoKredit, 0, ',', '.');
                    throw new InvalidArgumentException(
                        "Retur tidak dapat dibatalkan karena saldo deposit supplier sudah terpakai (Saldo tersisa Rp {$tersedia}, butuh ditarik Rp {$dibutuhkan}). Batalkan pembayaran hutang yang memakai saldo tersebut terlebih dahulu."
                    );
                }
            }

            // 2. Restore returned stock that was originally deducted from active warehouse stock
            if ($record->details->isNotEmpty()) {
                foreach ($record->details as $det) {
                    $sumber = $det->sumber_stok ?? SumberStokReturSupplier::StokGudang;
                    if ($sumber->deductsStock() && $det->produk && $det->gudang) {
                        $this->stockService->increase(
                            produk: $det->produk,
                            gudang: $det->gudang,
                            qty: (float) $det->jumlah,
                            jenis: JenisMutasiStok::ReturKeSupplier,
                            referensi: $record->no_retur.' (Batal)',
                            referensiType: 'retur_supplier',
                            referensiId: $record->id,
                            userId: $userId,
                            tanggal: $now
                        );
                    }
                }
            } elseif ($record->produk && $record->gudang) {
                $this->stockService->increase(
                    produk: $record->produk,
                    gudang: $record->gudang,
                    qty: (float) $record->jumlah,
                    jenis: JenisMutasiStok::ReturKeSupplier,
                    referensi: $record->no_retur.' (Batal)',
                    referensiType: 'retur_supplier',
                    referensiId: $record->id,
                    userId: $userId,
                    tanggal: $now
                );
            }

            // 3. Reverse replacement goods received from supplier (Tukar Barang) -> DEDUCT back from warehouse
            if ($record->status === StatusReturSupplier::Selesai && $record->tukarDetails->isNotEmpty()) {
                foreach ($record->tukarDetails as $td) {
                    if ($td->produk && $td->gudang) {
                        $this->stockService->decrease(
                            produk: $td->produk,
                            gudang: $td->gudang,
                            qty: (float) $td->jumlah,
                            jenis: JenisMutasiStok::ReturKeSupplier,
                            referensi: $record->no_retur.' (Batal Pengganti)',
                            referensiType: 'retur_supplier_tukar',
                            referensiId: $record->id,
                            userId: $userId,
                            tanggal: $now
                        );
                    }
                }
            }

            // 4. Reverse supplier credit balance if granted
            if ($lockedSupplier && $nilaiSaldoKredit > 0.00) {
                $lockedSupplier->update([
                    'saldo_kredit' => max(0.00, round((float) $lockedSupplier->saldo_kredit - $nilaiSaldoKredit, 2)),
                    'updated_by' => $userId,
                ]);
            }

            // 5. Mark void & soft delete BEFORE recalculating purchase invoice debt
            $record->update([
                'alasan_batal' => $alasanBatal ? trim($alasanBatal) : null,
                'dibatalkan_by' => $userId,
                'dibatalkan_at' => $now,
                'updated_by' => $userId,
            ]);
            $record->delete();

            // 6. Recalculate purchase debt if Potong Hutang had been applied
            if ((float) $record->nilai_potong_hutang > 0.00 && $record->pembelian_id) {
                /** @var Pembelian|null $lockedPembelian */
                $lockedPembelian = Pembelian::where('id', $record->pembelian_id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($lockedPembelian) {
                    $lockedPembelian->recalculateHutang($userId);
                }
            }

            return $record;
        });
    }
}

<?php

namespace App\Domains\Returns\Actions;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Models\DetailTukarReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SettleReturSupplierAction
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Settle a pending supplier return (or execute settlement inside an active transaction).
     *
     * @param  array{
     *     metode_penyelesaian: string|MetodePenyelesaianReturSupplier,
     *     metode_refund?: string|null,
     *     bank_refund?: string|null,
     *     referensi_refund?: string|null,
     *     kelebihan_hutang_ke?: string|null,
     *     metode_selisih?: string|null,
     *     no_referensi_supplier?: string|null,
     *     catatan_penyelesaian?: string|null,
     *     tanggal_selesai?: string|Carbon|null,
     *     tukar_items?: array<int, array{
     *         produk_id: int,
     *         gudang_id?: int|null,
     *         jumlah: float|int|string,
     *         harga_satuan: float|int|string
     *     }>,
     *     user_id?: int|null
     * }  $data
     */
    public function execute(int|ReturSupplier $retur, array $data): ReturSupplier
    {
        $returId = $retur instanceof ReturSupplier ? $retur->id : (int) $retur;
        $userId = $data['user_id'] ?? Auth::id();

        return DB::transaction(function () use ($returId, $data, $userId): ReturSupplier {
            /** @var ReturSupplier $record */
            $record = ReturSupplier::where('id', $returId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status === StatusReturSupplier::Selesai) {
                throw new InvalidArgumentException("Retur {$record->no_retur} sudah berstatus Selesai.");
            }

            return $this->applySettlementInTransaction($record, $data, $userId);
        });
    }

    /**
     * Apply financial & replacement stock settlement inside an existing DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function applySettlementInTransaction(ReturSupplier $record, array $data, ?int $userId): ReturSupplier
    {
        $rawMetode = $data['metode_penyelesaian'] ?? MetodePenyelesaianReturSupplier::PotongHutang;
        $metode = $rawMetode instanceof MetodePenyelesaianReturSupplier
            ? $rawMetode
            : (MetodePenyelesaianReturSupplier::tryFrom((string) $rawMetode)
                ?? throw new InvalidArgumentException("Metode penyelesaian tidak valid: {$rawMetode}"));

        $tanggalSelesai = isset($data['tanggal_selesai']) ? Carbon::parse($data['tanggal_selesai']) : Carbon::now();
        $totalNilaiRetur = round((float) $record->total_nilai_retur, 2);

        $metodeRefund = ! empty($data['metode_refund']) ? trim((string) $data['metode_refund']) : null;
        $bankRefund = ! empty($data['bank_refund']) ? trim((string) $data['bank_refund']) : null;
        $referensiRefund = ! empty($data['referensi_refund']) ? trim((string) $data['referensi_refund']) : null;
        $kelebihanHutangKe = ! empty($data['kelebihan_hutang_ke']) ? (string) $data['kelebihan_hutang_ke'] : 'saldo_kredit';
        $metodeSelisih = ! empty($data['metode_selisih']) ? trim((string) $data['metode_selisih']) : null;
        $noRefSupplier = ! empty($data['no_referensi_supplier']) ? trim((string) $data['no_referensi_supplier']) : $record->no_referensi_supplier;
        $catatanPenyelesaian = ! empty($data['catatan_penyelesaian']) ? trim((string) $data['catatan_penyelesaian']) : $record->catatan_penyelesaian;

        $nilaiPotongHutang = 0.00;
        $nilaiRefund = 0.00;
        $nilaiSaldoKredit = 0.00;
        $totalNilaiTukar = 0.00;
        $selisihTukar = 0.00;

        /** @var Pembelian|null $lockedPembelian */
        $lockedPembelian = null;
        if ($record->pembelian_id) {
            $lockedPembelian = Pembelian::where('id', $record->pembelian_id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
        }

        if ($metode === MetodePenyelesaianReturSupplier::PotongHutang) {
            if (! $lockedPembelian) {
                throw new InvalidArgumentException('Metode Potong Hutang mewajibkan retur terhubung dengan Faktur Pembelian.');
            }
            if ($lockedPembelian->isCancelled() || $lockedPembelian->isOrdered()) {
                throw new InvalidArgumentException("Faktur {$lockedPembelian->no_pembelian} belum memiliki hutang aktif untuk dipotong.");
            }
            $sisaHutang = (float) $lockedPembelian->sisa_hutang;
            if ($sisaHutang <= 0.00) {
                throw new InvalidArgumentException("Faktur {$lockedPembelian->no_pembelian} sudah Lunas (sisa hutang Rp 0). Pilih metode Refund, Tukar Pengganti, atau Saldo Deposit.");
            }

            $nilaiPotongHutang = min($totalNilaiRetur, $sisaHutang);
            $kelebihan = round($totalNilaiRetur - $nilaiPotongHutang, 2);

            if ($kelebihan > 0.00) {
                if ($kelebihanHutangKe === 'refund') {
                    $nilaiRefund = $kelebihan;
                    $metodeRefund = $metodeRefund ?: 'transfer';
                } else {
                    $nilaiSaldoKredit = $kelebihan;
                }
            }
        } elseif ($metode === MetodePenyelesaianReturSupplier::Refund) {
            $nilaiRefund = $totalNilaiRetur;
            $metodeRefund = $metodeRefund ?: 'transfer';
        } elseif ($metode === MetodePenyelesaianReturSupplier::SaldoKredit) {
            $nilaiSaldoKredit = $totalNilaiRetur;
        } elseif ($metode === MetodePenyelesaianReturSupplier::TukarBarang) {
            $rawTukar = $data['tukar_items'] ?? [];
            if (empty($rawTukar)) {
                throw new InvalidArgumentException('Pilih minimal 1 barang pengganti yang diterima dari supplier untuk metode Tukar Pengganti.');
            }

            $processedTukar = [];
            foreach ($rawTukar as $tRow) {
                $tProdId = (int) ($tRow['produk_id'] ?? 0);
                $tGudangId = (int) ($tRow['gudang_id'] ?? $record->gudang_id);
                $tQty = (float) ($tRow['jumlah'] ?? 0);
                $tHarga = max(0.00, round((float) ($tRow['harga_satuan'] ?? 0), 2));

                if ($tProdId <= 0 || $tQty <= 0) {
                    continue;
                }

                $tSub = round($tQty * $tHarga, 2);
                $totalNilaiTukar = round($totalNilaiTukar + $tSub, 2);
                $processedTukar[] = [
                    'produk_id' => $tProdId,
                    'gudang_id' => $tGudangId,
                    'jumlah' => $tQty,
                    'harga_satuan' => $tHarga,
                    'subtotal' => $tSub,
                ];
            }

            if (empty($processedTukar)) {
                throw new InvalidArgumentException('Minimal 1 barang pengganti harus memiliki jumlah lebih dari 0.');
            }

            // Positive selisih: replacement value > returned value (store pays extra)
            // Negative selisih: replacement value < returned value (supplier owes difference back)
            $selisihTukar = round($totalNilaiTukar - $totalNilaiRetur, 2);

            if ($selisihTukar < 0.00) {
                $absDiff = abs($selisihTukar);
                if ($metodeSelisih === 'potong_hutang' && $lockedPembelian && (float) $lockedPembelian->sisa_hutang > 0) {
                    $nilaiPotongHutang = min($absDiff, (float) $lockedPembelian->sisa_hutang);
                    $rem = round($absDiff - $nilaiPotongHutang, 2);
                    if ($rem > 0) {
                        $nilaiSaldoKredit = $rem;
                    }
                } elseif ($metodeSelisih === 'saldo_kredit') {
                    $nilaiSaldoKredit = $absDiff;
                } else {
                    $nilaiRefund = $absDiff;
                    $metodeRefund = $metodeSelisih ?: 'transfer';
                }
            }

            // Save replacement items & INCREASE warehouse stock (goods received from supplier!)
            foreach ($processedTukar as $tRow) {
                $tProd = Produk::whereNull('deleted_at')->findOrFail($tRow['produk_id']);
                $tGudang = Gudang::whereNull('deleted_at')->findOrFail($tRow['gudang_id']);

                DetailTukarReturSupplier::create([
                    'retur_supplier_id' => $record->id,
                    'produk_id' => $tProd->id,
                    'gudang_id' => $tGudang->id,
                    'jumlah' => $tRow['jumlah'],
                    'harga_satuan' => $tRow['harga_satuan'],
                    'subtotal' => $tRow['subtotal'],
                ]);

                $this->stockService->increase(
                    produk: $tProd,
                    gudang: $tGudang,
                    qty: $tRow['jumlah'],
                    jenis: JenisMutasiStok::ReturKeSupplier,
                    referensi: $record->no_retur.' (Pengganti)',
                    referensiType: 'retur_supplier_tukar',
                    referensiId: $record->id,
                    userId: $userId,
                    tanggal: $tanggalSelesai
                );
            }
        }

        // Update ReturSupplier record FIRST so recalculateHutang() sees status=Selesai & nilai_potong_hutang
        $record->update([
            'status' => StatusReturSupplier::Selesai,
            'metode_penyelesaian' => $metode,
            'metode_refund' => $metodeRefund,
            'bank_refund' => $bankRefund,
            'referensi_refund' => $referensiRefund,
            'nilai_potong_hutang' => $nilaiPotongHutang,
            'nilai_refund' => $nilaiRefund,
            'nilai_saldo_kredit' => $nilaiSaldoKredit,
            'total_nilai_tukar' => $totalNilaiTukar,
            'selisih_tukar' => $selisihTukar,
            'metode_selisih' => $metodeSelisih,
            'no_referensi_supplier' => $noRefSupplier,
            'catatan_penyelesaian' => $catatanPenyelesaian,
            'diselesaikan_by' => $userId,
            'diselesaikan_at' => $tanggalSelesai,
            'updated_by' => $userId,
        ]);

        // Recalculate purchase debt if Potong Hutang applied
        if ($nilaiPotongHutang > 0.00 && $lockedPembelian) {
            $lockedPembelian->recalculateHutang($userId);
        }

        // Add supplier credit balance if Saldo Deposit applied
        if ($nilaiSaldoKredit > 0.00) {
            /** @var Supplier $lockedSupplier */
            $lockedSupplier = Supplier::where('id', $record->supplier_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedSupplier->update([
                'saldo_kredit' => round((float) $lockedSupplier->saldo_kredit + $nilaiSaldoKredit, 2),
                'updated_by' => $userId,
            ]);
        }

        return $record->fresh([
            'supplier',
            'produk',
            'gudang',
            'pembelian',
            'details.produk',
            'details.gudang',
            'tukarDetails.produk',
            'tukarDetails.gudang',
            'user',
            'creator',
            'diselesaikanBy',
        ]);
    }
}

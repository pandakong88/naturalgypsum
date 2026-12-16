<?php

namespace App\Domains\Returns\Actions;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Models\DetailPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Domains\Returns\Models\DetailReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use App\Support\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateReturSupplierAction
{
    public function __construct(
        protected StockService $stockService,
        protected DocumentNumberService $documentNumberService,
        protected SettleReturSupplierAction $settleAction
    ) {}

    /**
     * Execute supplier return (supports both multi-item Overpower format and legacy single-item format).
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): ReturSupplier
    {
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        $defaultGudangId = (int) ($data['gudang_id'] ?? 0);

        if ($supplierId <= 0) {
            throw new InvalidArgumentException('Supplier tujuan retur wajib dipilih.');
        }
        if ($defaultGudangId <= 0) {
            throw new InvalidArgumentException('Gudang asal retur wajib dipilih.');
        }

        $supplier = Supplier::whereNull('deleted_at')->findOrFail($supplierId);
        $defaultGudang = Gudang::whereNull('deleted_at')->findOrFail($defaultGudangId);

        $pembelianId = ! empty($data['pembelian_id']) ? (int) $data['pembelian_id'] : null;
        if ($pembelianId) {
            Pembelian::whereNull('deleted_at')->findOrFail($pembelianId);
        }

        // Normalize items: support legacy single-item payload seamlessly
        $rawItems = $data['items'] ?? [];
        $isLegacyPayload = empty($rawItems) && ! empty($data['produk_id']);

        if ($isLegacyPayload) {
            $qty = (float) ($data['jumlah'] ?? 0);
            if ($qty <= 0) {
                throw new InvalidArgumentException('Jumlah retur harus lebih besar dari nol.');
            }
            $rawItems = [[
                'detail_pembelian_id' => null,
                'produk_id' => (int) $data['produk_id'],
                'gudang_id' => $defaultGudangId,
                'jumlah' => $qty,
                'harga_beli' => (float) ($data['harga_beli'] ?? 0),
                'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
                'catatan' => null,
            ]];
        }

        if (empty($rawItems)) {
            throw new InvalidArgumentException('Pilih minimal 1 produk yang akan diretur ke supplier.');
        }

        // Resolve workflow status: Pending ('menunggu_supplier') vs Immediate ('selesai')
        // Legacy callers omitting status & metode_penyelesaian default to 'selesai' with 'refund' (0 financial impact on Pembelian)
        $rawStatus = $data['status'] ?? ($isLegacyPayload ? StatusReturSupplier::Selesai->value : StatusReturSupplier::MenungguSupplier->value);
        $status = $rawStatus instanceof StatusReturSupplier
            ? $rawStatus
            : (StatusReturSupplier::tryFrom((string) $rawStatus) ?? StatusReturSupplier::MenungguSupplier);

        $tanggal = isset($data['tanggal']) ? Carbon::parse($data['tanggal']) : Carbon::now();
        $userId = $data['user_id'] ?? Auth::id();
        $alasan = isset($data['alasan']) ? trim((string) $data['alasan']) : null;
        $namaSopir = isset($data['nama_sopir']) ? trim((string) $data['nama_sopir']) : null;
        $noPolisi = isset($data['no_polisi']) ? trim((string) $data['no_polisi']) : null;
        $noRefSupplier = isset($data['no_referensi_supplier']) ? trim((string) $data['no_referensi_supplier']) : null;

        return DB::transaction(function () use (
            $supplier,
            $defaultGudang,
            $pembelianId,
            $rawItems,
            $isLegacyPayload,
            $status,
            $tanggal,
            $userId,
            $alasan,
            $namaSopir,
            $noPolisi,
            $noRefSupplier,
            $data
        ): ReturSupplier {
            $normalizedItems = [];
            $totalQty = 0.0;
            $totalNilaiRetur = 0.00;

            foreach ($rawItems as $row) {
                $prodId = (int) ($row['produk_id'] ?? 0);
                $gId = (int) ($row['gudang_id'] ?? $defaultGudang->id);
                $qty = (float) ($row['jumlah'] ?? 0);

                if ($prodId <= 0 || $qty <= 0) {
                    continue;
                }

                $produk = Produk::whereNull('deleted_at')->findOrFail($prodId);
                $gudang = $gId === $defaultGudang->id
                    ? $defaultGudang
                    : Gudang::whereNull('deleted_at')->findOrFail($gId);

                $sumberRaw = $row['sumber_stok'] ?? SumberStokReturSupplier::StokGudang->value;
                $sumber = $sumberRaw instanceof SumberStokReturSupplier
                    ? $sumberRaw
                    : (SumberStokReturSupplier::tryFrom((string) $sumberRaw) ?? SumberStokReturSupplier::StokGudang);

                $detailPembelianId = ! empty($row['detail_pembelian_id']) ? (int) $row['detail_pembelian_id'] : null;
                $hargaBeli = max(0.00, round((float) ($row['harga_beli'] ?? 0), 2));

                // Anti-double-return guard against purchase receipt quantity
                if ($detailPembelianId) {
                    /** @var DetailPembelian $dp */
                    $dp = DetailPembelian::lockForUpdate()->findOrFail($detailPembelianId);
                    if ($pembelianId && (int) $dp->pembelian_id !== $pembelianId) {
                        throw new InvalidArgumentException("Detail pembelian #{$detailPembelianId} tidak cocok dengan faktur pembelian terpilih.");
                    }

                    $qtyReceived = (float) ($dp->jumlah_diterima > 0 ? $dp->jumlah_diterima : $dp->jumlah);
                    $alreadyReturned = (float) DetailReturSupplier::where('detail_pembelian_id', $dp->id)
                        ->whereHas('returSupplier', fn ($q) => $q->whereNull('deleted_at'))
                        ->sum('jumlah');
                    $maxReturnable = max(0.0, round($qtyReceived - $alreadyReturned, 3));

                    if ($qty > $maxReturnable + 0.0001) {
                        throw new InvalidArgumentException(
                            "Jumlah retur {$produk->nama} ({$qty}) melebihi sisa kuota yang diterima dari pembelian (maks: {$maxReturnable})."
                        );
                    }

                    if ($hargaBeli <= 0.00) {
                        $hargaBeli = round((float) $dp->harga_beli_satuan, 2);
                    }
                }

                $subtotal = round($qty * $hargaBeli, 2);
                $totalQty = round($totalQty + $qty, 3);
                $totalNilaiRetur = round($totalNilaiRetur + $subtotal, 2);

                $normalizedItems[] = [
                    'detail_pembelian_id' => $detailPembelianId,
                    'produk' => $produk,
                    'gudang' => $gudang,
                    'jumlah' => $qty,
                    'harga_beli' => $hargaBeli,
                    'subtotal' => $subtotal,
                    'sumber_stok' => $sumber,
                    'catatan' => isset($row['catatan']) ? trim((string) $row['catatan']) : null,
                ];
            }

            if (empty($normalizedItems)) {
                throw new InvalidArgumentException('Jumlah retur harus lebih besar dari nol.');
            }

            $firstItem = $normalizedItems[0];
            $noRetur = $this->documentNumberService->generate('RS', (int) $tanggal->format('Y'));

            /** @var ReturSupplier $retur */
            $retur = ReturSupplier::create([
                'no_retur' => $noRetur,
                'tanggal' => $tanggal->toDateString(),
                'supplier_id' => $supplier->id,
                'produk_id' => $firstItem['produk']->id,
                'gudang_id' => $defaultGudang->id,
                'user_id' => $userId,
                'pembelian_id' => $pembelianId,
                'jumlah' => $totalQty,
                'alasan' => $alasan ?: null,
                'status' => StatusReturSupplier::MenungguSupplier,
                'total_nilai_retur' => $totalNilaiRetur,
                'nama_sopir' => $namaSopir ?: null,
                'no_polisi' => $noPolisi ?: null,
                'no_referensi_supplier' => $noRefSupplier ?: null,
                'created_by' => $userId,
            ]);

            foreach ($normalizedItems as $item) {
                DetailReturSupplier::create([
                    'retur_supplier_id' => $retur->id,
                    'detail_pembelian_id' => $item['detail_pembelian_id'],
                    'produk_id' => $item['produk']->id,
                    'gudang_id' => $item['gudang']->id,
                    'jumlah' => $item['jumlah'],
                    'harga_beli' => $item['harga_beli'],
                    'subtotal' => $item['subtotal'],
                    'sumber_stok' => $item['sumber_stok'],
                    'catatan' => $item['catatan'] ?: null,
                ]);

                // ONLY deduct active warehouse stock if source is StokGudang (Barang BS does NOT deduct active stock!)
                if ($item['sumber_stok']->deductsStock()) {
                    $this->stockService->decrease(
                        produk: $item['produk'],
                        gudang: $item['gudang'],
                        qty: $item['jumlah'],
                        jenis: JenisMutasiStok::ReturKeSupplier,
                        referensi: $retur->no_retur,
                        referensiType: 'retur_supplier',
                        referensiId: $retur->id,
                        userId: $userId,
                        tanggal: $tanggal
                    );
                }
            }

            // If created as Immediate Settlement (Selesai), apply financial/replacement settlement atomically!
            if ($status === StatusReturSupplier::Selesai) {
                $settleData = $data;
                if ($isLegacyPayload && empty($settleData['metode_penyelesaian'])) {
                    $settleData['metode_penyelesaian'] = MetodePenyelesaianReturSupplier::Refund->value;
                }
                $settleData['tanggal_selesai'] = $tanggal;

                return $this->settleAction->applySettlementInTransaction($retur, $settleData, $userId);
            }

            return $retur->load([
                'supplier',
                'produk',
                'gudang',
                'pembelian',
                'details.produk',
                'details.gudang',
                'user',
                'creator',
            ]);
        });
    }
}

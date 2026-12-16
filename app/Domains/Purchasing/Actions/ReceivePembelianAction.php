<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Catalog\Services\PriceHistoryService;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\DetailPembelian;
use App\Domains\Purchasing\Models\DetailPenerimaanPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Purchasing\Models\PenerimaanPembelian;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use App\Support\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReceivePembelianAction
{
    public function __construct(
        protected StockService $stockService,
        protected ActivityLogService $activityLog,
        protected ?PriceHistoryService $priceHistory = null,
        protected ?DocumentNumberService $documentNumberService = null
    ) {
        $this->priceHistory ??= app(PriceHistoryService::class);
        $this->documentNumberService ??= app(DocumentNumberService::class);
    }

    /**
     * Receive goods (full or partial) for a PO, optionally including backordered items
     * from other pending POs of the same supplier arriving on the same truck/Surat Jalan.
     *
     * @param  array<int, float|int|string>|null  $receivedItems  Map of [detail_pembelian_id => qty_to_receive]. Null = receive all remaining on $pembelian.
     * @param  array<int, array<int, float|int|string>>  $backorderItems  Map of [other_pembelian_id => [detail_pembelian_id => qty_to_receive]].
     */
    public function execute(
        Pembelian $pembelian,
        ?int $userId = null,
        string|Carbon|null $tanggalDiterima = null,
        ?string $noSuratJalan = null,
        ?string $noFakturSupplier = null,
        ?string $noPolisi = null,
        bool $updateMasterHargaBeli = false,
        ?array $receivedItems = null,
        array $backorderItems = [],
        ?string $catatan = null
    ): Pembelian {
        if ($pembelian->status === StatusPembelian::Received) {
            throw new InvalidArgumentException("Transaksi pembelian {$pembelian->no_pembelian} sudah berstatus Diterima Penuh sebelumnya.");
        }

        if ($pembelian->status === StatusPembelian::Cancelled) {
            throw new InvalidArgumentException("Transaksi pembelian {$pembelian->no_pembelian} sudah dibatalkan dan tidak dapat diterima.");
        }

        $userId = $userId ?? Auth::id();
        $tanggalTerima = $tanggalDiterima instanceof Carbon
            ? $tanggalDiterima
            : (filled($tanggalDiterima) ? Carbon::parse($tanggalDiterima) : Carbon::now());

        $sjClean = filled($noSuratJalan) ? trim($noSuratJalan) : null;
        $fakturClean = filled($noFakturSupplier) ? trim($noFakturSupplier) : null;
        $polisiClean = filled($noPolisi) ? trim($noPolisi) : null;
        $catatanClean = filled($catatan) ? trim($catatan) : null;

        return DB::transaction(function () use (
            $pembelian,
            $userId,
            $tanggalTerima,
            $sjClean,
            $fakturClean,
            $polisiClean,
            $updateMasterHargaBeli,
            $receivedItems,
            $backorderItems,
            $catatanClean
        ): Pembelian {
            /** @var Pembelian $lockedPrimary */
            $lockedPrimary = Pembelian::lockForUpdate()
                ->with(['details.produk', 'details.gudang', 'supplier'])
                ->findOrFail($pembelian->id);

            if (! $lockedPrimary->canReceive()) {
                throw new InvalidArgumentException("Transaksi pembelian {$lockedPrimary->no_pembelian} tidak dapat diproses penerimaannya (status saat ini: {$lockedPrimary->status->label()}).");
            }

            // Build primary PO receive map
            $primaryMap = [];
            if ($receivedItems === null) {
                foreach ($lockedPrimary->details as $detail) {
                    $sisa = $detail->sisaBelumDiterima();
                    if ($sisa > 0.0001) {
                        $primaryMap[(int) $detail->id] = $sisa;
                    }
                }
            } else {
                $primaryMap = $this->validateItemQuantities($lockedPrimary, $receivedItems);
            }

            // Validate & lock any cross-PO backorders from the SAME supplier
            $validatedBackorders = [];
            foreach ($backorderItems as $otherPembelianId => $otherQtyMap) {
                $otherId = (int) $otherPembelianId;
                if ($otherId === (int) $lockedPrimary->id || ! is_array($otherQtyMap)) {
                    continue;
                }

                // Filter out zero/empty values before locking
                $hasPositive = false;
                foreach ($otherQtyMap as $q) {
                    if ((float) $q > 0.0) {
                        $hasPositive = true;
                        break;
                    }
                }
                if (! $hasPositive) {
                    continue;
                }

                /** @var Pembelian $lockedOther */
                $lockedOther = Pembelian::lockForUpdate()
                    ->with(['details.produk', 'details.gudang', 'supplier'])
                    ->findOrFail($otherId);

                if ((int) $lockedOther->supplier_id !== (int) $lockedPrimary->supplier_id) {
                    throw new InvalidArgumentException("PO {$lockedOther->no_pembelian} bukan milik supplier yang sama sehingga tidak dapat digabungkan penerimaannya.");
                }

                if (! $lockedOther->canReceive()) {
                    throw new InvalidArgumentException("PO lama {$lockedOther->no_pembelian} sudah berstatus {$lockedOther->status->label()} dan tidak dapat diterima lagi.");
                }

                $cleanOtherMap = $this->validateItemQuantities($lockedOther, $otherQtyMap);
                if (! empty($cleanOtherMap)) {
                    $validatedBackorders[] = [
                        'po' => $lockedOther,
                        'map' => $cleanOtherMap,
                    ];
                }
            }

            if (empty($primaryMap) && empty($validatedBackorders)) {
                throw new InvalidArgumentException('Masukkan minimal 1 barang dengan jumlah diterima lebih dari 0.');
            }

            // Process primary PO if it has items received in this shipment
            if (! empty($primaryMap)) {
                $this->applyReceiptToPo(
                    po: $lockedPrimary,
                    qtyMap: $primaryMap,
                    tanggalTerima: $tanggalTerima,
                    noSuratJalan: $sjClean,
                    noFakturSupplier: $fakturClean,
                    noPolisi: $polisiClean,
                    catatan: $catatanClean,
                    userId: $userId,
                    updateMasterHargaBeli: $updateMasterHargaBeli,
                    linkedFromPoNo: null
                );
            }

            // Process backordered items from older POs sharing this truck / Surat Jalan
            foreach ($validatedBackorders as $entry) {
                $backorderNote = trim(
                    ($catatanClean ? $catatanClean.' | ' : '')
                    ."Diterima bersamaan (susulan) saat kedatangan armada PO {$lockedPrimary->no_pembelian}"
                );

                $this->applyReceiptToPo(
                    po: $entry['po'],
                    qtyMap: $entry['map'],
                    tanggalTerima: $tanggalTerima,
                    noSuratJalan: $sjClean,
                    noFakturSupplier: $fakturClean,
                    noPolisi: $polisiClean,
                    catatan: $backorderNote,
                    userId: $userId,
                    updateMasterHargaBeli: $updateMasterHargaBeli,
                    linkedFromPoNo: $lockedPrimary->no_pembelian
                );
            }

            return $lockedPrimary->fresh(['details.produk', 'details.gudang', 'supplier', 'penerima', 'penerimaan.details.produk', 'penerimaan.penerima']);
        });
    }

    /**
     * Validate received quantities against remaining undelivered quantities for a PO.
     *
     * @param  array<int, float|int|string>  $rawQtyMap
     * @return array<int, float>
     */
    protected function validateItemQuantities(Pembelian $po, array $rawQtyMap): array
    {
        $detailsById = $po->details->keyBy('id');
        $cleanMap = [];

        foreach ($rawQtyMap as $detailId => $rawQty) {
            $id = (int) $detailId;
            $qty = round((float) ($rawQty ?: 0), 3);

            if ($qty < 0.0) {
                throw new InvalidArgumentException("Jumlah barang diterima pada {$po->no_pembelian} tidak boleh negatif.");
            }

            if ($qty <= 0.0) {
                continue;
            }

            /** @var DetailPembelian|null $detail */
            $detail = $detailsById->get($id);
            if (! $detail) {
                throw new InvalidArgumentException("Item #{$id} tidak ditemukan pada PO {$po->no_pembelian}.");
            }

            $sisa = $detail->sisaBelumDiterima();
            if ($qty > $sisa + 0.0001) {
                $namaProduk = $detail->produk?->nama ?? "Produk #{$detail->produk_id}";
                throw new InvalidArgumentException(
                    "Jumlah diterima untuk {$namaProduk} pada {$po->no_pembelian} ({$qty}) melebihi sisa yang belum diterima ({$sisa})."
                );
            }

            $cleanMap[$id] = min($qty, $sisa);
        }

        return $cleanMap;
    }

    /**
     * Apply validated receipt quantities to a single locked PO, creating a PenerimaanPembelian
     * record, updating inventory stocks, and recalculating received-goods-based supplier debt.
     *
     * @param  array<int, float>  $qtyMap
     */
    protected function applyReceiptToPo(
        Pembelian $po,
        array $qtyMap,
        Carbon $tanggalTerima,
        ?string $noSuratJalan,
        ?string $noFakturSupplier,
        ?string $noPolisi,
        ?string $catatan,
        ?int $userId,
        bool $updateMasterHargaBeli,
        ?string $linkedFromPoNo
    ): PenerimaanPembelian {
        $noPenerimaan = $this->documentNumberService->generate('TRM-PB', (int) $tanggalTerima->format('Y'));

        /** @var PenerimaanPembelian $penerimaan */
        $penerimaan = PenerimaanPembelian::create([
            'pembelian_id' => $po->id,
            'no_penerimaan' => $noPenerimaan,
            'tanggal_diterima' => $tanggalTerima->toDateString(),
            'no_surat_jalan' => $noSuratJalan,
            'no_faktur_supplier' => $noFakturSupplier,
            'no_polisi' => $noPolisi,
            'nilai_diterima' => 0.00,
            'catatan' => $catatan,
            'diterima_by' => $userId,
        ]);

        $batchNilai = 0.00;
        $receivedLineCount = 0;

        foreach ($po->details as $detail) {
            $qtyNow = $qtyMap[(int) $detail->id] ?? 0.0;
            if ($qtyNow <= 0.0) {
                continue;
            }

            $prevNilai = $detail->nilaiDiterima();
            $newQtyDiterima = round((float) $detail->jumlah_diterima + $qtyNow, 3);
            if ($newQtyDiterima > (float) $detail->jumlah) {
                $newQtyDiterima = (float) $detail->jumlah;
            }

            $detail->jumlah_diterima = $newQtyDiterima;
            $detail->save();

            $afterNilai = $detail->nilaiDiterima();
            $lineBatchNilai = max(0.00, round($afterNilai - $prevNilai, 2));
            $batchNilai = round($batchNilai + $lineBatchNilai, 2);
            $receivedLineCount++;

            DetailPenerimaanPembelian::create([
                'penerimaan_pembelian_id' => $penerimaan->id,
                'detail_pembelian_id' => $detail->id,
                'produk_id' => $detail->produk_id,
                'gudang_id' => $detail->gudang_id,
                'jumlah_diterima' => $qtyNow,
                'harga_beli_satuan' => (float) $detail->harga_beli_satuan,
                'subtotal' => $lineBatchNilai,
            ]);

            $this->stockService->increase(
                produk: $detail->produk,
                gudang: $detail->gudang,
                qty: $qtyNow,
                jenis: JenisMutasiStok::PembelianMasuk,
                referensi: $po->no_pembelian,
                referensiType: 'pembelian',
                referensiId: $po->id,
                userId: $userId,
                tanggal: $tanggalTerima
            );

            if ($updateMasterHargaBeli) {
                $oldHargaBeli = (float) $detail->produk->harga_beli;
                $newHargaBeli = (float) $detail->harga_beli_satuan;

                $detail->produk->update([
                    'harga_beli' => $newHargaBeli,
                    'updated_by' => $userId,
                ]);

                $this->priceHistory?->recordSingleChange(
                    produk: $detail->produk,
                    jenisHarga: 'harga_beli',
                    hargaLama: $oldHargaBeli,
                    hargaBaru: $newHargaBeli,
                    sumber: 'pembelian',
                    referensi: $po->no_pembelian,
                    referensiType: 'pembelian',
                    referensiId: $po->id,
                    supplierId: $po->supplier_id,
                    keterangan: "Pembaruan HPP otomatis saat Terima Barang PO {$po->no_pembelian} ({$po->supplier?->nama_supplier})",
                    userId: $userId
                );
            }
        }

        $penerimaan->update(['nilai_diterima' => $batchNilai]);

        // Recompute overall PO receiving status & received-goods-based active debt
        $allFullyReceived = true;
        $totalNilaiDiterima = 0.00;
        foreach ($po->details as $detail) {
            if (! $detail->isFullyReceived()) {
                $allFullyReceived = false;
            }
            $totalNilaiDiterima = round($totalNilaiDiterima + $detail->nilaiDiterima(), 2);
        }

        $newStatus = $allFullyReceived ? StatusPembelian::Received : StatusPembelian::Partial;
        $nominalBayar = (float) $po->nominal_bayar;
        $newSisaHutang = max(0.00, round($totalNilaiDiterima - $nominalBayar, 2));
        $newStatusPembayaran = Pembelian::resolveStatusPembayaran(
            status: $newStatus,
            total: (float) $po->total,
            nilaiDiterima: $totalNilaiDiterima,
            nominalBayar: $nominalBayar
        );

        $updatePayload = [
            'status' => $newStatus,
            'nilai_diterima' => $totalNilaiDiterima,
            'sisa_hutang' => $newSisaHutang,
            'status_pembayaran' => $newStatusPembayaran,
            'tanggal_diterima' => $tanggalTerima->toDateString(),
            'diterima_by' => $userId,
            'updated_by' => $userId,
        ];

        if ($noSuratJalan !== null) {
            $updatePayload['no_surat_jalan'] = $noSuratJalan;
        }

        if ($noFakturSupplier !== null) {
            $updatePayload['no_faktur_supplier'] = $noFakturSupplier;
        }

        if ($noPolisi !== null) {
            $updatePayload['no_polisi'] = $noPolisi;
        }

        $po->update($updatePayload);

        if ($newStatus === StatusPembelian::Received) {
            PemenuhanBeliLewat::where('pembelian_id', $po->id)
                ->where('status', StatusBeliLewat::Menunggu->value)
                ->update([
                    'status' => StatusBeliLewat::Terpenuhi->value,
                    'supplier_id' => $po->supplier_id,
                    'fulfilled_by' => $userId,
                    'fulfilled_at' => Carbon::now(),
                ]);
        }

        $statusLabel = $newStatus === StatusPembelian::Received ? 'Diterima Penuh' : 'Diterima Sebagian';
        $susulanTag = $linkedFromPoNo ? " [Susulan ikut armada {$linkedFromPoNo}]" : '';

        $this->activityLog->log(
            action: 'receive',
            description: "Menerima barang ({$noPenerimaan} - {$statusLabel}) untuk {$po->no_pembelian} dari {$po->supplier?->nama_supplier}: {$receivedLineCount} item senilai Rp ".number_format($batchNilai, 0, ',', '.').$susulanTag,
            subject: $po,
            newValues: [
                'no_pembelian' => $po->no_pembelian,
                'no_penerimaan' => $noPenerimaan,
                'status' => $newStatus->value,
                'nilai_diterima_batch' => $batchNilai,
                'nilai_diterima_total' => $totalNilaiDiterima,
                'sisa_hutang' => $newSisaHutang,
                'tanggal_diterima' => $tanggalTerima->toDateString(),
                'diterima_by' => $userId,
                'no_surat_jalan' => $noSuratJalan,
            ],
            userId: $userId
        );

        return $penerimaan;
    }
}

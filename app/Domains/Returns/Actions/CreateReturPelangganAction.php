<?php

namespace App\Domains\Returns\Actions;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Receivables\Services\PaymentAllocationService;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Returns\Models\DetailReturPelanggan;
use App\Domains\Returns\Models\DetailTukarReturPelanggan;
use App\Domains\Returns\Models\ReturPelanggan;
use App\Domains\Sales\Models\DetailPenjualan;
use App\Domains\Sales\Models\Penjualan;
use App\Support\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateReturPelangganAction
{
    public function __construct(
        protected StockService $stockService,
        protected DocumentNumberService $documentNumberService,
        protected PaymentAllocationService $allocationService
    ) {}

    /**
     * Execute customer return (supports multi-item, per-item condition, 4 settlement methods, and legacy single-item calls).
     *
     * @param  array{
     *     pelanggan_id: int,
     *     gudang_id: int,
     *     tanggal: string|Carbon,
     *     penjualan_id?: int|null,
     *     metode_penyelesaian?: string|MetodePenyelesaianRetur|null,
     *     metode_refund?: string|null,
     *     bank_refund?: string|null,
     *     referensi_refund?: string|null,
     *     kelebihan_piutang_ke?: string|null,
     *     metode_selisih?: string|null,
     *     alasan?: string|null,
     *     user_id?: int|null,
     *     items?: array<int, array{
     *         produk_id: int,
     *         detail_penjualan_id?: int|null,
     *         gudang_id?: int|null,
     *         jumlah: float|int|string,
     *         harga_asal?: float|int|string|null,
     *         potongan_persen?: float|int|string|null,
     *         harga_retur?: float|int|string|null,
     *         kondisi?: string|KondisiBarangRetur|null,
     *         catatan?: string|null
     *     }>,
     *     tukar_items?: array<int, array{
     *         produk_id: int,
     *         gudang_id?: int|null,
     *         jumlah: float|int|string,
     *         harga_satuan: float|int|string
     *     }>,
     *     produk_id?: int|null,
     *     jumlah?: float|int|string|null,
     *     harga_retur?: float|int|string|null
     * }  $data
     */
    public function execute(array $data): ReturPelanggan
    {
        $pelangganId = (int) ($data['pelanggan_id'] ?? 0);
        $defaultGudangId = (int) ($data['gudang_id'] ?? 0);

        if ($pelangganId <= 0) {
            throw new InvalidArgumentException('Pelanggan wajib dipilih.');
        }
        if ($defaultGudangId <= 0) {
            throw new InvalidArgumentException('Gudang penerima retur wajib dipilih.');
        }

        // Normalize legacy single-item payload into multi-item array
        $rawItems = $data['items'] ?? [];
        if (empty($rawItems) && ! empty($data['produk_id'])) {
            $rawItems = [[
                'produk_id' => (int) $data['produk_id'],
                'gudang_id' => $defaultGudangId,
                'jumlah' => (float) ($data['jumlah'] ?? 0),
                'harga_retur' => isset($data['harga_retur']) ? (float) $data['harga_retur'] : 0.0,
                'harga_asal' => isset($data['harga_retur']) ? (float) $data['harga_retur'] : 0.0,
                'kondisi' => KondisiBarangRetur::LayakJual->value,
            ]];
        }

        if (empty($rawItems)) {
            throw new InvalidArgumentException('Minimal harus ada satu produk yang diretur.');
        }

        // Resolve settlement method (legacy default without explicit method = Refund so existing financial invariants hold)
        $rawMetode = $data['metode_penyelesaian'] ?? MetodePenyelesaianRetur::Refund;
        $metodePenyelesaian = $rawMetode instanceof MetodePenyelesaianRetur
            ? $rawMetode
            : (MetodePenyelesaianRetur::tryFrom((string) $rawMetode)
                ?? throw new InvalidArgumentException("Metode penyelesaian retur tidak valid: {$rawMetode}"));

        $tanggal = isset($data['tanggal']) ? Carbon::parse($data['tanggal']) : Carbon::now();
        $userId = $data['user_id'] ?? Auth::id();
        $alasan = isset($data['alasan']) ? trim((string) $data['alasan']) : null;
        $penjualanId = ! empty($data['penjualan_id']) ? (int) $data['penjualan_id'] : null;

        $metodeRefund = filled($data['metode_refund'] ?? null) ? trim((string) $data['metode_refund']) : 'tunai';
        $bankRefund = filled($data['bank_refund'] ?? null) ? trim((string) $data['bank_refund']) : null;
        $referensiRefund = filled($data['referensi_refund'] ?? null) ? trim((string) $data['referensi_refund']) : null;
        $kelebihanPiutangKe = ($data['kelebihan_piutang_ke'] ?? 'refund') === 'saldo_kredit' ? 'saldo_kredit' : 'refund';
        $metodeSelisih = filled($data['metode_selisih'] ?? null) ? trim((string) $data['metode_selisih']) : 'tunai';

        return DB::transaction(function () use (
            $pelangganId,
            $defaultGudangId,
            $rawItems,
            $data,
            $metodePenyelesaian,
            $tanggal,
            $userId,
            $alasan,
            $penjualanId,
            $metodeRefund,
            $bankRefund,
            $referensiRefund,
            $kelebihanPiutangKe,
            $metodeSelisih
        ) {
            /** @var Pelanggan $pelanggan */
            $pelanggan = Pelanggan::whereNull('deleted_at')->lockForUpdate()->findOrFail($pelangganId);
            /** @var Gudang $defaultGudang */
            $defaultGudang = Gudang::whereNull('deleted_at')->findOrFail($defaultGudangId);

            /** @var ?Penjualan $penjualan */
            $penjualan = null;
            if ($penjualanId) {
                $penjualan = Penjualan::whereNull('deleted_at')
                    ->whereNull('dibatalkan_at')
                    ->with('details')
                    ->lockForUpdate()
                    ->findOrFail($penjualanId);

                if ($penjualan->pelanggan_id !== $pelanggan->id) {
                    throw new InvalidArgumentException("Faktur {$penjualan->no_penjualan} bukan milik pelanggan {$pelanggan->nama}.");
                }
            }

            // 1. Validate and normalize all returned items (including anti-double-return check against invoice)
            $processedItems = [];
            $totalQty = 0.0;
            $totalNilaiRetur = 0.0;
            $totalPotongan = 0.0;
            $invoiceDetailUsedQty = [];

            foreach ($rawItems as $row) {
                $produkId = (int) ($row['produk_id'] ?? 0);
                $qty = round((float) ($row['jumlah'] ?? 0), 3);

                if ($produkId <= 0 || $qty <= 0) {
                    continue;
                }

                $produk = Produk::whereNull('deleted_at')->findOrFail($produkId);
                $itemGudangId = ! empty($row['gudang_id']) ? (int) $row['gudang_id'] : $defaultGudang->id;
                $itemGudang = $itemGudangId === $defaultGudang->id
                    ? $defaultGudang
                    : Gudang::whereNull('deleted_at')->findOrFail($itemGudangId);

                $rawKondisi = $row['kondisi'] ?? KondisiBarangRetur::LayakJual;
                $kondisi = $rawKondisi instanceof KondisiBarangRetur
                    ? $rawKondisi
                    : (KondisiBarangRetur::tryFrom((string) $rawKondisi) ?? KondisiBarangRetur::LayakJual);

                $detailPenjualanId = ! empty($row['detail_penjualan_id']) ? (int) $row['detail_penjualan_id'] : null;
                /** @var ?DetailPenjualan $detailPenjualan */
                $detailPenjualan = null;

                if ($penjualan && $detailPenjualanId) {
                    $detailPenjualan = $penjualan->details->firstWhere('id', $detailPenjualanId);
                    if (! $detailPenjualan) {
                        throw new InvalidArgumentException("Baris produk tidak ditemukan pada faktur {$penjualan->no_penjualan}.");
                    }
                    if ($detailPenjualan->produk_id !== $produk->id) {
                        throw new InvalidArgumentException('Produk retur tidak sesuai dengan baris faktur penjualan.');
                    }

                    $alreadyReturned = (float) DetailReturPelanggan::where('detail_penjualan_id', $detailPenjualan->id)
                        ->whereHas('returPelanggan', fn ($q) => $q->whereNull('deleted_at'))
                        ->sum('jumlah');

                    $pendingInBatch = $invoiceDetailUsedQty[$detailPenjualan->id] ?? 0.0;
                    $maxReturnable = max(0.0, round((float) $detailPenjualan->jumlah - $alreadyReturned - $pendingInBatch, 3));

                    if ($qty > $maxReturnable + 0.0001) {
                        throw new InvalidArgumentException("Jumlah retur {$produk->nama} ({$qty}) melebihi sisa yang dapat diretur dari faktur {$penjualan->no_penjualan} (maks: {$maxReturnable}).");
                    }

                    $invoiceDetailUsedQty[$detailPenjualan->id] = $pendingInBatch + $qty;
                }

                // Determine original net price & effective return price
                $defaultHargaAsal = $detailPenjualan && (float) $detailPenjualan->jumlah > 0
                    ? round((float) $detailPenjualan->subtotal / (float) $detailPenjualan->jumlah, 2)
                    : (float) $produk->harga_jual;

                $hargaAsal = isset($row['harga_asal']) && $row['harga_asal'] !== '' && $row['harga_asal'] !== null
                    ? round((float) $row['harga_asal'], 2)
                    : $defaultHargaAsal;

                $potonganPersen = max(0.0, min(100.0, round((float) ($row['potongan_persen'] ?? 0), 2)));

                if (isset($row['harga_retur']) && $row['harga_retur'] !== '' && $row['harga_retur'] !== null) {
                    $hargaRetur = round((float) $row['harga_retur'], 2);
                } else {
                    $hargaRetur = round($hargaAsal * (1 - ($potonganPersen / 100)), 2);
                }

                if ($hargaRetur < 0) {
                    throw new InvalidArgumentException("Harga retur untuk {$produk->nama} tidak boleh negatif.");
                }

                $subtotal = round($qty * $hargaRetur, 2);
                $potonganRow = max(0.0, round(($hargaAsal - $hargaRetur) * $qty, 2));

                $totalQty = round($totalQty + $qty, 3);
                $totalNilaiRetur = round($totalNilaiRetur + $subtotal, 2);
                $totalPotongan = round($totalPotongan + $potonganRow, 2);

                $processedItems[] = [
                    'detail_penjualan_id' => $detailPenjualan?->id,
                    'produk' => $produk,
                    'gudang' => $itemGudang,
                    'jumlah' => $qty,
                    'harga_asal' => $hargaAsal,
                    'potongan_persen' => $potonganPersen,
                    'harga_retur' => $hargaRetur,
                    'subtotal' => $subtotal,
                    'kondisi' => $kondisi,
                    'catatan' => filled($row['catatan'] ?? null) ? trim((string) $row['catatan']) : null,
                ];
            }

            if (empty($processedItems)) {
                throw new InvalidArgumentException('Jumlah barang retur harus lebih besar dari nol.');
            }

            // 2. Validate replacement items if Tukar Barang
            $processedTukarItems = [];
            $totalNilaiTukar = 0.0;

            if ($metodePenyelesaian === MetodePenyelesaianRetur::TukarBarang) {
                $rawTukar = $data['tukar_items'] ?? [];
                foreach ($rawTukar as $tRow) {
                    $tProdukId = (int) ($tRow['produk_id'] ?? 0);
                    $tQty = round((float) ($tRow['jumlah'] ?? 0), 3);
                    $tHarga = round((float) ($tRow['harga_satuan'] ?? 0), 2);

                    if ($tProdukId <= 0 || $tQty <= 0) {
                        continue;
                    }
                    if ($tHarga < 0) {
                        throw new InvalidArgumentException('Harga barang pengganti tidak boleh negatif.');
                    }

                    $tProduk = Produk::whereNull('deleted_at')->findOrFail($tProdukId);
                    $tGudangId = ! empty($tRow['gudang_id']) ? (int) $tRow['gudang_id'] : $defaultGudang->id;
                    $tGudang = $tGudangId === $defaultGudang->id
                        ? $defaultGudang
                        : Gudang::whereNull('deleted_at')->findOrFail($tGudangId);

                    $tSub = round($tQty * $tHarga, 2);
                    $totalNilaiTukar = round($totalNilaiTukar + $tSub, 2);

                    $processedTukarItems[] = [
                        'produk' => $tProduk,
                        'gudang' => $tGudang,
                        'jumlah' => $tQty,
                        'harga_satuan' => $tHarga,
                        'subtotal' => $tSub,
                    ];
                }

                if (empty($processedTukarItems)) {
                    throw new InvalidArgumentException('Metode Tukar Barang mewajibkan minimal satu barang pengganti.');
                }
            }

            // 3. Calculate exact financial settlement breakdown
            $nilaiPotongPiutang = 0.0;
            $nilaiRefund = 0.0;
            $nilaiSaldoKredit = 0.0;
            $selisihTukar = 0.0;
            $effectiveMetodeSelisih = null;
            $effectiveMetodeRefund = null;

            switch ($metodePenyelesaian) {
                case MetodePenyelesaianRetur::PotongPiutang:
                    if (! $penjualan) {
                        throw new InvalidArgumentException('Metode Potong Piutang wajib memilih faktur penjualan asal.');
                    }
                    $sisaPiutangFaktur = (float) $penjualan->sisa_piutang;
                    if ($sisaPiutangFaktur <= 0.0) {
                        throw new InvalidArgumentException("Faktur {$penjualan->no_penjualan} sudah lunas (sisa piutang Rp 0). Pilih metode Refund, Tukar Barang, atau Saldo Kredit.");
                    }
                    $nilaiPotongPiutang = min($totalNilaiRetur, $sisaPiutangFaktur);
                    $kelebihan = max(0.0, round($totalNilaiRetur - $nilaiPotongPiutang, 2));
                    if ($kelebihan > 0.0) {
                        if ($kelebihanPiutangKe === 'saldo_kredit') {
                            $nilaiSaldoKredit = $kelebihan;
                        } else {
                            $nilaiRefund = $kelebihan;
                            $effectiveMetodeRefund = $metodeRefund;
                        }
                    }
                    break;

                case MetodePenyelesaianRetur::Refund:
                    $nilaiRefund = $totalNilaiRetur;
                    $effectiveMetodeRefund = $metodeRefund;
                    break;

                case MetodePenyelesaianRetur::SaldoKredit:
                    $nilaiSaldoKredit = $totalNilaiRetur;
                    break;

                case MetodePenyelesaianRetur::TukarBarang:
                    $selisihTukar = round($totalNilaiTukar - $totalNilaiRetur, 2);
                    if ($selisihTukar > 0.0) {
                        // Customer pays extra
                        $effectiveMetodeSelisih = in_array($metodeSelisih, ['tunai', 'transfer'], true) ? $metodeSelisih : 'tunai';
                    } elseif ($selisihTukar < 0.0) {
                        // Store returns difference to customer
                        $refundDue = abs($selisihTukar);
                        if ($metodeSelisih === 'potong_piutang' && $penjualan && (float) $penjualan->sisa_piutang > 0.0) {
                            $nilaiPotongPiutang = min($refundDue, (float) $penjualan->sisa_piutang);
                            $rem = max(0.0, round($refundDue - $nilaiPotongPiutang, 2));
                            if ($rem > 0.0) {
                                $nilaiRefund = $rem;
                                $effectiveMetodeRefund = $metodeRefund;
                            }
                            $effectiveMetodeSelisih = 'potong_piutang';
                        } elseif ($metodeSelisih === 'saldo_kredit') {
                            $nilaiSaldoKredit = $refundDue;
                            $effectiveMetodeSelisih = 'saldo_kredit';
                        } else {
                            $nilaiRefund = $refundDue;
                            $effectiveMetodeRefund = in_array($metodeSelisih, ['tunai', 'transfer'], true) ? $metodeSelisih : $metodeRefund;
                            $effectiveMetodeSelisih = $effectiveMetodeRefund;
                        }
                    }
                    break;
            }

            // 4. Create header record (preserving legacy produk_id, jumlah, harga_retur from first item/totals)
            $noRetur = $this->documentNumberService->generate('RP', (int) $tanggal->format('Y'));
            $firstItem = $processedItems[0];

            /** @var ReturPelanggan $retur */
            $retur = ReturPelanggan::create([
                'no_retur' => $noRetur,
                'tanggal' => $tanggal->toDateString(),
                'pelanggan_id' => $pelanggan->id,
                'penjualan_id' => $penjualan?->id,
                'metode_penyelesaian' => $metodePenyelesaian,
                'metode_refund' => $effectiveMetodeRefund,
                'bank_refund' => $effectiveMetodeRefund === 'transfer' ? $bankRefund : null,
                'referensi_refund' => $effectiveMetodeRefund === 'transfer' ? $referensiRefund : null,
                'produk_id' => $firstItem['produk']->id,
                'gudang_id' => $defaultGudang->id,
                'user_id' => $userId,
                'jumlah' => $totalQty,
                'harga_retur' => count($processedItems) === 1 ? $firstItem['harga_retur'] : $totalNilaiRetur,
                'total_nilai_retur' => $totalNilaiRetur,
                'total_potongan' => $totalPotongan,
                'nilai_potong_piutang' => $nilaiPotongPiutang,
                'nilai_refund' => $nilaiRefund,
                'nilai_saldo_kredit' => $nilaiSaldoKredit,
                'total_nilai_tukar' => $totalNilaiTukar,
                'selisih_tukar' => $selisihTukar,
                'metode_selisih' => $effectiveMetodeSelisih,
                'alasan' => $alasan ?: null,
                'created_by' => $userId,
            ]);

            // 5. Persist returned items + increase stock ONLY for Layak Jual condition
            foreach ($processedItems as $item) {
                DetailReturPelanggan::create([
                    'retur_pelanggan_id' => $retur->id,
                    'detail_penjualan_id' => $item['detail_penjualan_id'],
                    'produk_id' => $item['produk']->id,
                    'gudang_id' => $item['gudang']->id,
                    'jumlah' => $item['jumlah'],
                    'harga_asal' => $item['harga_asal'],
                    'potongan_persen' => $item['potongan_persen'],
                    'harga_retur' => $item['harga_retur'],
                    'subtotal' => $item['subtotal'],
                    'kondisi' => $item['kondisi'],
                    'catatan' => $item['catatan'],
                ]);

                if ($item['kondisi']->restoresStock()) {
                    $this->stockService->increase(
                        produk: $item['produk'],
                        gudang: $item['gudang'],
                        qty: $item['jumlah'],
                        jenis: JenisMutasiStok::ReturDariPelanggan,
                        referensi: $retur->no_retur,
                        referensiType: 'retur_pelanggan',
                        referensiId: $retur->id,
                        userId: $userId,
                        tanggal: $tanggal
                    );
                }
            }

            // 6. Persist replacement items + decrease stock for Tukar Barang
            foreach ($processedTukarItems as $tItem) {
                DetailTukarReturPelanggan::create([
                    'retur_pelanggan_id' => $retur->id,
                    'produk_id' => $tItem['produk']->id,
                    'gudang_id' => $tItem['gudang']->id,
                    'jumlah' => $tItem['jumlah'],
                    'harga_satuan' => $tItem['harga_satuan'],
                    'subtotal' => $tItem['subtotal'],
                ]);

                $this->stockService->decrease(
                    produk: $tItem['produk'],
                    gudang: $tItem['gudang'],
                    qty: $tItem['jumlah'],
                    jenis: JenisMutasiStok::PenjualanKeluar,
                    referensi: $retur->no_retur.' (Tukar)',
                    referensiType: 'retur_pelanggan_tukar',
                    referensiId: $retur->id,
                    userId: $userId,
                    tanggal: $tanggal
                );
            }

            // 7. Apply financial adjustments atomically
            if ($penjualan && $nilaiPotongPiutang > 0.0) {
                $this->allocationService->recalculateInvoice($penjualan);
            }

            if ($nilaiSaldoKredit > 0.0) {
                $pelanggan->update([
                    'saldo_kredit' => round((float) $pelanggan->saldo_kredit + $nilaiSaldoKredit, 2),
                    'updated_by' => $userId,
                ]);
            }

            return $retur->load([
                'pelanggan',
                'produk',
                'gudang',
                'penjualan',
                'details.produk',
                'details.gudang',
                'tukarDetails.produk',
                'tukarDetails.gudang',
                'user',
            ]);
        });
    }
}

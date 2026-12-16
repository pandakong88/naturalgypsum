<?php

namespace App\Services;

use App\Domains\Administration\Models\ProfilPerusahaan;
use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Receivables\Models\Pembayaran;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Domains\Returns\Models\ReturPelanggan;
use App\Domains\Returns\Models\ReturSupplier;
use App\Domains\Sales\Models\Penjualan;
use Illuminate\Support\Facades\Storage;

class ThermalEscPosService
{
    private const ESC = "\x1B";

    private const GS = "\x1D";

    private const LF = "\n";

    /**
     * Lebar karakter standar printer thermal berdasarkan ukuran kertas (mm).
     */
    public function getLineWidth(int $paperWidthMm = 80): int
    {
        return $paperWidthMm <= 58 ? 32 : 48;
    }

    /**
     * Hasilkan binary ESC/POS untuk Struk Penjualan Kasir.
     *
     * @param  array{is_copy?: bool, print_number?: int, approved_by?: ?string, printed_at?: ?string, reason?: ?string}|null  $copyMeta
     */
    public function buildPenjualanReceipt(
        Penjualan $penjualan,
        int $paperWidthMm = 80,
        bool $openDrawer = false,
        ?array $copyMeta = null
    ): string {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        // Header Toko (Logo + Center + Bold + Double Size)
        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDouble();
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', (int) floor($width / 2));
        $buf .= $this->sizeNormal();
        $buf .= $this->boldOff();

        if (filled($toko->slogan)) {
            $buf .= $this->wrapCentered($toko->slogan, $width);
        }
        if (filled($toko->alamat)) {
            $buf .= $this->wrapCentered($toko->alamat, $width);
        }
        if (filled($toko->telepon)) {
            $buf .= $this->wrapCentered('Telp/WA: '.$toko->telepon, $width);
        }

        if (! empty($copyMeta['is_copy'])) {
            $copyNum = max(2, (int) ($copyMeta['print_number'] ?? 2));
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width, '*');
            $buf .= $this->alignCenter();
            $buf .= $this->boldOn();
            $buf .= $this->wrapCentered("*** COPY / CETAK ULANG #{$copyNum} ***", $width);
            $buf .= $this->boldOff();
            $accInfo = 'ACC: '.($copyMeta['approved_by'] ?: 'Owner');
            if (filled($copyMeta['printed_at'] ?? null)) {
                $accInfo .= ' ('.$copyMeta['printed_at'].')';
            }
            $buf .= $this->wrapCentered($accInfo, $width);
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width, '*');
        } else {
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width);
        }

        // Informasi Transaksi
        $waktu = $penjualan->tanggal->format('d/m/y').($penjualan->created_at ? ' '.$penjualan->created_at->format('H:i') : '');
        $buf .= $this->twoColumn('No: '.$penjualan->no_penjualan, $waktu, $width);

        $kasir = $penjualan->user->name ?? ($penjualan->creator->name ?? 'Kasir');
        $gudang = $penjualan->gudang->nama_gudang ?? 'Gudang';
        $buf .= $this->twoColumn('Kasir: '.$kasir, $gudang, $width);

        $pelanggan = $penjualan->pelanggan->nama ?? 'Umum';
        $tipePelanggan = $penjualan->pelanggan?->tipe?->label() ?? 'Umum';
        $buf .= $this->twoColumn('Plg  : '.$pelanggan, '['.$tipePelanggan.']', $width);

        $statusLabel = match ($penjualan->status_pembayaran->value) {
            'lunas' => '[LUNAS]',
            'sebagian' => '[SEBAGIAN]',
            default => '[TEMPO]',
        };
        $buf .= $this->twoColumn('Bayar: '.$penjualan->getMetodeLabel(), $statusLabel, $width);

        if (filled($penjualan->nama_sopir) || filled($penjualan->plat_nomor)) {
            $buf .= $this->twoColumn(
                'Kirim: '.($penjualan->nama_sopir ?: 'Armada'),
                (string) ($penjualan->plat_nomor ?: ''),
                $width
            );
        }

        $buf .= $this->divider($width);

        // Daftar Item (Opsi 3: Inline Diskon 2 Baris — Ringkas & Transparan)
        $subtotalNetTotal = 0.0;
        $totalDiskon = 0.0;
        $totalItemFisik = 0.0;
        $itemNo = 1;

        foreach ($penjualan->getGroupedDetailsForInvoice() as $detail) {
            $qty = (float) $detail->jumlah;
            $harga = (float) $detail->harga_satuan;
            $gross = round($qty * $harga, 2);
            $subtotalNet = (float) $detail->subtotal;
            $diskonNominal = max(0.0, round($gross - $subtotalNet, 2));

            $totalItemFisik += $qty;
            $subtotalNetTotal += $subtotalNet;
            $totalDiskon += $diskonNominal;

            $satuan = $this->shortUnit($detail->produk?->satuan);
            $namaProduk = $detail->produk->nama ?? '-';

            $buf .= $this->boldOn();
            $buf .= $this->wrapLeft($itemNo.'. '.$namaProduk, $width);
            $buf .= $this->boldOff();

            $qtyStr = $this->formatNumber($qty, $qty == floor($qty) ? 0 : 2);
            $hargaStr = $this->formatNumber($harga);
            $subStr = 'Rp '.$this->formatNumber($subtotalNet);
            $unitPart = $satuan !== '' ? ' '.$satuan : '';
            $baseCalc = $qtyStr.$unitPart.' x '.$hargaStr;

            if ($diskonNominal > 0) {
                $inlineCalc = $baseCalc.' (Disc -'.$this->formatNumber($diskonNominal).')';
                if ((3 + strlen($inlineCalc) + 1 + strlen($subStr)) <= $width) {
                    $buf .= $this->twoColumn($inlineCalc, $subStr, $width, 3);
                } else {
                    $buf .= $this->twoColumn($baseCalc, $subStr, $width, 3);
                    $buf .= $this->wrapLeft('(Disc -Rp '.$this->formatNumber($diskonNominal).')', $width, 3);
                }
            } else {
                $buf .= $this->twoColumn($baseCalc, $subStr, $width, 3);
            }

            $pkgNote = $detail->produk?->getKonversiFisik($qty);
            $showPkgNote = $pkgNote
                && ! empty($pkgNote['has_conversion'])
                && (((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0 || ($pkgNote['qty_lembar'] ?? null) !== null);
            if ($showPkgNote) {
                $buf .= $this->wrapLeft('> '.$pkgNote['badge_text'], $width, 3);
            }

            $itemNo++;
        }

        $buf .= $this->divider($width);

        // Ringkasan Total
        $totalItemStr = $this->formatNumber($totalItemFisik, $totalItemFisik == floor($totalItemFisik) ? 0 : 2);
        $buf .= $this->twoColumn('Total Item ('.$totalItemStr.' unit):', 'Rp '.$this->formatNumber($subtotalNetTotal), $width);

        if ($totalDiskon > 0) {
            $buf .= $this->twoColumn('Anda Hemat Diskon:', 'Rp '.$this->formatNumber($totalDiskon), $width);
        }

        if ((float) $penjualan->biaya_ongkir > 0) {
            $buf .= $this->twoColumn('Ongkir:', 'Rp '.$this->formatNumber((float) $penjualan->biaya_ongkir), $width);
        }

        $buf .= $this->divider($width);

        $buf .= $this->boldOn();
        $buf .= $this->sizeDoubleHeight();
        $buf .= $this->twoColumn('TOTAL:', 'Rp '.$this->formatNumber((float) $penjualan->total_akhir), $width);
        $buf .= $this->sizeNormal();
        $buf .= $this->boldOff();

        $buf .= $this->twoColumn('Bayar:', 'Rp '.$this->formatNumber((float) $penjualan->total_dibayar), $width);

        if ((float) $penjualan->total_dibayar > (float) $penjualan->total_akhir) {
            $kembali = (float) $penjualan->total_dibayar - (float) $penjualan->total_akhir;
            $buf .= $this->boldOn();
            $buf .= $this->twoColumn('Kembali:', 'Rp '.$this->formatNumber($kembali), $width);
            $buf .= $this->boldOff();
        }

        if ((float) $penjualan->sisa_piutang > 0) {
            $buf .= $this->boldOn();
            $buf .= $this->twoColumn('Sisa Tagihan:', 'Rp '.$this->formatNumber((float) $penjualan->sisa_piutang), $width);
            $buf .= $this->boldOff();
        }

        $buf .= $this->divider($width, '=');

        // Footer & Info Rekening (Jika Transfer / Tempo)
        $buf .= $this->alignCenter();
        if (($penjualan->metode_pembayaran === 'transfer' || (float) $penjualan->sisa_piutang > 0)
            && ! empty($toko->rekening_bank)
            && count($toko->rekening_bank) > 0
        ) {
            $buf .= $this->boldOn();
            $buf .= $this->line('REK. TRANSFER RESMI:');
            $buf .= $this->boldOff();

            foreach ($toko->rekening_bank as $bank) {
                if (filled($bank['nama_bank'] ?? null)) {
                    $buf .= $this->wrapCentered(strtoupper((string) $bank['nama_bank']).': '.($bank['nomor_rekening'] ?? '-'), $width);
                    $buf .= $this->wrapCentered('(a.n '.($bank['atas_nama'] ?? '-').')', $width);
                }
            }
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width);
            $buf .= $this->alignCenter();
        }

        $buf .= $this->boldOn();
        $buf .= $this->line('*** TERIMA KASIH ***');
        $buf .= $this->boldOff();

        $footerText = filled($toko->catatan_kaki_faktur)
            ? (string) $toko->catatan_kaki_faktur
            : 'Barang yang sudah dibeli tidak dapat ditukar/dikembalikan tanpa nota resmi.';
        $buf .= $this->wrapCentered($footerText, $width);

        $buf .= $this->feedAndCut(4, $openDrawer);

        return $buf;
    }

    /**
     * Hasilkan binary ESC/POS untuk Surat Jalan / Slip Muat Gudang (TANPA HARGA).
     *
     * @param  array{is_copy?: bool, print_number?: int, approved_by?: ?string, printed_at?: ?string, reason?: ?string}|null  $copyMeta
     */
    public function buildSuratJalanReceipt(
        Penjualan $penjualan,
        int $paperWidthMm = 80,
        ?string $copyLabel = null,
        ?array $copyMeta = null
    ): string {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        // Header Toko + Judul Surat Jalan
        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDoubleHeight();
        $buf .= $this->line('SURAT JALAN / SLIP MUAT');
        $buf .= $this->sizeNormal();
        if (filled($copyLabel)) {
            $buf .= $this->wrapCentered('[ '.$copyLabel.' ]', $width);
        }
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', $width);
        $buf .= $this->boldOff();

        if (filled($toko->telepon)) {
            $buf .= $this->wrapCentered('Telp/WA: '.$toko->telepon, $width);
        }

        if (! empty($copyMeta['is_copy'])) {
            $copyNum = max(2, (int) ($copyMeta['print_number'] ?? 2));
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width, '*');
            $buf .= $this->alignCenter();
            $buf .= $this->boldOn();
            $buf .= $this->wrapCentered("*** COPY / CETAK ULANG #{$copyNum} ***", $width);
            $buf .= $this->boldOff();
            $accInfo = 'ACC: '.($copyMeta['approved_by'] ?: 'Owner');
            if (filled($copyMeta['printed_at'] ?? null)) {
                $accInfo .= ' ('.$copyMeta['printed_at'].')';
            }
            $buf .= $this->wrapCentered($accInfo, $width);
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width, '=');
        } else {
            $buf .= $this->alignLeft();
            $buf .= $this->divider($width, '=');
        }

        // Info Pengiriman & Pelanggan (Tanpa Nominal Uang)
        $waktu = $penjualan->tanggal->format('d/m/y').($penjualan->created_at ? ' '.$penjualan->created_at->format('H:i') : '');
        $buf .= $this->twoColumn('No. SJ: SJ-'.$penjualan->no_penjualan, $waktu, $width);
        $buf .= $this->twoColumn('Penerima:', $penjualan->pelanggan->nama ?? 'Umum', $width);

        $kontakPelanggan = trim((string) ($penjualan->pelanggan?->kontak ?? ''));
        if ($kontakPelanggan !== '' && $kontakPelanggan !== '-') {
            $buf .= $this->twoColumn('Kontak:', $kontakPelanggan, $width);
        }
        $alamatPelanggan = trim((string) ($penjualan->pelanggan?->alamat ?? ''));
        if ($alamatPelanggan !== '' && $alamatPelanggan !== '-') {
            $buf .= $this->wrapLeft('Alamat: '.$alamatPelanggan, $width);
        }
        if (filled($penjualan->nama_sopir) || filled($penjualan->plat_nomor)) {
            $buf .= $this->twoColumn(
                'Armada: '.($penjualan->nama_sopir ?: 'Sopir Toko'),
                (string) ($penjualan->plat_nomor ?: ''),
                $width
            );
        }

        $buf .= $this->divider($width);
        $buf .= $this->boldOn();
        $buf .= $this->line('DAFTAR BARANG MUATAN (CEK FISIK):');
        $buf .= $this->boldOff();

        // Kelompokkan per gudang asal agar petugas gudang langsung tahu lokasi ambil
        $groupedByGudang = $penjualan->details->groupBy(fn ($d) => $d->gudang?->nama_gudang ?? ($penjualan->gudang?->nama_gudang ?? 'Gudang Utama'));
        $itemNo = 1;

        foreach ($groupedByGudang as $namaGudang => $details) {
            $buf .= $this->boldOn();
            $buf .= $this->line('[GUDANG: '.$namaGudang.']');
            $buf .= $this->boldOff();

            foreach ($details as $detail) {
                $qty = (float) $detail->jumlah;
                $satuan = $this->shortUnit($detail->produk?->satuan);
                $namaProduk = $detail->produk->nama ?? '-';
                $qtyStr = $this->formatNumber($qty, $qty == floor($qty) ? 0 : 2);
                $pkgNote = $detail->produk?->getKonversiFisik($qty);

                if ($pkgNote && ($pkgNote['qty_lembar'] ?? null) !== null) {
                    $qtyLbr = (float) $pkgNote['qty_lembar'];
                    $qtyLbrStr = $this->formatNumber($qtyLbr, $qtyLbr == floor($qtyLbr) ? 0 : 2);
                    $qtyBadge = $qtyLbrStr.' lbr ('.$qtyStr.' m)';
                } else {
                    $qtyBadge = $qtyStr.($satuan !== '' ? ' '.$satuan : ' unit');
                }

                $buf .= $this->boldOn();
                $buf .= $this->wrapLeft($itemNo.'. '.$namaProduk, $width);
                $buf .= $this->boldOff();

                $skuPart = filled($detail->produk?->kode_katalog) ? 'SKU: '.$detail->produk->kode_katalog : 'Cek Muat';
                $buf .= $this->boldOn();
                $buf .= $this->twoColumn('[ ] '.$skuPart, 'QTY: '.$qtyBadge, $width, 3);
                $buf .= $this->boldOff();

                // Tampilkan info kemasan besar (Dus/Box/Roll) hanya jika >= 1 kemasan utuh
                $showPkgNote = $pkgNote
                    && ! empty($pkgNote['has_conversion'])
                    && ((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0;
                if ($showPkgNote) {
                    $buf .= $this->wrapLeft('> '.$pkgNote['badge_text'], $width, 3);
                }

                $beliLewat = $detail->pemenuhanBeliLewat;
                if ($beliLewat && ! $beliLewat->isDibatalkan()) {
                    $supLabel = $beliLewat->supplier ? ' ('.$beliLewat->supplier->nama_supplier.')' : '';
                    $buf .= $this->boldOn();
                    $buf .= $this->wrapLeft('> [BELI LEWAT] Muat Gudang: '.$beliLewat->getGudangBreakdownText(), $width, 3);
                    $buf .= $this->wrapLeft('> Ambil Supplier'.$supLabel.': '.$beliLewat->getSupplierBreakdownText(), $width, 3);
                    $buf .= $this->boldOff();
                }

                $itemNo++;
            }
        }

        $ringkasanMuatan = $penjualan->getRingkasanMuatanFisik();
        $buf .= $this->divider($width, '=');
        $buf .= $this->twoColumn('TOTAL ITEM:', $ringkasanMuatan['total_jenis'].' macam', $width);
        $buf .= $this->boldOn();
        $summaryText = $ringkasanMuatan['summary_text'];
        if ((strlen('TOTAL MUATAN FISIK:') + 1 + strlen($summaryText)) <= $width) {
            $buf .= $this->twoColumn('TOTAL MUATAN FISIK:', $summaryText, $width);
        } else {
            $buf .= $this->line('TOTAL MUATAN FISIK:');
            $buf .= $this->wrapLeft($summaryText, $width, 2);
        }
        $buf .= $this->boldOff();

        if (filled($penjualan->keterangan)) {
            $buf .= $this->divider($width);
            $buf .= $this->wrapLeft('Catatan: '.$penjualan->keterangan, $width);
        }

        $buf .= $this->divider($width);

        // 3 Kolom Tanda Tangan Ringkas (presisi spasi)
        $buf .= $this->alignCenter();
        $buf .= $this->line('Harap cek fisik barang saat serah terima.');
        $buf .= self::LF;
        $buf .= $this->alignLeft();
        if ($width >= 42) {
            $buf .= '    Gudang           Sopir          Penerima'.self::LF;
            $buf .= self::LF.self::LF.self::LF;
            $buf .= ' (__________)    (__________)    (__________)'.self::LF;
        } else {
            $buf .= '  Gudang     Sopir    Penerima'.self::LF;
            $buf .= self::LF.self::LF.self::LF;
            $buf .= ' (______)  (______)  (______)'.self::LF;
        }

        $buf .= $this->feedAndCut(4);

        return $buf;
    }

    /**
     * Paket 1-Klik 3 Lembar Auto-Cut (default 1 Struk + 2 Surat Jalan):
     * Lembar 1 = Struk Kasir (harga) -> Potong Otomatis
     * Lembar 2 = Surat Jalan Rangkap 1 (Arsip Gudang / Sopir, tanpa harga) -> Potong Otomatis
     * Lembar 3 = Surat Jalan Rangkap 2 (Untuk Penerima / Pelanggan, tanpa harga) -> Potong Otomatis
     *
     * @param  array{is_copy?: bool, print_number?: int, approved_by?: ?string, printed_at?: ?string, reason?: ?string}|null  $notaCopyMeta
     * @param  array{is_copy?: bool, print_number?: int, approved_by?: ?string, printed_at?: ?string, reason?: ?string}|null  $sjCopyMeta
     */
    public function buildPenjualanWithSuratJalanReceipt(
        Penjualan $penjualan,
        int $paperWidthMm = 80,
        bool $openDrawer = false,
        int $suratJalanCopies = 2,
        ?array $notaCopyMeta = null,
        ?array $sjCopyMeta = null
    ): string {
        $copies = max(1, min(5, $suratJalanCopies));
        $buf = $this->buildPenjualanReceipt($penjualan, $paperWidthMm, $openDrawer, $notaCopyMeta);

        for ($i = 1; $i <= $copies; $i++) {
            $copyLabel = match (true) {
                $copies === 1 => null,
                $copies === 2 && $i === 1 => 'RANGKAP 1 - ARSIP GUDANG',
                $copies === 2 && $i === 2 => 'RANGKAP 2 - PENERIMA',
                default => "RANGKAP {$i} / {$copies}",
            };

            $buf .= $this->buildSuratJalanReceipt($penjualan, $paperWidthMm, $copyLabel, $sjCopyMeta);
        }

        return $buf;
    }

    /**
     * Hasilkan binary ESC/POS untuk Struk Kuitansi Pembayaran Piutang.
     */
    public function buildPembayaranReceipt(Pembayaran $pembayaran, int $paperWidthMm = 80): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDouble();
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', (int) floor($width / 2));
        $buf .= $this->sizeNormal();
        $buf .= $this->boldOff();

        $slogan = filled($toko->slogan) ? (string) $toko->slogan : 'Aplikator dan Penyedia Bahan Gypsum dan PVC';
        $buf .= $this->wrapCentered($slogan, $width);
        $buf .= $this->boldOn();
        $buf .= $this->line('BUKTI PEMBAYARAN PIUTANG');
        $buf .= $this->boldOff();

        $buf .= $this->alignLeft();
        $buf .= $this->divider($width);

        $buf .= $this->twoColumn('No. Bukti', (string) $pembayaran->no_pembayaran, $width);
        $waktu = $pembayaran->tanggal->format('d/m/Y').($pembayaran->created_at ? ' '.$pembayaran->created_at->format('H:i') : '');
        $buf .= $this->twoColumn('Tanggal', $waktu, $width);
        $kasir = $pembayaran->user->name ?? ($pembayaran->creator->name ?? 'Kasir');
        $buf .= $this->twoColumn('Kasir', $kasir, $width);
        $buf .= $this->twoColumn('Pelanggan', $pembayaran->pelanggan->nama ?? 'Umum', $width);
        $buf .= $this->twoColumn('Metode', $pembayaran->metode->label(), $width);

        $buf .= $this->divider($width);
        $buf .= $this->boldOn();
        $buf .= $this->line('ALOKASI FAKTUR:');
        $buf .= $this->boldOff();

        if ($pembayaran->alokasi->isEmpty()) {
            $buf .= $this->alignCenter();
            $buf .= $this->line('(Tidak ada alokasi langsung)');
            $buf .= $this->alignLeft();
        } else {
            foreach ($pembayaran->alokasi as $item) {
                $noFaktur = $item->penjualan->no_penjualan ?? 'Faktur';
                $buf .= $this->boldOn();
                $buf .= $this->twoColumn($noFaktur, 'Rp '.$this->formatNumber((float) $item->jumlah_dialokasikan), $width);
                $buf .= $this->boldOff();

                $tglFaktur = $item->penjualan?->tanggal?->format('d/m/y') ?? '-';
                $sisa = (float) ($item->penjualan?->sisa_piutang ?? 0);
                $buf .= $this->twoColumn(' Tgl: '.$tglFaktur, 'Sisa: Rp '.$this->formatNumber($sisa), $width);
            }
        }

        $buf .= $this->divider($width, '=');

        $buf .= $this->twoColumn('Total Bayar:', 'Rp '.$this->formatNumber((float) $pembayaran->jumlah_bayar), $width);
        $buf .= $this->twoColumn('Total Dialokasi:', 'Rp '.$this->formatNumber((float) $pembayaran->total_dialokasikan), $width);

        if ((float) $pembayaran->sisa_belum_dialokasikan > 0) {
            $buf .= $this->twoColumn('Sisa Titipan:', 'Rp '.$this->formatNumber((float) $pembayaran->sisa_belum_dialokasikan), $width);
        }

        $buf .= $this->divider($width);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDoubleHeight();
        $buf .= $this->twoColumn('PELUNASAN', 'Rp '.$this->formatNumber((float) $pembayaran->total_dialokasikan), $width);
        $buf .= $this->sizeNormal();
        $buf .= $this->boldOff();

        if (filled($pembayaran->catatan)) {
            $buf .= $this->divider($width);
            $buf .= $this->wrapLeft('Ket: '.$pembayaran->catatan, $width);
        }

        $buf .= $this->divider($width);
        $buf .= $this->alignCenter();
        $buf .= $this->line('Terima Kasih Atas Pembayaran Anda');
        $buf .= $this->line('Simpan struk sebagai bukti sah');
        $buf .= $this->boldOn();
        $buf .= $this->line('*** '.($toko->nama_toko ?: 'Natural Gypsum & PVC').' ***');
        $buf .= $this->boldOff();

        $buf .= $this->feedAndCut(4);

        return $buf;
    }

    /**
     * Hasilkan binary ESC/POS untuk Bukti Retur / Nota Kredit Pelanggan (80mm / 58mm + Auto-Cut).
     */
    public function buildReturPelangganReceipt(ReturPelanggan $retur, int $paperWidthMm = 80): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDoubleHeight();
        $buf .= $this->line('BUKTI RETUR / NOTA KREDIT');
        $buf .= $this->sizeNormal();
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', $width);
        $buf .= $this->boldOff();

        if (filled($toko->alamat)) {
            $buf .= $this->wrapCentered($toko->alamat, $width);
        }
        if (filled($toko->telepon)) {
            $buf .= $this->wrapCentered('Telp/WA: '.$toko->telepon, $width);
        }

        if ($retur->isDibatalkan()) {
            $buf .= $this->boldOn();
            $buf .= $this->line('*** DOKUMEN DIBATALKAN (VOID) ***');
            $buf .= $this->boldOff();
        }

        $buf .= $this->alignLeft();
        $buf .= $this->divider($width, '=');

        $waktu = ($retur->tanggal?->format('d/m/y') ?? '-').($retur->created_at ? ' '.$retur->created_at->format('H:i') : '');
        $buf .= $this->twoColumn('No. Retur: '.$retur->no_retur, $waktu, $width);
        $buf .= $this->twoColumn('Pelanggan:', $retur->pelanggan?->nama ?? '-', $width);
        $buf .= $this->twoColumn('Faktur Asal:', $retur->penjualan?->no_penjualan ?? 'Tanpa Faktur', $width);
        $buf .= $this->twoColumn('Gudang:', $retur->gudang?->nama_gudang ?? '-', $width);
        $buf .= $this->twoColumn('Petugas:', $retur->creator?->name ?? $retur->user?->name ?? '-', $width);

        $metode = $retur->metode_penyelesaian ?? MetodePenyelesaianRetur::Refund;
        $buf .= $this->boldOn();
        $buf .= $this->twoColumn('Penyelesaian:', strtoupper($metode->shortLabel()), $width);
        $buf .= $this->boldOff();
        $buf .= $this->divider($width);

        $buf .= $this->boldOn();
        $buf .= $this->line('BARANG DIRETUR:');
        $buf .= $this->boldOff();

        if ($retur->details->isNotEmpty()) {
            foreach ($retur->details as $idx => $det) {
                $kondisi = $det->kondisi ?? KondisiBarangRetur::LayakJual;
                $kondisiTag = $kondisi === KondisiBarangRetur::LayakJual ? '[Layak]' : '[Rusak/BS]';
                $buf .= $this->boldOn();
                $buf .= $this->wrapLeft(($idx + 1).'. '.($det->produk?->nama ?? 'Produk').' '.$kondisiTag, $width);
                $buf .= $this->boldOff();

                $qtyLabel = $this->formatQty((float) $det->jumlah).' '.($det->produk?->satuan?->value ?? 'unit');
                $left = $qtyLabel.' x '.$this->formatNumber((float) $det->harga_retur);
                if ((float) $det->potongan_persen > 0) {
                    $left .= ' (-'.rtrim(rtrim(number_format((float) $det->potongan_persen, 1, ',', '.'), '0'), ',').'%)';
                }
                $buf .= $this->twoColumn($left, $this->formatNumber((float) $det->subtotal), $width, 3);
            }
        } else {
            $buf .= $this->wrapLeft('1. '.($retur->produk?->nama ?? 'Produk'), $width);
            $buf .= $this->twoColumn(
                $this->formatQty((float) $retur->jumlah).' x '.$this->formatNumber((float) $retur->harga_retur),
                $this->formatNumber((float) $retur->subtotal),
                $width,
                3
            );
        }

        if ($retur->tukarDetails->isNotEmpty()) {
            $buf .= $this->divider($width);
            $buf .= $this->boldOn();
            $buf .= $this->line('BARANG PENGGANTI (TUKAR):');
            $buf .= $this->boldOff();

            foreach ($retur->tukarDetails as $idx => $td) {
                $buf .= $this->boldOn();
                $buf .= $this->wrapLeft(($idx + 1).'. '.($td->produk?->nama ?? 'Produk'), $width);
                $buf .= $this->boldOff();

                $qtyLabel = $this->formatQty((float) $td->jumlah).' '.($td->produk?->satuan?->value ?? 'unit');
                $buf .= $this->twoColumn(
                    $qtyLabel.' x '.$this->formatNumber((float) $td->harga_satuan),
                    $this->formatNumber((float) $td->subtotal),
                    $width,
                    3
                );
            }
        }

        $buf .= $this->divider($width, '=');

        $nilaiRetur = (float) ($retur->total_nilai_retur ?: $retur->subtotal);
        $buf .= $this->boldOn();
        $buf .= $this->twoColumn('TOTAL NILAI RETUR', 'Rp '.$this->formatNumber($nilaiRetur), $width);
        $buf .= $this->boldOff();

        if ((float) $retur->total_potongan > 0) {
            $buf .= $this->twoColumn('Potongan Retur:', 'Rp '.$this->formatNumber((float) $retur->total_potongan), $width);
        }
        if ((float) $retur->nilai_potong_piutang > 0) {
            $buf .= $this->twoColumn('Potong Piutang:', 'Rp '.$this->formatNumber((float) $retur->nilai_potong_piutang), $width);
        }
        if ((float) $retur->nilai_refund > 0) {
            $buf .= $this->twoColumn('Refund ('.ucfirst($retur->metode_refund ?? 'tunai').'):', 'Rp '.$this->formatNumber((float) $retur->nilai_refund), $width);
        }
        if ((float) $retur->nilai_saldo_kredit > 0) {
            $buf .= $this->twoColumn('Masuk Saldo Kredit:', 'Rp '.$this->formatNumber((float) $retur->nilai_saldo_kredit), $width);
        }

        if ($metode === MetodePenyelesaianRetur::TukarBarang) {
            $buf .= $this->twoColumn('Total Pengganti:', 'Rp '.$this->formatNumber((float) $retur->total_nilai_tukar), $width);
            $selisih = (float) $retur->selisih_tukar;
            $buf .= $this->boldOn();
            if ($selisih > 0) {
                $buf .= $this->twoColumn('PELANGGAN BAYAR:', 'Rp '.$this->formatNumber($selisih), $width);
            } elseif ($selisih < 0) {
                $buf .= $this->twoColumn('TOKO KEMBALIKAN:', 'Rp '.$this->formatNumber(abs($selisih)), $width);
            } else {
                $buf .= $this->twoColumn('SELISIH TUKAR:', 'IMPAS (Rp 0)', $width);
            }
            $buf .= $this->boldOff();
        }

        if (filled($retur->alasan)) {
            $buf .= $this->divider($width);
            $buf .= $this->wrapLeft('Alasan: '.$retur->alasan, $width);
        }

        $buf .= $this->divider($width);
        $buf .= $this->alignCenter();
        $buf .= $this->line('Simpan bukti ini sebagai nota resmi');
        $buf .= $this->boldOn();
        $buf .= $this->line('*** '.($toko->nama_toko ?: 'Natural Gypsum & PVC').' ***');
        $buf .= $this->boldOff();

        $buf .= $this->feedAndCut(4);

        return $buf;
    }

    /**
     * Hasilkan binary ESC/POS untuk Surat Jalan Retur / Nota Debet Supplier (80mm / 58mm + Auto-Cut).
     */
    public function buildReturSupplierReceipt(ReturSupplier $retur, int $paperWidthMm = 80, bool $showPrices = true): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDoubleHeight();
        $buf .= $this->line($showPrices ? 'NOTA DEBET / RETUR SUPPLIER' : 'SURAT JALAN RETUR SUPPLIER');
        $buf .= $this->sizeNormal();
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', $width);
        $buf .= $this->boldOff();

        if (filled($toko->alamat)) {
            $buf .= $this->wrapCentered($toko->alamat, $width);
        }
        if (filled($toko->telepon)) {
            $buf .= $this->wrapCentered('Telp/WA: '.$toko->telepon, $width);
        }

        if ($retur->isDibatalkan()) {
            $buf .= $this->boldOn();
            $buf .= $this->line('*** DOKUMEN DIBATALKAN (VOID) ***');
            $buf .= $this->boldOff();
        } elseif ($retur->isPending()) {
            $buf .= $this->boldOn();
            $buf .= $this->line('*** STATUS: MENUNGGU SUPPLIER ***');
            $buf .= $this->boldOff();
        }

        $buf .= $this->alignLeft();
        $buf .= $this->divider($width, '=');

        $waktu = ($retur->tanggal?->format('d/m/y') ?? '-').($retur->created_at ? ' '.$retur->created_at->format('H:i') : '');
        $buf .= $this->twoColumn('No. Retur: '.$retur->no_retur, $waktu, $width);
        $buf .= $this->twoColumn('Supplier:', $retur->supplier?->nama_supplier ?? '-', $width);
        $buf .= $this->twoColumn('Ref. PO:', $retur->pembelian?->no_pembelian ?? 'Tanpa PO', $width);
        $buf .= $this->twoColumn('Gudang:', $retur->gudang?->nama_gudang ?? '-', $width);
        if (filled($retur->nama_sopir) || filled($retur->no_polisi)) {
            $buf .= $this->twoColumn('Sopir/Armada:', trim(($retur->nama_sopir ?: '-').' '.($retur->no_polisi ? '('.$retur->no_polisi.')' : '')), $width);
        }
        if ($retur->metode_penyelesaian) {
            $buf .= $this->boldOn();
            $buf .= $this->twoColumn('Penyelesaian:', strtoupper($retur->metode_penyelesaian->shortLabel()), $width);
            $buf .= $this->boldOff();
        }

        $buf .= $this->divider($width);
        $buf .= $this->boldOn();
        $buf .= $this->line('BARANG DIKEMBALIKAN:');
        $buf .= $this->boldOff();

        if ($retur->details->isNotEmpty()) {
            foreach ($retur->details as $idx => $det) {
                $sumber = $det->sumber_stok ?? SumberStokReturSupplier::StokGudang;
                $tag = $sumber === SumberStokReturSupplier::StokGudang ? '[Stok]' : '[BS]';
                $buf .= $this->boldOn();
                $buf .= $this->wrapLeft(($idx + 1).'. '.($det->produk?->nama ?? 'Produk').' '.$tag, $width);
                $buf .= $this->boldOff();

                $qtyLabel = $this->formatQty((float) $det->jumlah).' '.($det->produk?->satuan?->value ?? 'unit');
                if ($showPrices) {
                    $buf .= $this->twoColumn(
                        $qtyLabel.' x '.$this->formatNumber((float) $det->harga_beli),
                        $this->formatNumber((float) $det->subtotal),
                        $width,
                        3
                    );
                } else {
                    $buf .= $this->wrapLeft('Qty: '.$qtyLabel, $width, 3);
                }
            }
        } else {
            $buf .= $this->wrapLeft('1. '.($retur->produk?->nama ?? 'Produk'), $width);
            $buf .= $this->wrapLeft('Qty: '.$this->formatQty((float) $retur->jumlah), $width, 3);
        }

        if ($retur->tukarDetails->isNotEmpty()) {
            $buf .= $this->divider($width);
            $buf .= $this->boldOn();
            $buf .= $this->line('BARANG PENGGANTI DITERIMA:');
            $buf .= $this->boldOff();
            foreach ($retur->tukarDetails as $idx => $td) {
                $buf .= $this->boldOn();
                $buf .= $this->wrapLeft(($idx + 1).'. '.($td->produk?->nama ?? 'Produk'), $width);
                $buf .= $this->boldOff();
                $qtyLabel = $this->formatQty((float) $td->jumlah).' '.($td->produk?->satuan?->value ?? 'unit');
                if ($showPrices) {
                    $buf .= $this->twoColumn(
                        $qtyLabel.' x '.$this->formatNumber((float) $td->harga_satuan),
                        $this->formatNumber((float) $td->subtotal),
                        $width,
                        3
                    );
                } else {
                    $buf .= $this->wrapLeft('Qty: '.$qtyLabel, $width, 3);
                }
            }
        }

        if ($showPrices) {
            $buf .= $this->divider($width, '=');
            $buf .= $this->boldOn();
            $buf .= $this->twoColumn('TOTAL NILAI RETUR', 'Rp '.$this->formatNumber((float) $retur->total_nilai_retur), $width);
            $buf .= $this->boldOff();

            if ((float) $retur->nilai_potong_hutang > 0) {
                $buf .= $this->twoColumn('Potong Hutang PO:', 'Rp '.$this->formatNumber((float) $retur->nilai_potong_hutang), $width);
            }
            if ((float) $retur->nilai_refund > 0) {
                $buf .= $this->twoColumn('Refund Dana:', 'Rp '.$this->formatNumber((float) $retur->nilai_refund), $width);
            }
            if ((float) $retur->nilai_saldo_kredit > 0) {
                $buf .= $this->twoColumn('Saldo Deposit:', 'Rp '.$this->formatNumber((float) $retur->nilai_saldo_kredit), $width);
            }
            if ($retur->metode_penyelesaian === MetodePenyelesaianReturSupplier::TukarBarang) {
                $buf .= $this->twoColumn('Total Pengganti:', 'Rp '.$this->formatNumber((float) $retur->total_nilai_tukar), $width);
            }
        }

        if (filled($retur->alasan)) {
            $buf .= $this->divider($width);
            $buf .= $this->wrapLeft('Alasan: '.$retur->alasan, $width);
        }

        $buf .= $this->divider($width);
        $buf .= $this->alignCenter();
        $buf .= $this->line('Tanda Terima Sopir / Supplier:');
        $buf .= self::LF.self::LF;
        $buf .= $this->line('( .......................... )');
        $buf .= $this->boldOn();
        $buf .= $this->line('*** '.($toko->nama_toko ?: 'Natural Gypsum & PVC').' ***');
        $buf .= $this->boldOff();

        $buf .= $this->feedAndCut(4);

        return $buf;
    }

    /**
     * Hasilkan binary ESC/POS untuk Tes Koneksi & Kalibrasi Printer Thermal (RawBT).
     */
    public function buildTestPrintReceipt(int $paperWidthMm = 80): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
        $buf .= $this->buildLogoRaster($toko, $paperWidthMm);
        $buf .= $this->boldOn();
        $buf .= $this->sizeDouble();
        $buf .= $this->wrapCentered($toko->nama_toko ?: 'NATURAL GYPSUM & PVC', (int) floor($width / 2));
        $buf .= $this->sizeNormal();
        $buf .= $this->line('=== TES PRINTER THERMAL ===');
        $buf .= $this->boldOff();

        $buf .= $this->alignLeft();
        $buf .= $this->divider($width);
        $buf .= $this->twoColumn('Status Koneksi', '[OK / TERHUBUNG]', $width);
        $buf .= $this->twoColumn('Ukuran Kertas', $paperWidthMm.'mm ('.$width.' kol)', $width);
        $buf .= $this->twoColumn('Waktu Tes', now()->format('d/m/Y H:i:s'), $width);
        $buf .= $this->twoColumn('Mode Cetak', 'ESC/POS + Auto-Cut', $width);
        $buf .= $this->divider($width);

        // Penggaris untuk cek apakah karakter terpotong/melipat di kertas
        $ruler = substr(str_repeat('1234567890', 6), 0, $width);
        $buf .= $this->line('Tes Lebar Kolom (1 baris pas):');
        $buf .= $this->line($ruler);
        $buf .= $this->divider($width);

        $buf .= $this->boldOn();
        $buf .= $this->wrapLeft('1. Boardpanel Vifon 30cm CA-303 (30cm x 290cm)', $width);
        $buf .= $this->boldOff();
        $buf .= $this->twoColumn('10 lbr x 95.000', 'Rp 950.000', $width, 3);
        $buf .= $this->wrapLeft('> 1 Dus pas (10 lbr)', $width, 3);
        $buf .= $this->divider($width, '=');

        $buf .= $this->alignCenter();
        $buf .= $this->boldOn();
        $buf .= $this->line('PRINTER SIAP DIPAKAI KASIR!');
        $buf .= $this->boldOff();
        $buf .= $this->line('Auto-cutter akan memotong otomatis.');

        $buf .= $this->feedAndCut(4);

        return $buf;
    }

    /**
     * Kembalikan payload siap pakai untuk Android Chrome Intent RawBT & Direct URI.
     *
     * @return array{base64: string, intent_url: string, direct_url: string, width_mm: int, columns: int}
     */
    public function toRawBtPayload(string $escPosBinary, int $paperWidthMm = 80): array
    {
        $base64 = base64_encode($escPosBinary);

        return [
            'base64' => $base64,
            'intent_url' => 'intent:base64,'.$base64.'#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;',
            'direct_url' => 'rawbt:base64,'.$base64,
            'width_mm' => $paperWidthMm <= 58 ? 58 : 80,
            'columns' => $this->getLineWidth($paperWidthMm),
        ];
    }

    /**
     * Render logo toko (upload kustom PNG/JPG/WebP atau monogram default Natural Gypsum & PVC)
     * menjadi ESC/POS Raster Bit Image (GS v 0) siap cetak di printer thermal.
     */
    private function buildLogoRaster(ProfilPerusahaan $toko, int $paperWidthMm): string
    {
        if (! extension_loaded('gd')) {
            return '';
        }

        try {
            $maxWidth = $paperWidthMm <= 58 ? 104 : 136;
            $maxHeight = $paperWidthMm <= 58 ? 88 : 112;

            $canvas = null;
            $customPath = $this->resolveCustomRasterLogoPath($toko);

            if ($customPath !== null) {
                $raw = @file_get_contents($customPath);
                if ($raw !== false) {
                    $src = @imagecreatefromstring($raw);
                    if ($src !== false) {
                        $srcW = imagesx($src);
                        $srcH = imagesy($src);
                        if ($srcW > 0 && $srcH > 0) {
                            $scale = min($maxWidth / $srcW, $maxHeight / $srcH, 1.0);
                            $dstW = max(8, (int) (floor(($srcW * $scale) / 8) * 8));
                            $dstH = max(8, (int) round($srcH * $scale));

                            $canvas = imagecreatetruecolor($dstW, $dstH);
                            $white = imagecolorallocate($canvas, 255, 255, 255);
                            imagefill($canvas, 0, 0, $white);
                            imagealphablending($canvas, true);
                            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
                        }
                        imagedestroy($src);
                    }
                }
            }

            if ($canvas === null) {
                $canvas = $this->renderDefaultMonogramImage($maxWidth, $maxHeight);
            }

            if ($canvas === null) {
                return '';
            }

            $raster = $this->gdImageToEscPosRaster($canvas);
            imagedestroy($canvas);

            return $raster.self::LF;
        } catch (\Throwable) {
            return '';
        }
    }

    private function resolveCustomRasterLogoPath(ProfilPerusahaan $toko): ?string
    {
        if (! filled($toko->logo_path)) {
            return null;
        }

        $path = (string) $toko->logo_path;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return null;
        }

        if (str_starts_with($path, 'images/')) {
            $full = public_path($path);

            return is_file($full) ? $full : null;
        }

        if (Storage::disk('public')->exists($path)) {
            $full = Storage::disk('public')->path($path);

            return is_file($full) ? $full : null;
        }

        return null;
    }

    /**
     * Render monogram arsitektural 'N' + 3 bilah fluted PVC dari logo-natural-modern-kop.svg
     * secara presisi ke kanvas GD monokrom (sangat tajam di printer thermal).
     */
    private function renderDefaultMonogramImage(int $maxWidth, int $maxHeight): ?\GdImage
    {
        $svgW = 200.0;
        $svgH = 184.0;
        $scale = min($maxWidth / $svgW, $maxHeight / $svgH);

        $w = max(8, (int) (ceil(($svgW * $scale) / 8) * 8));
        $h = max(8, (int) round($svgH * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        if ($canvas === false) {
            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        imagefill($canvas, 0, 0, $white);

        $sx = fn (float $x): int => (int) round($x * $scale);
        $sy = fn (float $y): int => (int) round($y * $scale);

        // Pilar kiri + diagonal Gypsum ('N' solid hitam)
        $nPoints = [
            $sx(12), $sy(8),
            $sx(68), $sy(8),
            $sx(123), $sy(94),
            $sx(123), $sy(176),
            $sx(68), $sy(90),
            $sx(68), $sy(176),
            $sx(12), $sy(176),
        ];
        imagefilledpolygon($canvas, $nPoints, $black);

        // 3 Bilah vertikal Fluted PVC/WPC dengan alur tengah tipis agar kontras di kertas thermal
        $slats = [
            [128, 143],
            [150, 165],
            [172, 187],
        ];

        foreach ($slats as [$x1, $x2]) {
            imagefilledrectangle($canvas, $sx($x1), $sy(8), $sx($x2), $sy(176), $black);
            $mid = ($x1 + $x2) / 2.0;
            imagefilledrectangle($canvas, $sx($mid - 1.5), $sy(14), $sx($mid + 1.5), $sy(170), $white);
        }

        return $canvas;
    }

    /**
     * Konversi GdImage ke perintah ESC/POS Raster Bit Image (GS v 0).
     */
    private function gdImageToEscPosRaster(\GdImage $image): string
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $widthBytes = (int) ceil($w / 8);

        $data = '';
        for ($y = 0; $y < $h; $y++) {
            for ($bx = 0; $bx < $widthBytes; $bx++) {
                $byte = 0;
                for ($bit = 0; $bit < 8; $bit++) {
                    $x = ($bx * 8) + $bit;
                    if ($x < $w) {
                        $rgb = imagecolorat($image, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        $luminance = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                        if ($luminance < 165) {
                            $byte |= (1 << (7 - $bit));
                        }
                    }
                }
                $data .= chr($byte);
            }
        }

        $xL = chr($widthBytes & 0xFF);
        $xH = chr(($widthBytes >> 8) & 0xFF);
        $yL = chr($h & 0xFF);
        $yH = chr(($h >> 8) & 0xFF);

        // GS v 0 m xL xH yL yH d1...dk (m = 0 normal mode)
        return self::GS."v\x30\x00".$xL.$xH.$yL.$yH.$data;
    }

    private function initPrinter(): string
    {
        // ESC @ (Reset) + Select PC437 Code Table (standard Epson TM-T81/T82/Xprinter)
        return self::ESC.'@'.self::ESC."t\x00";
    }

    private function alignLeft(): string
    {
        return self::ESC."a\x00";
    }

    private function alignCenter(): string
    {
        return self::ESC."a\x01";
    }

    private function boldOn(): string
    {
        return self::ESC."E\x01";
    }

    private function boldOff(): string
    {
        return self::ESC."E\x00";
    }

    private function sizeNormal(): string
    {
        return self::GS."!\x00";
    }

    private function sizeDoubleHeight(): string
    {
        return self::GS."!\x01";
    }

    private function sizeDouble(): string
    {
        return self::GS."!\x11";
    }

    private function feedAndCut(int $lines = 4, bool $openDrawer = false): string
    {
        $cmd = self::ESC.'d'.chr(max(1, min(10, $lines)));

        if ($openDrawer) {
            // ESC p 0 25 250 — standar pulse pembuka laci kasir RJ11
            $cmd .= self::ESC."p\x00\x19\xFA";
        }

        // GS V 66 0 — Feed & Partial Cut (universal untuk Epson TM-T81, TM-T82, Xprinter)
        $cmd .= self::GS."V\x42\x00";

        return $cmd;
    }

    private function divider(int $width, string $char = '-'): string
    {
        return str_repeat($char, $width).self::LF;
    }

    private function line(string $text): string
    {
        return $this->sanitize($text).self::LF;
    }

    private function shortUnit(?SatuanProduk $satuan): string
    {
        return match ($satuan) {
            SatuanProduk::Meter => 'm',
            SatuanProduk::Lembar => 'lbr',
            SatuanProduk::Batang => 'btg',
            SatuanProduk::Zak => 'zak',
            SatuanProduk::Dus => 'dus',
            SatuanProduk::Pcs => 'pcs',
            default => '',
        };
    }

    private function wrapLeft(string $text, int $width, int $indent = 0): string
    {
        $clean = $this->sanitize($text);
        if ($clean === '') {
            return '';
        }

        $prefix = $indent > 0 ? str_repeat(' ', $indent) : '';
        $usableWidth = max(10, $width - $indent);
        $lines = explode(self::LF, wordwrap($clean, $usableWidth, self::LF, true));

        return implode(self::LF, array_map(fn (string $l): string => $prefix.$l, $lines)).self::LF;
    }

    private function wrapCentered(string $text, int $width): string
    {
        return $this->wrapLeft($text, max(10, $width));
    }

    private function twoColumn(string $left, string $right, int $width, int $indent = 0): string
    {
        $prefix = $indent > 0 ? str_repeat(' ', $indent) : '';
        $cleanLeft = $prefix.$this->sanitize($left);
        $cleanRight = $this->sanitize($right);

        $rightLen = strlen($cleanRight);
        $maxLeft = max(1, $width - $rightLen - 1);

        if (strlen($cleanLeft) > $maxLeft) {
            $cleanLeft = substr($cleanLeft, 0, $maxLeft);
        }

        $spaces = max(1, $width - strlen($cleanLeft) - $rightLen);

        return $cleanLeft.str_repeat(' ', $spaces).$cleanRight.self::LF;
    }

    private function formatNumber(float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    private function formatQty(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',') ?: '0';
    }

    /**
     * Bersihkan karakter non-ASCII / tag HTML agar printer thermal mencetak teks bersih tanpa simbol rusak.
     */
    private function sanitize(string $text): string
    {
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $replacements = [
            '×' => 'x',
            '–' => '-',
            '—' => '-',
            '•' => '*',
            '±' => '+/-',
            '“' => '"',
            '”' => '"',
            '‘' => "'",
            '’' => "'",
            "\r\n" => ' ',
            "\r" => ' ',
            "\n" => ' ',
        ];

        $plain = strtr($plain, $replacements);
        $ascii = preg_replace('/[^\x20-\x7E]/', '', $plain) ?? '';

        return trim(preg_replace('/\s+/', ' ', $ascii) ?? '');
    }
}

<?php

namespace App\Services;

use App\Domains\Administration\Models\ProfilPerusahaan;
use App\Domains\Receivables\Models\Pembayaran;
use App\Domains\Sales\Models\Penjualan;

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
     */
    public function buildPenjualanReceipt(Penjualan $penjualan, int $paperWidthMm = 80, bool $openDrawer = false): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        // Header Toko (Center + Bold + Double Size)
        $buf .= $this->alignCenter();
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

        $buf .= $this->alignLeft();
        $buf .= $this->divider($width);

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

        // Daftar Item
        $subtotalProduk = 0.0;
        $totalItemFisik = 0.0;

        foreach ($penjualan->getGroupedDetailsForInvoice() as $detail) {
            $qty = (float) $detail->jumlah;
            $totalItemFisik += $qty;
            $subtotalProduk += (float) $detail->subtotal;
            $satuan = $detail->produk?->satuan?->label() ?? '';
            $namaProduk = $detail->produk->nama ?? '-';

            $buf .= $this->boldOn();
            $buf .= $this->wrapLeft($namaProduk, $width);
            $buf .= $this->boldOff();

            $qtyStr = $this->formatNumber($qty, $qty == floor($qty) ? 0 : 2);
            $hargaStr = $this->formatNumber((float) $detail->harga_satuan);
            $subStr = 'Rp '.$this->formatNumber((float) $detail->subtotal);
            $buf .= $this->twoColumn(' '.$qtyStr.' '.$satuan.' x '.$hargaStr, $subStr, $width);

            $pkgNote = $detail->produk?->getKonversiFisik($qty);
            if ($pkgNote && ! empty($pkgNote['has_conversion'])) {
                $buf .= $this->wrapLeft(' > '.$pkgNote['badge_text'], $width);
            }

            if ((float) $detail->nilai_diskon > 0) {
                $discStr = $detail->jenis_diskon?->value === 'persentase'
                    ? '-'.$this->formatNumber((float) $detail->nilai_diskon, 1).'%'
                    : '-Rp '.$this->formatNumber((float) $detail->nilai_diskon);
                $buf .= $this->twoColumn('  * Diskon', $discStr, $width);
            }
        }

        $buf .= $this->divider($width);

        // Ringkasan Total
        $totalItemStr = $this->formatNumber($totalItemFisik, $totalItemFisik == floor($totalItemFisik) ? 0 : 2);
        $buf .= $this->twoColumn('Item ('.$totalItemStr.' unit):', 'Rp '.$this->formatNumber($subtotalProduk), $width);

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
     * Hasilkan binary ESC/POS untuk Struk Kuitansi Pembayaran Piutang.
     */
    public function buildPembayaranReceipt(Pembayaran $pembayaran, int $paperWidthMm = 80): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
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
     * Hasilkan binary ESC/POS untuk Tes Koneksi & Kalibrasi Printer Thermal (RawBT).
     */
    public function buildTestPrintReceipt(int $paperWidthMm = 80): string
    {
        $toko = ProfilPerusahaan::getSettings();
        $width = $this->getLineWidth($paperWidthMm);
        $buf = $this->initPrinter();

        $buf .= $this->alignCenter();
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
        $buf .= $this->wrapLeft('Boardpanel Vifon 30cm CA-303 (30cm x 290cm)', $width);
        $buf .= $this->boldOff();
        $buf .= $this->twoColumn(' 10 Lembar x 95.000', 'Rp 950.000', $width);
        $buf .= $this->wrapLeft(' > 1 Dus pas (10 lbr)', $width);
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

    private function wrapLeft(string $text, int $width): string
    {
        $clean = $this->sanitize($text);
        if ($clean === '') {
            return '';
        }

        $wrapped = wordwrap($clean, $width, self::LF, true);

        return $wrapped.self::LF;
    }

    private function wrapCentered(string $text, int $width): string
    {
        return $this->wrapLeft($text, max(10, $width));
    }

    private function twoColumn(string $left, string $right, int $width): string
    {
        $cleanLeft = $this->sanitize($left);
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

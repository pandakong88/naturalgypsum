<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Produksi - {{ $produksi->no_produksi }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11.5px;
            color: #0f172a;
            background-color: #f1f5f9;
            padding: 16px;
            line-height: 1.4;
        }
        .page-container {
            position: relative;
            max-width: 840px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
            border-radius: 6px;
            overflow: hidden;
        }
        .action-bar {
            max-width: 840px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .btn-primary {
            background-color: #18181B;
            color: #ffffff;
        }
        .btn-primary:hover {
            background-color: #27272A;
        }
        .btn-outline {
            background-color: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .watermark-void {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-24deg);
            font-size: 64px;
            font-weight: 900;
            color: rgba(220, 38, 38, 0.12);
            border: 6px solid rgba(220, 38, 38, 0.16);
            padding: 8px 28px;
            letter-spacing: 6px;
            pointer-events: none;
            text-transform: uppercase;
            z-index: 1;
        }

        /* Kop Surat */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #18181B;
            padding-bottom: 12px;
            margin-bottom: 14px;
            gap: 14px;
            flex-wrap: wrap;
        }
        .company-brand {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            flex: 1;
            min-width: 240px;
        }
        .company-logo {
            height: 46px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }
        .company-info h1 {
            font-size: 16px;
            font-weight: 800;
            color: #18181B;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .company-info .subtitle {
            font-size: 10.5px;
            color: #B87D4B;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .company-info .contact {
            font-size: 10px;
            color: #475569;
            line-height: 1.35;
        }
        .title-block {
            text-align: right;
            min-width: 220px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: 800;
            color: #18181B;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .doc-no {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12.5px;
            font-weight: 800;
            color: #18181B;
            background: #FAF8F5;
            border: 1px solid #B87D4B;
            border-radius: 4px;
            padding: 3px 9px;
        }
        .status-pill {
            display: inline-block;
            margin-top: 5px;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .status-aktif {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .status-batal {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Metadata Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 9px 12px;
            background: #f8fafc;
        }
        .meta-box-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
            margin-bottom: 5px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1.5px 0;
            font-size: 10.5px;
            vertical-align: top;
        }
        .meta-table td.label {
            color: #64748b;
            width: 108px;
            white-space: nowrap;
        }
        .meta-table td.val {
            color: #0f172a;
            font-weight: 600;
        }

        /* Section Title & Data Tables */
        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 14px 0 6px 0;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #18181B;
        }
        .section-heading h2 {
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #18181B;
            letter-spacing: 0.3px;
        }
        .section-heading.material {
            border-bottom-color: #B87D4B;
        }
        .section-heading.material h2 {
            color: #92400e;
        }
        .section-badge {
            font-size: 10px;
            font-weight: 700;
            color: #475569;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            white-space: nowrap;
        }
        table.data-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10.5px;
            vertical-align: middle;
        }
        table.data-table tfoot td {
            background: #f8fafc;
            font-weight: 800;
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .nowrap { white-space: nowrap; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .text-muted { color: #64748b; font-size: 9.5px; }
        .text-green { color: #15803d; }
        .text-red { color: #b91c1c; }

        /* Signature Block */
        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .sig-box {
            text-align: center;
            font-size: 10.5px;
        }
        .sig-role {
            font-weight: 700;
            color: #18181B;
            margin-bottom: 2px;
        }
        .sig-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-bottom: 46px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 600;
            color: #0f172a;
            width: 82%;
            margin: 0 auto;
        }
        .doc-footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #64748b;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .action-bar {
                display: none !important;
            }
            .page-container {
                max-width: 100%;
                box-shadow: none;
                border-radius: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    @php
        $fmtQty = fn (float $n): string => floor($n) == $n ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
        $totalQtyOutput = (float) $produksi->details->sum('jumlah');
        $nilaiOutput = $produksi->estimasi_nilai_output;
        $biayaBahan = $produksi->estimasi_biaya_bahan;
        $logoUrl = $profil->logo_url ?: asset('images/logo-natural-modern-kop.svg');
    @endphp

    <!-- Screen-Only Action Bar -->
    <div class="action-bar">
        <a href="{{ route('produksi.show', $produksi->id) }}" class="btn btn-outline">
            &larr; Kembali ke Detail Produksi
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Cetak Bukti Produksi (A4)
        </button>
    </div>

    <div class="page-container">
        @if ($produksi->trashed())
            <div class="watermark-void">DIBATALKAN</div>
        @endif

        <!-- Kop Surat Resmi -->
        <div class="doc-header">
            <div class="company-brand">
                <img src="{{ $logoUrl }}" alt="{{ $profil->nama_toko }}" class="company-logo">
                <div class="company-info">
                    <h1>{{ $profil->nama_toko ?: 'NATURAL GYPSUM & PVC' }}</h1>
                    @if (filled($profil->subjudul_toko))
                        <div class="subtitle">{{ $profil->subjudul_toko }}</div>
                    @endif
                    <div class="contact">
                        @if (filled($profil->alamat))
                            <div>{{ $profil->alamat }}</div>
                        @endif
                        @if (filled($profil->telepon))
                            <div>Telp/WA: {{ $profil->telepon }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="title-block">
                <div class="doc-title">BUKTI HASIL PRODUKSI</div>
                <div class="doc-subtitle">Berita Acara Serah Terima Workshop &rarr; Gudang</div>
                <div class="doc-no">{{ $produksi->no_produksi }}</div>
                <div>
                    @if ($produksi->trashed())
                        <span class="status-pill status-batal">DIBATALKAN (STOK DITARIK)</span>
                    @else
                        <span class="status-pill status-aktif">SELESAI &bull; STOK MASUK</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Informasi Batch & Gudang -->
        <div class="meta-grid">
            <div class="meta-box">
                <div class="meta-box-title">Informasi Gudang &amp; Waktu</div>
                <table class="meta-table">
                    <tr>
                        <td class="label">Tanggal Selesai</td>
                        <td class="val">: {{ $produksi->tanggal->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Gudang Tujuan</td>
                        <td class="val">: {{ $produksi->gudang->nama_gudang ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Lokasi Gudang</td>
                        <td class="val">: {{ $produksi->gudang->lokasi ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Waktu Input</td>
                        <td class="val">: {{ $produksi->created_at?->format('d/m/Y H:i') }} WIB</td>
                    </tr>
                </table>
            </div>

            <div class="meta-box">
                <div class="meta-box-title">Pelaksana Workshop &amp; Catatan</div>
                <table class="meta-table">
                    <tr>
                        <td class="label">Shift / Sesi</td>
                        <td class="val">: {{ $batchShift ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kepala Tukang</td>
                        <td class="val">: {{ $batchPenanggungJawab ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Admin Pencatat</td>
                        <td class="val">: {{ $produksi->user->name ?? ($produksi->creator->name ?? 'Sistem') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Catatan Batch</td>
                        <td class="val">: {{ $batchCatatanBersih ?: '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tabel 1: Barang Jadi Masuk -->
        <div class="section-heading">
            <h2>1. Rincian Barang Jadi Diterima Gudang (Stok Masuk)</h2>
            <span class="section-badge">{{ $produksi->details->count() }} Jenis &bull; Total {{ $fmtQty($totalQtyOutput) }} Unit</span>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 32px;">No</th>
                    <th>Nama Produk / Motif &amp; SKU</th>
                    <th style="width: 135px;">Kategori / Merek</th>
                    <th class="text-right" style="width: 115px;">Qty Masuk</th>
                    @if ($canViewHpp)
                        <th class="text-right" style="width: 95px;">HPP Satuan</th>
                        <th class="text-right" style="width: 110px;">Nilai (HPP)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($produksi->details as $idx => $detail)
                    @php
                        $p = $detail->produk;
                        $qty = (float) $detail->jumlah;
                        $hpp = (float) ($p?->harga_beli ?: $p?->harga_jual ?: 0);
                        $subtotal = $qty * $hpp;
                        $konv = ($p && $qty > 0) ? $p->getKonversiFisik($qty) : null;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $p->nama ?? '-' }}</strong>
                            <div class="text-muted mono">
                                SKU: {{ $p->kode_katalog ?? '-' }}
                                @if ($p?->ukuran)
                                    &bull; {{ $p->ukuran }}
                                @endif
                            </div>
                        </td>
                        <td>
                            {{ $p->kategori->nama_kategori ?? '-' }}
                            @if ($p?->merek)
                                <div class="text-muted">{{ $p->merek->nama_merek }}</div>
                            @endif
                        </td>
                        <td class="text-right nowrap mono text-green">
                            <strong>+{{ $fmtQty($qty) }} {{ $p?->satuan?->label() ?? 'Unit' }}</strong>
                            @if ($konv && ! empty($konv['has_conversion']))
                                <div class="text-muted">{{ $konv['badge_text'] }}</div>
                            @endif
                        </td>
                        @if ($canViewHpp)
                            <td class="text-right nowrap mono">Rp {{ number_format($hpp, 0, ',', '.') }}</td>
                            <td class="text-right nowrap mono"><strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right">TOTAL HASIL PRODUKSI MASUK:</td>
                    <td class="text-right nowrap mono text-green">+{{ $fmtQty($totalQtyOutput) }} Unit</td>
                    @if ($canViewHpp)
                        <td></td>
                        <td class="text-right nowrap mono text-green">Rp {{ number_format($nilaiOutput, 0, ',', '.') }}</td>
                    @endif
                </tr>
            </tfoot>
        </table>

        <!-- Tabel 2: Bahan Baku Terpakai (jika ada) -->
        @if ($produksi->bahanMutations->isNotEmpty())
            @php
                $totalQtyBahan = (float) $produksi->bahanMutations->sum(fn ($m) => abs((float) $m->jumlah));
            @endphp
            <div class="section-heading material">
                <h2>2. Rincian Bahan Baku Terpakai (Pemakaian Internal)</h2>
                <span class="section-badge">{{ $produksi->bahanMutations->count() }} Jenis Bahan Baku</span>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 32px;">No</th>
                        <th>Nama Bahan Baku &amp; SKU</th>
                        <th style="width: 135px;">Kategori</th>
                        <th class="text-right" style="width: 115px;">Qty Dipakai</th>
                        @if ($canViewHpp)
                            <th class="text-right" style="width: 95px;">HPP Satuan</th>
                            <th class="text-right" style="width: 110px;">Biaya Bahan</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($produksi->bahanMutations as $mIdx => $mutasi)
                        @php
                            $mp = $mutasi->produk;
                            $mQty = abs((float) $mutasi->jumlah);
                            $mHpp = (float) ($mp?->harga_beli ?: 0);
                            $mSub = $mQty * $mHpp;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $mIdx + 1 }}</td>
                            <td>
                                <strong>{{ $mp->nama ?? '-' }}</strong>
                                <div class="text-muted mono">SKU: {{ $mp->kode_katalog ?? '-' }}</div>
                            </td>
                            <td>{{ $mp->kategori->nama_kategori ?? '-' }}</td>
                            <td class="text-right nowrap mono text-red">
                                <strong>-{{ $fmtQty($mQty) }} {{ $mp?->satuan?->label() ?? 'Unit' }}</strong>
                            </td>
                            @if ($canViewHpp)
                                <td class="text-right nowrap mono">Rp {{ number_format($mHpp, 0, ',', '.') }}</td>
                                <td class="text-right nowrap mono text-red"><strong>Rp {{ number_format($mSub, 0, ',', '.') }}</strong></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right">TOTAL PEMAKAIAN BAHAN BAKU:</td>
                        <td class="text-right nowrap mono text-red">-{{ $fmtQty($totalQtyBahan) }} Unit</td>
                        @if ($canViewHpp)
                            <td></td>
                            <td class="text-right nowrap mono text-red">Rp {{ number_format($biayaBahan, 0, ',', '.') }}</td>
                        @endif
                    </tr>
                </tfoot>
            </table>
        @endif

        <!-- Blok Tanda Tangan Serah Terima -->
        <div class="signature-grid">
            <div class="sig-box">
                <div class="sig-role">Diserahkan Oleh,</div>
                <div class="sig-sub">Kepala Tukang / Pelaksana Workshop</div>
                <div class="sig-line">{{ $batchPenanggungJawab ?: '( .................................... )' }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Diterima &amp; Diperiksa Oleh,</div>
                <div class="sig-sub">Admin Gudang ({{ $produksi->gudang->nama_gudang ?? 'Gudang' }})</div>
                <div class="sig-line">{{ $produksi->user->name ?? ($produksi->creator->name ?? '( .................................... )') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Mengetahui,</div>
                <div class="sig-sub">Pimpinan / Owner Toko</div>
                <div class="sig-line">( .................................... )</div>
            </div>
        </div>

        <div class="doc-footer">
            <span>Dokumen resmi internal {{ $profil->nama_toko ?: 'Natural Gypsum & PVC' }}</span>
            <span>Dicetak pada: {{ now()->format('d/m/Y H:i') }} WIB</span>
        </div>
    </div>
</body>
</html>

@php
    $toko = \App\Domains\Administration\Models\ProfilPerusahaan::getSettings();
    $fmtQty = static function (float $val): string {
        return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
    };
    $isVoid = $retur->isDibatalkan();
    $isPending = $retur->isPending();
    $metode = $retur->metode_penyelesaian;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Jalan Retur Supplier - {{ $retur->no_retur }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11.5px;
            color: #0f172a;
            background-color: #f1f5f9;
            padding: 16px;
            line-height: 1.45;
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
        .btn-primary { background-color: #18181B; color: #fff; }
        .btn-outline { background-color: #fff; color: #334155; border-color: #cbd5e1; }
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
        .watermark {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-24deg);
            font-size: 52px;
            font-weight: 900;
            padding: 8px 26px;
            letter-spacing: 5px;
            pointer-events: none;
            text-transform: uppercase;
            z-index: 1;
        }
        .watermark-void { color: rgba(220, 38, 38, 0.13); border: 6px solid rgba(220, 38, 38, 0.18); }
        .watermark-pending { color: rgba(217, 119, 6, 0.12); border: 5px solid rgba(217, 119, 6, 0.16); }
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
        .company-brand { display: flex; align-items: flex-start; gap: 12px; flex: 1; min-width: 240px; }
        .company-logo { height: 46px; width: auto; object-fit: contain; flex-shrink: 0; }
        .company-info h1 { font-size: 16px; font-weight: 800; color: #18181B; text-transform: uppercase; }
        .company-info .subtitle { font-size: 10.5px; color: #B87D4B; font-weight: 700; margin-bottom: 2px; }
        .company-info p { font-size: 10px; color: #475569; line-height: 1.35; }
        .doc-title-block { text-align: right; min-width: 220px; }
        .doc-title { font-size: 14.5px; font-weight: 800; color: #18181B; text-transform: uppercase; }
        .doc-number { font-family: "Courier New", Courier, monospace; font-size: 13px; font-weight: 700; color: #1d4ed8; margin-top: 2px; }
        .doc-badge {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
            border-radius: 4px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
        }
        .meta-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 14px; }
        .meta-box { border: 1px solid #e2e8f0; border-radius: 5px; padding: 10px 12px; background: #f8fafc; }
        .meta-box h4 { font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 5px; }
        .meta-row { display: flex; justify-content: space-between; gap: 8px; font-size: 11px; margin-bottom: 2px; }
        .meta-row span:first-child { color: #64748b; }
        .meta-row strong { color: #0f172a; text-align: right; }
        .section-title { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #18181B; margin: 12px 0 6px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th { background: #18181B; color: #fff; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 6px 8px; text-align: left; border: 1px solid #18181B; }
        td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: top; font-size: 11px; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .pill { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 9.5px; font-weight: 700; }
        .pill-stok { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .pill-bs { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .summary-wrap { display: flex; justify-content: space-between; gap: 16px; margin-top: 8px; margin-bottom: 18px; flex-wrap: wrap; }
        .notes-box { flex: 1; min-width: 240px; border: 1px dashed #cbd5e1; border-radius: 5px; padding: 10px 12px; font-size: 10.5px; background: #fff; }
        .totals-box { width: 300px; max-width: 100%; border: 1px solid #cbd5e1; border-radius: 5px; padding: 10px 12px; background: #f8fafc; }
        .total-line { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 11px; }
        .total-line.grand { border-top: 1.5px solid #18181B; padding-top: 6px; margin-top: 6px; font-size: 12.5px; font-weight: 800; color: #18181B; }
        .sign-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 24px; text-align: center; }
        .sign-col { font-size: 10.5px; }
        .sign-space { height: 56px; }
        .sign-line { border-top: 1px solid #334155; padding-top: 4px; font-weight: 700; color: #0f172a; }
        @media print {
            body { background: #fff; padding: 0; }
            .action-bar { display: none !important; }
            .page-container { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            @page { size: A4 portrait; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="action-bar">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('retur-supplier.show', $retur->id) }}" class="btn btn-outline">&larr; Kembali ke Detail</a>
            @if ($canViewPrices)
                @if ($showPrices)
                    <a href="{{ route('retur-supplier.print.bukti', ['id' => $retur->id, 'tanpa_harga' => 1]) }}" class="btn btn-outline">Mode Surat Jalan (Tanpa Harga)</a>
                @else
                    <a href="{{ route('retur-supplier.print.bukti', $retur->id) }}" class="btn btn-outline">Tampilkan Harga (Nota Debet)</a>
                @endif
            @endif
            <a href="{{ route('retur-supplier.print.thermal', $retur->id) }}" class="btn btn-outline">Struk Thermal</a>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak Dokumen (A4)</button>
    </div>

    <div class="page-container">
        @if ($isVoid)
            <div class="watermark watermark-void">DIBATALKAN</div>
        @elseif ($isPending)
            <div class="watermark watermark-pending">MENUNGGU SUPPLIER</div>
        @endif

        <div class="doc-header">
            <div class="company-brand">
                @if ($toko->logo_url)
                    <img src="{{ $toko->logo_url }}" alt="Logo" class="company-logo">
                @endif
                <div class="company-info">
                    <h1>{{ $toko->nama_toko ?: 'NATURAL GYPSUM & PVC' }}</h1>
                    <div class="subtitle">Distributor Plafon PVC, Gypsum, Besi Hollow &amp; Aksesori Interior</div>
                    @if (filled($toko->alamat)) <p>{{ $toko->alamat }}</p> @endif
                    @if (filled($toko->telepon)) <p>Telp / WhatsApp: {{ $toko->telepon }}</p> @endif
                </div>
            </div>
            <div class="doc-title-block">
                <div class="doc-title">{{ $showPrices ? 'SURAT JALAN RETUR / NOTA DEBET' : 'SURAT JALAN RETUR SUPPLIER' }}</div>
                <div class="doc-number">{{ $retur->no_retur }}</div>
                <div class="doc-badge">
                    {{ $isPending ? 'MENUNGGU PENYELESAIAN SUPPLIER' : strtoupper($metode?->label() ?? 'SELESAI') }}
                </div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-box">
                <h4>Ditujukan Kepada (Supplier)</h4>
                <div class="meta-row"><span>Supplier</span><strong>{{ $retur->supplier?->nama_supplier ?? '-' }}</strong></div>
                <div class="meta-row"><span>Kontak</span><strong>{{ $retur->supplier?->kontak ?: '-' }}</strong></div>
                <div class="meta-row"><span>Alamat</span><strong>{{ $retur->supplier?->alamat ?: '-' }}</strong></div>
            </div>
            <div class="meta-box">
                <h4>Informasi Dokumen &amp; Armada</h4>
                <div class="meta-row"><span>Tanggal Retur</span><strong>{{ $retur->tanggal?->format('d/m/Y') ?? '-' }}</strong></div>
                <div class="meta-row"><span>Ref. Pembelian (PO)</span><strong class="mono">{{ $retur->pembelian?->no_pembelian ?? 'Tanpa PO' }}</strong></div>
                <div class="meta-row"><span>Gudang Asal</span><strong>{{ $retur->gudang?->nama_gudang ?? '-' }}</strong></div>
                <div class="meta-row">
                    <span>Sopir / No. Polisi</span>
                    <strong>{{ trim(($retur->nama_sopir ?: '-') . ' ' . ($retur->no_polisi ? '('.$retur->no_polisi.')' : '')) }}</strong>
                </div>
            </div>
        </div>

        <div class="section-title">1. Daftar Barang Dikembalikan ke Supplier</div>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 34px;">No</th>
                    <th>Nama Produk / SKU</th>
                    <th style="width: 105px;">Sumber</th>
                    <th class="text-end" style="width: 90px;">Qty</th>
                    @if ($showPrices)
                        <th class="text-end" style="width: 105px;">Harga Beli</th>
                        <th class="text-end" style="width: 115px;">Subtotal</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @if ($retur->details->isNotEmpty())
                    @foreach ($retur->details as $i => $det)
                        @php $sumber = $det->sumber_stok ?? \App\Domains\Returns\Enums\SumberStokReturSupplier::StokGudang; @endphp
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>
                                <strong>{{ $det->produk?->nama ?? '-' }}</strong>
                                @if ($det->produk?->kode_katalog)
                                    <div class="mono" style="font-size: 9.5px; color: #64748b;">SKU: {{ $det->produk->kode_katalog }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="pill {{ $sumber === \App\Domains\Returns\Enums\SumberStokReturSupplier::StokGudang ? 'pill-stok' : 'pill-bs' }}">
                                    {{ $sumber->shortLabel() }}
                                </span>
                            </td>
                            <td class="text-end mono">{{ $fmtQty((float) $det->jumlah) }} {{ $det->produk?->satuan?->value ?? '' }}</td>
                            @if ($showPrices)
                                <td class="text-end mono">Rp {{ number_format((float) $det->harga_beli, 0, ',', '.') }}</td>
                                <td class="text-end mono"><strong>Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</strong></td>
                            @endif
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td class="text-center">1</td>
                        <td><strong>{{ $retur->produk?->nama ?? '-' }}</strong></td>
                        <td><span class="pill pill-stok">Stok Gudang</span></td>
                        <td class="text-end mono">{{ $fmtQty((float) $retur->jumlah) }}</td>
                        @if ($showPrices)
                            <td class="text-end mono">Rp 0</td>
                            <td class="text-end mono"><strong>Rp 0</strong></td>
                        @endif
                    </tr>
                @endif
            </tbody>
        </table>

        @if ($retur->tukarDetails->isNotEmpty())
            <div class="section-title">2. Barang Pengganti Diterima dari Supplier</div>
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 34px;">No</th>
                        <th>Nama Produk Pengganti</th>
                        <th class="text-end" style="width: 90px;">Qty</th>
                        @if ($showPrices)
                            <th class="text-end" style="width: 110px;">Harga Satuan</th>
                            <th class="text-end" style="width: 120px;">Subtotal</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retur->tukarDetails as $i => $td)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td><strong>{{ $td->produk?->nama ?? '-' }}</strong></td>
                            <td class="text-end mono">{{ $fmtQty((float) $td->jumlah) }} {{ $td->produk?->satuan?->value ?? '' }}</td>
                            @if ($showPrices)
                                <td class="text-end mono">Rp {{ number_format((float) $td->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-end mono"><strong>Rp {{ number_format((float) $td->subtotal, 0, ',', '.') }}</strong></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="summary-wrap">
            <div class="notes-box">
                <strong>Alasan Retur &amp; Catatan Klaim:</strong>
                <p style="margin-top: 4px; color: #334155;">{{ $retur->alasan ?: '-' }}</p>
                @if (filled($retur->no_referensi_supplier))
                    <p style="margin-top: 5px; color: #475569;">No. Ref Supplier: <strong class="mono">{{ $retur->no_referensi_supplier }}</strong></p>
                @endif
                @if (filled($retur->catatan_penyelesaian))
                    <p style="margin-top: 5px; color: #475569;">Penyelesaian: {{ $retur->catatan_penyelesaian }}</p>
                @endif
            </div>

            @if ($showPrices)
                <div class="totals-box">
                    <div class="total-line">
                        <span>Total Nilai Retur</span>
                        <strong class="mono">Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}</strong>
                    </div>
                    @if ((float) $retur->nilai_potong_hutang > 0)
                        <div class="total-line"><span>Potong Hutang PO</span><strong class="mono">Rp {{ number_format((float) $retur->nilai_potong_hutang, 0, ',', '.') }}</strong></div>
                    @endif
                    @if ((float) $retur->nilai_refund > 0)
                        <div class="total-line"><span>Refund Dana</span><strong class="mono">Rp {{ number_format((float) $retur->nilai_refund, 0, ',', '.') }}</strong></div>
                    @endif
                    @if ((float) $retur->nilai_saldo_kredit > 0)
                        <div class="total-line"><span>Masuk Saldo Deposit</span><strong class="mono">Rp {{ number_format((float) $retur->nilai_saldo_kredit, 0, ',', '.') }}</strong></div>
                    @endif
                    <div class="total-line grand">
                        <span>TOTAL KLAIM DEBET</span>
                        <span class="mono">Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif
        </div>

        <div class="sign-grid">
            <div class="sign-col">
                <div>Diserahkan oleh (Gudang),</div>
                <div class="sign-space"></div>
                <div class="sign-line">Petugas Gudang</div>
            </div>
            <div class="sign-col">
                <div>Diterima (Sopir / Supplier),</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $retur->nama_sopir ?: 'Sopir / Ekspedisi' }}</div>
            </div>
            <div class="sign-col">
                <div>Mengetahui (Admin / Owner),</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $retur->creator?->name ?? $retur->user?->name ?? 'Admin Toko' }}</div>
            </div>
        </div>
    </div>
</body>
</html>

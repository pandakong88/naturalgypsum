@php
    $toko = \App\Domains\Administration\Models\ProfilPerusahaan::getSettings();
    $fmtQty = static function (float $val): string {
        return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
    };
    $isVoid = $retur->isDibatalkan();
    $metode = $retur->metode_penyelesaian ?? \App\Domains\Returns\Enums\MetodePenyelesaianRetur::Refund;
    $nilaiRetur = (float) ($retur->total_nilai_retur ?: $retur->subtotal);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Retur Pelanggan - {{ $retur->no_retur }}</title>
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
        .btn-primary:hover { background-color: #27272A; }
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
        .watermark-void {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-24deg);
            font-size: 60px;
            font-weight: 900;
            color: rgba(220, 38, 38, 0.13);
            border: 6px solid rgba(220, 38, 38, 0.18);
            padding: 8px 28px;
            letter-spacing: 6px;
            pointer-events: none;
            text-transform: uppercase;
            z-index: 1;
        }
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
        .company-info h1 { font-size: 16px; font-weight: 800; color: #18181B; text-transform: uppercase; letter-spacing: 0.3px; }
        .company-info .subtitle { font-size: 10.5px; color: #B87D4B; font-weight: 700; margin-bottom: 2px; }
        .company-info p { font-size: 10px; color: #475569; line-height: 1.35; }
        .doc-title-block { text-align: right; min-width: 210px; }
        .doc-title { font-size: 15px; font-weight: 800; color: #18181B; letter-spacing: 0.5px; text-transform: uppercase; }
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
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .meta-box h4 {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 5px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            margin-bottom: 2px;
        }
        .meta-row span:first-child { color: #64748b; }
        .meta-row strong { color: #0f172a; text-align: right; }
        .section-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #18181B;
            margin: 12px 0 6px 0;
            letter-spacing: 0.3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th {
            background: #18181B;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #18181B;
        }
        td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 11px;
        }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .pill {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: 700;
        }
        .pill-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .pill-bs { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .summary-wrap {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 8px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .notes-box {
            flex: 1;
            min-width: 240px;
            border: 1px dashed #cbd5e1;
            border-radius: 5px;
            padding: 10px 12px;
            font-size: 10.5px;
            background: #fff;
        }
        .totals-box {
            width: 300px;
            max-width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .total-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 11px;
        }
        .total-line.grand {
            border-top: 1.5px solid #18181B;
            padding-top: 6px;
            margin-top: 6px;
            font-size: 12.5px;
            font-weight: 800;
            color: #18181B;
        }
        .sign-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 24px;
            text-align: center;
        }
        .sign-col { font-size: 10.5px; }
        .sign-space { height: 54px; }
        .sign-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 700;
            color: #0f172a;
        }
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
            <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="btn btn-outline">&larr; Kembali ke Detail</a>
            <a href="{{ route('retur-pelanggan.print.thermal', $retur->id) }}" class="btn btn-outline">Struk Thermal</a>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak Bukti Retur (A4)</button>
    </div>

    <div class="page-container">
        @if ($isVoid)
            <div class="watermark-void">DIBATALKAN</div>
        @endif

        <!-- Kop Surat Natural Gypsum & PVC -->
        <div class="doc-header">
            <div class="company-brand">
                @if ($toko->logo_url)
                    <img src="{{ $toko->logo_url }}" alt="Logo" class="company-logo">
                @endif
                <div class="company-info">
                    <h1>{{ $toko->nama_toko ?: 'NATURAL GYPSUM & PVC' }}</h1>
                    <div class="subtitle">Distributor Plafon PVC, Gypsum, Besi Hollow &amp; Aksesori Interior</div>
                    @if (filled($toko->alamat))
                        <p>{{ $toko->alamat }}</p>
                    @endif
                    @if (filled($toko->telepon))
                        <p>Telp / WhatsApp: {{ $toko->telepon }}</p>
                    @endif
                </div>
            </div>
            <div class="doc-title-block">
                <div class="doc-title">BUKTI RETUR / NOTA KREDIT</div>
                <div class="doc-number">{{ $retur->no_retur }}</div>
                <div class="doc-badge">{{ strtoupper($metode->label()) }}</div>
            </div>
        </div>

        <!-- Metadata Grid -->
        <div class="meta-grid">
            <div class="meta-box">
                <h4>Data Pelanggan</h4>
                <div class="meta-row"><span>Pelanggan</span><strong>{{ $retur->pelanggan?->nama ?? '-' }}</strong></div>
                <div class="meta-row"><span>Kontak</span><strong>{{ $retur->pelanggan?->kontak ?: '-' }}</strong></div>
                <div class="meta-row"><span>Alamat</span><strong>{{ $retur->pelanggan?->alamat ?: '-' }}</strong></div>
            </div>
            <div class="meta-box">
                <h4>Informasi Dokumen</h4>
                <div class="meta-row"><span>Tanggal Retur</span><strong>{{ $retur->tanggal?->format('d/m/Y') ?? '-' }}</strong></div>
                <div class="meta-row"><span>Faktur Asal</span><strong class="mono">{{ $retur->penjualan?->no_penjualan ?? 'Tanpa Faktur' }}</strong></div>
                <div class="meta-row"><span>Gudang Penerima</span><strong>{{ $retur->gudang?->nama_gudang ?? '-' }}</strong></div>
                <div class="meta-row"><span>Petugas</span><strong>{{ $retur->creator?->name ?? $retur->user?->name ?? '-' }}</strong></div>
            </div>
        </div>

        <!-- Returned Items -->
        <div class="section-title">1. Rincian Barang yang Diretur</div>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 34px;">No</th>
                    <th>Nama Produk / SKU</th>
                    <th style="width: 110px;">Kondisi Fisik</th>
                    <th class="text-end" style="width: 80px;">Qty</th>
                    <th class="text-end" style="width: 95px;">Harga Asal</th>
                    <th class="text-end" style="width: 56px;">Pot.</th>
                    <th class="text-end" style="width: 95px;">Harga Retur</th>
                    <th class="text-end" style="width: 110px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @if ($retur->details->isNotEmpty())
                    @foreach ($retur->details as $i => $det)
                        @php $kondisi = $det->kondisi ?? \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual; @endphp
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>
                                <strong>{{ $det->produk?->nama ?? '-' }}</strong>
                                @if ($det->produk?->kode_katalog)
                                    <div class="mono" style="font-size: 9.5px; color: #64748b;">SKU: {{ $det->produk->kode_katalog }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="pill {{ $kondisi === \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual ? 'pill-ok' : 'pill-bs' }}">
                                    {{ $kondisi->shortLabel() }}
                                </span>
                            </td>
                            <td class="text-end mono">{{ $fmtQty((float) $det->jumlah) }} {{ $det->produk?->satuan?->value ?? '' }}</td>
                            <td class="text-end mono">Rp {{ number_format((float) $det->harga_asal, 0, ',', '.') }}</td>
                            <td class="text-end mono">{{ rtrim(rtrim(number_format((float) $det->potongan_persen, 1, ',', '.'), '0'), ',') ?: '0' }}%</td>
                            <td class="text-end mono">Rp {{ number_format((float) $det->harga_retur, 0, ',', '.') }}</td>
                            <td class="text-end mono"><strong>Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td class="text-center">1</td>
                        <td><strong>{{ $retur->produk?->nama ?? '-' }}</strong></td>
                        <td><span class="pill pill-ok">Layak Jual</span></td>
                        <td class="text-end mono">{{ $fmtQty((float) $retur->jumlah) }}</td>
                        <td class="text-end mono">Rp {{ number_format((float) $retur->harga_retur, 0, ',', '.') }}</td>
                        <td class="text-end mono">0%</td>
                        <td class="text-end mono">Rp {{ number_format((float) $retur->harga_retur, 0, ',', '.') }}</td>
                        <td class="text-end mono"><strong>Rp {{ number_format((float) $retur->subtotal, 0, ',', '.') }}</strong></td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Replacement Items (if Tukar Barang) -->
        @if ($retur->tukarDetails->isNotEmpty())
            <div class="section-title">2. Barang Pengganti (Tukar Barang)</div>
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 34px;">No</th>
                        <th>Nama Produk Pengganti</th>
                        <th class="text-end" style="width: 90px;">Qty</th>
                        <th class="text-end" style="width: 110px;">Harga Satuan</th>
                        <th class="text-end" style="width: 120px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retur->tukarDetails as $i => $td)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>
                                <strong>{{ $td->produk?->nama ?? '-' }}</strong>
                                @if ($td->produk?->kode_katalog)
                                    <span class="mono" style="font-size: 9.5px; color: #64748b;"> ({{ $td->produk->kode_katalog }})</span>
                                @endif
                            </td>
                            <td class="text-end mono">{{ $fmtQty((float) $td->jumlah) }} {{ $td->produk?->satuan?->value ?? '' }}</td>
                            <td class="text-end mono">Rp {{ number_format((float) $td->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-end mono"><strong>Rp {{ number_format((float) $td->subtotal, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <!-- Notes & Financial Summary -->
        <div class="summary-wrap">
            <div class="notes-box">
                <strong>Alasan Retur &amp; Catatan:</strong>
                <p style="margin-top: 4px; color: #334155;">{{ $retur->alasan ?: '-' }}</p>
                @if (filled($retur->bank_refund) || filled($retur->referensi_refund))
                    <p style="margin-top: 6px; color: #475569;">
                        Transfer Refund: <strong>{{ $retur->bank_refund ?: '-' }}</strong>
                        @if (filled($retur->referensi_refund))
                            (Ref: {{ $retur->referensi_refund }})
                        @endif
                    </p>
                @endif
                @if ($isVoid && filled($retur->alasan_batal))
                    <p style="margin-top: 6px; color: #b91c1c;">
                        <strong>Dibatalkan:</strong> {{ $retur->alasan_batal }} ({{ $retur->dibatalkanBy?->name ?? '-' }})
                    </p>
                @endif
            </div>

            <div class="totals-box">
                <div class="total-line">
                    <span>Total Nilai Retur</span>
                    <strong class="mono">Rp {{ number_format($nilaiRetur, 0, ',', '.') }}</strong>
                </div>
                @if ((float) $retur->total_potongan > 0)
                    <div class="total-line">
                        <span>Total Potongan Retur</span>
                        <span class="mono">Rp {{ number_format((float) $retur->total_potongan, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ((float) $retur->nilai_potong_piutang > 0)
                    <div class="total-line">
                        <span>Potong Piutang Faktur</span>
                        <strong class="mono">Rp {{ number_format((float) $retur->nilai_potong_piutang, 0, ',', '.') }}</strong>
                    </div>
                @endif
                @if ((float) $retur->nilai_refund > 0)
                    <div class="total-line">
                        <span>Refund ({{ ucfirst($retur->metode_refund ?? 'tunai') }})</span>
                        <strong class="mono">Rp {{ number_format((float) $retur->nilai_refund, 0, ',', '.') }}</strong>
                    </div>
                @endif
                @if ((float) $retur->nilai_saldo_kredit > 0)
                    <div class="total-line">
                        <span>Masuk Saldo Kredit</span>
                        <strong class="mono">Rp {{ number_format((float) $retur->nilai_saldo_kredit, 0, ',', '.') }}</strong>
                    </div>
                @endif
                @if ($metode === \App\Domains\Returns\Enums\MetodePenyelesaianRetur::TukarBarang)
                    <div class="total-line">
                        <span>Total Barang Pengganti</span>
                        <strong class="mono">Rp {{ number_format((float) $retur->total_nilai_tukar, 0, ',', '.') }}</strong>
                    </div>
                    <div class="total-line grand">
                        <span>{{ (float) $retur->selisih_tukar > 0 ? 'Pelanggan Bayar Tambahan' : ((float) $retur->selisih_tukar < 0 ? 'Toko Kembalikan Selisih' : 'Selisih Tukar') }}</span>
                        <span class="mono">
                            {{ (float) $retur->selisih_tukar == 0 ? 'IMPAS (Rp 0)' : 'Rp ' . number_format(abs((float) $retur->selisih_tukar), 0, ',', '.') }}
                        </span>
                    </div>
                @else
                    <div class="total-line grand">
                        <span>TOTAL KREDIT / RETUR</span>
                        <span class="mono">Rp {{ number_format($nilaiRetur, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- 3-Column Signature Block -->
        <div class="sign-grid">
            <div class="sign-col">
                <div>Diserahkan oleh (Pelanggan),</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $retur->pelanggan?->nama ?? 'Pelanggan' }}</div>
            </div>
            <div class="sign-col">
                <div>Diperiksa Gudang,</div>
                <div class="sign-space"></div>
                <div class="sign-line">Petugas Gudang</div>
            </div>
            <div class="sign-col">
                <div>Diproses Kasir / Admin,</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $retur->creator?->name ?? $retur->user?->name ?? 'Admin Toko' }}</div>
            </div>
        </div>
    </div>
</body>
</html>

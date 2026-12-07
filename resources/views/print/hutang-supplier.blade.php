<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        {{ $mode === 'supplier' && $supplier ? 'Rekap Hutang Supplier - ' . $supplier->nama_supplier : 'Rekap Hutang Seluruh Supplier' }}
    </title>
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
            line-height: 1.4;
        }
        .action-bar {
            max-width: 860px;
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
        }
        .btn-primary { background-color: #0f172a; color: #ffffff; }
        .btn-outline { background-color: #ffffff; color: #334155; border-color: #cbd5e1; }
        .page-container {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
            border-radius: 6px;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 14px;
            gap: 14px;
            flex-wrap: wrap;
        }
        .company-brand { display: flex; align-items: flex-start; gap: 12px; flex: 1; min-width: 220px; }
        .company-logo { height: 46px; width: auto; object-fit: contain; }
        .company-info h1 { font-size: 16px; font-weight: 800; text-transform: uppercase; margin-bottom: 2px; }
        .company-info .contact { font-size: 10px; color: #64748b; }
        .title-block { text-align: right; }
        .title-block h2 { font-size: 14px; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: 0.4px; }
        .title-block .meta { font-size: 10px; color: #475569; margin-top: 2px; }

        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
        .info-card { border: 1px solid #e2e8f0; border-radius: 5px; background: #f8fafc; padding: 10px 12px; }
        .info-card h3 { font-size: 10px; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px; margin-bottom: 4px; }
        .info-card .val { font-weight: 700; font-size: 12.5px; color: #0f172a; }
        .info-card .sub { font-size: 10.5px; color: #475569; margin-top: 2px; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-danger { color: #dc2626; }
        .text-success { color: #059669; }
        .badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 9.5px;
            font-weight: 700;
            border: 1px solid transparent;
        }
        .badge-danger { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }
        .badge-warning { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .badge-neutral { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        table.data-table th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 7px 8px;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
        }
        table.data-table td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.data-table tfoot td { background: #f8fafc; font-weight: 700; border-top: 2px solid #0f172a; padding: 8px; }

        .terbilang-box {
            background: #fef2f2;
            border: 1px dashed #fca5a5;
            border-radius: 5px;
            padding: 8px 12px;
            margin-bottom: 18px;
            font-size: 11px;
        }
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 24px;
            text-align: center;
            font-size: 11px;
        }
        .sig-space { height: 56px; }
        .sig-line { border-top: 1px solid #64748b; width: 70%; margin: 0 auto 4px auto; }

        @media print {
            body { background: #ffffff; padding: 0; }
            .action-bar { display: none !important; }
            .page-container { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
        }
        @media screen and (max-width: 640px) {
            body { padding: 8px; }
            .page-container { padding: 14px; }
            .info-grid { grid-template-columns: 1fr; }
            .title-block { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="action-bar">
        <a href="{{ route('hutang-supplier.index') }}" class="btn btn-outline">&larr; Kembali ke Hutang Supplier</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>

    <div class="page-container">
        <!-- Header -->
        <div class="doc-header">
            <div class="company-brand">
                @if ($profil)
                    <img src="{{ $profil->getLogoUrl() }}" alt="Logo" class="company-logo">
                @endif
                <div class="company-info">
                    <h1>{{ $profil->nama_toko ?? 'NATURAL GYPSUM & PVC' }}</h1>
                    <div class="contact">
                        @if ($profil?->slogan)
                            <strong>{{ $profil->slogan }}</strong><br>
                        @endif
                        {{ $profil->alamat ?? '' }}
                        @if ($profil?->telepon)
                            <br>Telp: {{ $profil->telepon }}
                        @endif
                    </div>
                </div>
            </div>
            <div class="title-block">
                <h2>{{ $mode === 'supplier' ? 'Rekap Hutang Supplier' : 'Rekap Hutang Seluruh Supplier' }}</h2>
                <div class="meta">
                    Tanggal Cetak: <strong>{{ $printedAt->format('d/m/Y H:i') }}</strong><br>
                    Dicetak Oleh: <strong>{{ auth()->user()->name ?? 'Sistem' }}</strong>
                </div>
            </div>
        </div>

        @if ($mode === 'supplier' && $supplier)
            <!-- Supplier Info + Summary Grid -->
            <div class="info-grid">
                <div class="info-card">
                    <h3>Informasi Supplier &amp; Rekening</h3>
                    <div class="val">{{ $supplier->nama_supplier }}</div>
                    <div class="sub">
                        @if ($supplier->kontak)
                            Telp: {{ $supplier->kontak }}<br>
                        @endif
                        @if ($supplier->no_rekening)
                            Rek: <strong>{{ $supplier->nama_bank ?: 'Bank' }}</strong> <span class="mono">{{ $supplier->no_rekening }}</span>
                            @if ($supplier->atas_nama_rekening)
                                (a.n. {{ $supplier->atas_nama_rekening }})
                            @endif
                        @else
                            Rekening bank belum tercatat.
                        @endif
                    </div>
                </div>
                <div class="info-card">
                    <h3>Ringkasan Kewajiban</h3>
                    <div class="val text-danger mono">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</div>
                    <div class="sub">
                        {{ $invoices->count() }} Faktur Belum Lunas &bull;
                        Total Faktur: <span class="mono">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</span><br>
                        Sudah Dibayar: <span class="mono text-success">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Unpaid Invoices Table for 1 Supplier -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px;" class="text-center">#</th>
                        <th>No. Pembelian / Faktur</th>
                        <th>Tgl Transaksi</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-right">Total Faktur</th>
                        <th class="text-right">Dibayar</th>
                        <th class="text-right">Sisa Hutang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $idx => $inv)
                        @php
                            $diff = $inv->tanggal_jatuh_tempo
                                ? (int) now()->startOfDay()->diffInDays($inv->tanggal_jatuh_tempo->copy()->startOfDay(), false)
                                : null;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                <strong class="mono">{{ $inv->no_pembelian }}</strong>
                                @if ($inv->isPartial())
                                    <span class="badge badge-warning">Parsial ({{ $inv->persentaseDiterima() }}%)</span>
                                @endif
                                @if ($inv->no_faktur_supplier)
                                    <div style="font-size: 9.5px; color: #64748b;">Faktur: {{ $inv->no_faktur_supplier }}</div>
                                @endif
                            </td>
                            <td>{{ $inv->tanggal->format('d/m/Y') }}</td>
                            <td>
                                @if ($inv->tanggal_jatuh_tempo)
                                    {{ $inv->tanggal_jatuh_tempo->format('d/m/Y') }}
                                    @if ($diff !== null && $diff < 0)
                                        <span class="badge badge-danger">Telat {{ abs($diff) }} hr</span>
                                    @elseif ($diff === 0)
                                        <span class="badge badge-warning">Hari Ini</span>
                                    @elseif ($diff !== null && $diff <= 7)
                                        <span class="badge badge-warning">H-{{ $diff }}</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right mono">Rp {{ number_format($inv->tagihanAktif(), 0, ',', '.') }}</td>
                            <td class="text-right mono text-success">Rp {{ number_format((float) $inv->nominal_bayar, 0, ',', '.') }}</td>
                            <td class="text-right mono text-danger"><strong>Rp {{ number_format((float) $inv->sisa_hutang, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px; color: #64748b;">Tidak ada hutang aktif untuk supplier ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right">TOTAL KEWAJIBAN</td>
                        <td class="text-right mono">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</td>
                        <td class="text-right mono text-success">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</td>
                        <td class="text-right mono text-danger">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        @else
            <!-- All Suppliers Summary -->
            <div class="info-grid">
                <div class="info-card">
                    <h3>Cakupan Rekap</h3>
                    <div class="val">{{ $grouped->count() }} Supplier Berhutang</div>
                    <div class="sub">Total {{ $invoices->count() }} Faktur / PO Belum Lunas</div>
                </div>
                <div class="info-card">
                    <h3>Total Sisa Hutang Supplier</h3>
                    <div class="val text-danger mono">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</div>
                    <div class="sub">
                        Total Tagihan: <span class="mono">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</span> &bull;
                        Dibayar: <span class="mono text-success">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px;" class="text-center">#</th>
                        <th>Supplier &amp; Rekening Bank</th>
                        <th class="text-center">Faktur</th>
                        <th>TOP Terdekat</th>
                        <th class="text-right">Total Tagihan</th>
                        <th class="text-right">Dibayar</th>
                        <th class="text-right">Sisa Hutang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grouped as $idx => $g)
                        @php $sup = $g['supplier']; @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $sup?->nama_supplier ?? '-' }}</strong>
                                @if ($sup?->no_rekening)
                                    <div style="font-size: 9.5px; color: #475569;">
                                        {{ $sup->nama_bank ?: 'Bank' }}: <span class="mono">{{ $sup->no_rekening }}</span>
                                        @if ($sup->atas_nama_rekening) ({{ $sup->atas_nama_rekening }}) @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">{{ $g['count'] }}</td>
                            <td>
                                @if ($g['nearest_due'])
                                    {{ $g['nearest_due']->format('d/m/Y') }}
                                    @if ($g['nearest_diff'] !== null && $g['nearest_diff'] < 0)
                                        <span class="badge badge-danger">Telat {{ abs($g['nearest_diff']) }} hr</span>
                                    @elseif ($g['nearest_diff'] === 0)
                                        <span class="badge badge-warning">Hari Ini</span>
                                    @elseif ($g['nearest_diff'] !== null && $g['nearest_diff'] <= 7)
                                        <span class="badge badge-warning">H-{{ $g['nearest_diff'] }}</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right mono">Rp {{ number_format($g['total_tagihan'], 0, ',', '.') }}</td>
                            <td class="text-right mono text-success">Rp {{ number_format($g['total_dibayar'], 0, ',', '.') }}</td>
                            <td class="text-right mono text-danger"><strong>Rp {{ number_format($g['total_sisa'], 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px; color: #64748b;">Tidak ada hutang supplier aktif saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right">GRAND TOTAL HUTANG SUPPLIER</td>
                        <td class="text-right mono">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</td>
                        <td class="text-right mono text-success">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</td>
                        <td class="text-right mono text-danger">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <div class="terbilang-box">
            <strong>Terbilang Sisa Hutang:</strong> <em># {{ $terbilang }} #</em>
        </div>

        <div class="sig-grid">
            <div>
                <div>Disiapkan Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div><strong>{{ auth()->user()->name ?? 'Admin Keuangan' }}</strong></div>
            </div>
            <div>
                <div>Disetujui Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div><strong>Pimpinan / Owner</strong></div>
            </div>
        </div>
    </div>
</body>
</html>

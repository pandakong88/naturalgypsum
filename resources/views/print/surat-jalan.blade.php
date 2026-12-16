<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Jalan - SJ-{{ $penjualan->no_penjualan }}</title>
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
            padding: 20px;
            line-height: 1.45;
        }
        .page-container {
            position: relative;
            overflow: hidden;
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px 36px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
            border-radius: 6px;
            transition: max-width 0.2s ease;
        }
        .copy-watermark {
            position: absolute;
            top: 48%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 76px;
            font-weight: 900;
            letter-spacing: 6px;
            color: rgba(220, 38, 38, 0.13);
            border: 6px solid rgba(220, 38, 38, 0.16);
            padding: 8px 28px;
            border-radius: 12px;
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
            z-index: 5;
        }
        .copy-meta-banner {
            position: relative;
            z-index: 10;
            background: #fef2f2;
            border: 1.5px dashed #dc2626;
            color: #991b1b;
            border-radius: 6px;
            padding: 7px 12px;
            margin-bottom: 14px;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .print-done-banner {
            display: none;
            max-width: 820px;
            margin: 0 auto 14px auto;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 6px;
            padding: 10px 14px;
            font-size: 12.5px;
            font-weight: 600;
        }
        body.print-consumed-done .print-done-banner {
            display: block;
        }
        @media print {
            body.print-consumed-done .page-container {
                display: none !important;
            }
        }

        /* Screen Action Bar */
        .action-bar {
            max-width: 820px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .btn-success {
            background-color: #047857;
            color: #ffffff;
        }
        .btn-success:hover {
            background-color: #065f46;
        }
        .btn-primary {
            background-color: #1e40af;
            color: #ffffff;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
        }
        .btn-secondary {
            background-color: #475569;
            color: #ffffff;
        }
        .btn-secondary:hover {
            background-color: #334155;
        }
        .btn-outline {
            background-color: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-outline:hover {
            background-color: #f8fafc;
            border-color: #94a3b8;
        }
        .paper-switcher {
            font-size: 11px;
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            overflow: hidden;
            background: #fff;
        }
        .paper-btn {
            padding: 6px 10px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-weight: 600;
            color: #475569;
        }
        .paper-btn.active {
            background: #047857;
            color: #fff;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 16px;
            gap: 20px;
        }
        .company-brand {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            flex: 1;
        }
        .company-logo {
            height: 54px;
            max-height: 58px;
            max-width: 130px;
            width: auto;
            object-fit: contain;
            border-radius: 3px;
            flex-shrink: 0;
        }
        .company-info h1 {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .company-info .subtitle {
            font-size: 11px;
            color: #475569;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .company-info .contact {
            font-size: 10.5px;
            color: #64748b;
            line-height: 1.45;
        }

        /* Title & Meta Block */
        .title-block {
            text-align: right;
            flex-shrink: 0;
        }
        .title-block h2 {
            font-size: 18px;
            font-weight: 800;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 6px;
        }
        .meta-table {
            margin-left: auto;
            border-collapse: collapse;
            font-size: 11px;
        }
        .meta-table td {
            padding: 1.5px 0 1.5px 8px;
        }
        .meta-table .label {
            color: #64748b;
            font-weight: 500;
        }
        .meta-table .value {
            font-weight: 700;
            color: #0f172a;
        }

        /* Logistics Grid */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }
        .info-card {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            background-color: #f8fafc;
            overflow: hidden;
        }
        .info-card-header {
            background-color: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
            padding: 5px 12px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .info-card-body {
            padding: 8px 12px;
            font-size: 11px;
        }
        .info-row {
            display: flex;
            margin-bottom: 3.5px;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-label {
            width: 110px;
            color: #64748b;
            flex-shrink: 0;
        }
        .info-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }

        /* Items / Cargo Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 11px;
        }
        .items-table thead th {
            background-color: #047857;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            padding: 7px 8px;
            border: 1px solid #047857;
        }
        .items-table tbody td {
            padding: 6.5px 8px;
            border-bottom: 1px solid #e2e8f0;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .font-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; }

        .item-spec-tag {
            display: inline-block;
            font-size: 9px;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 0 4px;
            border-radius: 3px;
            margin-right: 4px;
        }
        .pkg-badge {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 700;
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 1.5px 7px;
            border-radius: 4px;
            margin-top: 2px;
        }

        /* Physical Checklist Box */
        .check-box {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 1.5px solid #64748b;
            border-radius: 3px;
            background-color: #ffffff;
        }

        /* Notes & Instructions */
        .notes-section {
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            padding: 10px 14px;
            border-radius: 5px;
            margin-bottom: 22px;
            font-size: 10.5px;
            page-break-inside: avoid;
        }
        .notes-section strong {
            color: #0f172a;
        }

        /* 3 Signatures */
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            text-align: center;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .sig-box {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 95px;
        }
        .sig-title {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
        }
        .sig-line {
            border-top: 1px dashed #64748b;
            width: 80%;
            margin: 0 auto;
            padding-top: 4px;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
        }

        /* Mobile Screen Responsiveness (Does not affect Print / PDF) */
        @media screen and (max-width: 640px) {
            body {
                padding: 10px;
            }
            .page-container {
                padding: 16px 14px;
                border-radius: 8px;
            }
            .action-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .btn-group {
                width: 100%;
                flex-wrap: wrap;
            }
            .btn-group .btn {
                flex: 1 1 auto;
                justify-content: center;
                text-align: center;
                padding: 8px 10px;
                font-size: 12px;
            }
            .paper-switcher {
                display: none;
            }
            .header {
                flex-direction: column;
                gap: 12px;
            }
            .title-block {
                text-align: left;
                width: 100%;
                border-top: 1px dashed #cbd5e1;
                padding-top: 10px;
            }
            .meta-table {
                margin-left: 0;
                width: 100%;
            }
            .meta-table td {
                padding: 2px 4px 2px 0;
            }
            .info-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            .items-table,
            .items-table tbody,
            .items-table tfoot,
            .items-table tr,
            .items-table td {
                display: block;
                width: 100% !important;
            }
            .items-table thead {
                display: none;
            }
            .items-table tbody tr {
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                margin-bottom: 10px;
                padding: 8px 10px;
                background: #ffffff !important;
            }
            .items-table tbody td {
                border: none;
                border-bottom: 1px dashed #f1f5f9;
                padding: 4px 0;
                text-align: right;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 8px;
            }
            .items-table tbody td:first-child {
                display: none;
            }
            .items-table tbody td.item-desc-cell,
            .items-table tbody td.group-header-cell {
                display: block;
                text-align: left;
                border-bottom: 1px solid #e2e8f0;
                padding-bottom: 6px;
                margin-bottom: 4px;
            }
            .items-table tbody td:last-child {
                border-bottom: none;
                padding-top: 6px;
            }
            .items-table tbody td[data-label]::before {
                content: attr(data-label);
                font-weight: 600;
                color: #64748b;
                font-size: 10.5px;
                text-align: left;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            .items-table tfoot tr {
                border-radius: 6px;
                padding: 8px 12px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-wrap: wrap;
            }
            .items-table tfoot td {
                width: auto !important;
                padding: 2px 4px !important;
            }
            .signatures {
                grid-template-columns: 1fr;
                gap: 14px;
                margin-top: 16px;
            }
            .sig-box {
                min-height: 65px;
                border: 1px dashed #e2e8f0;
                border-radius: 5px;
                padding: 8px;
            }
        }

        /* Print Settings */
        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
                margin: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .page-container {
                box-shadow: none;
                padding: 0;
                max-width: 100% !important;
                border-radius: 0;
            }
            .action-bar {
                display: none !important;
            }
            @page {
                size: auto;
                margin: 10mm 12mm;
            }
            .items-table thead th {
                background-color: #047857 !important;
                color: #ffffff !important;
            }
            .check-box {
                border-color: #000000 !important;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Action Bar -->
    <div class="action-bar">
        <div class="btn-group">
            <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn btn-outline">
                &larr; Kembali
            </a>
            <a href="{{ route('penjualan.print.faktur', $penjualan) }}" class="btn btn-primary">
                📄 Buka Faktur Harga
            </a>
            <a href="{{ route('penjualan.print.thermal', $penjualan) }}" class="btn btn-secondary">
                🧾 Struk Kasir
            </a>
        </div>
        <div class="btn-group">
            <div class="paper-switcher" title="Ubah pratinjau lebar kertas">
                <button type="button" class="paper-btn active" onclick="setPaper('a4')">A4</button>
                <button type="button" class="paper-btn" onclick="setPaper('a5')">A5</button>
            </div>
            <button onclick="window.print()" class="btn btn-success">
                🖨️ Cetak Surat Jalan (Gudang & Sopir)
            </button>
        </div>
    </div>

    <div class="print-done-banner">
        Surat Jalan ini telah selesai dicetak (kuota cetak terpakai). Tutup tab ini atau ajukan izin cetak ulang ke Owner jika perlu mencetak lagi.
    </div>

    <!-- Printable Surat Jalan Page -->
    <div class="page-container" id="suratJalanContainer">

        @if (!empty($copyMeta['is_copy']))
            <div class="copy-watermark">COPY #{{ $copyMeta['print_number'] ?? 2 }}</div>
            <div class="copy-meta-banner">
                <strong>SALINAN SURAT JALAN / CETAK ULANG KE-{{ $copyMeta['print_number'] ?? 2 }} (COPY)</strong>
                <span>
                    Disetujui: <strong>{{ $copyMeta['approved_by'] ?? 'Owner' }}</strong>
                    @if (!empty($copyMeta['printed_at']))
                        &bull; {{ $copyMeta['printed_at'] }} WIB
                    @endif
                    @if (!empty($copyMeta['reason']))
                        &bull; Alasan: {{ $copyMeta['reason'] }}
                    @endif
                </span>
            </div>
        @endif

        @php
            $toko = \App\Domains\Administration\Models\ProfilPerusahaan::getSettings();
        @endphp

        <!-- Header -->
        <div class="header">
            <div class="company-brand">
                <img src="{{ $toko->getLogoUrl() }}" alt="{{ $toko->nama_toko }}" class="company-logo">
                <div class="company-info">
                    @if (strtoupper(trim($toko->nama_toko)) === 'NATURAL GYPSUM & PVC')
                        <div style="display: inline-block; line-height: 1; margin-bottom: 5px;">
                            <span style="display: none;">{!! $toko->nama_toko !!}</span>
                            <div style="font-size: 23px; font-weight: 900; color: #18181B; letter-spacing: 3.5px;">NATURAL</div>
                            <div style="height: 2px; background-color: #18181B; margin: 3px 0 4px 0;"></div>
                            <div style="font-size: 10.5px; font-weight: 800; color: #B87D4B; letter-spacing: 4.8px;">GYPSUM &amp; PVC</div>
                        </div>
                    @else
                        <h1>{!! $toko->nama_toko !!}</h1>
                    @endif
                    @if ($toko->slogan)
                        <div class="subtitle">{{ $toko->slogan }}</div>
                    @endif
                    <div class="contact">
                        {{ $toko->alamat ?: 'Alamat Toko / Pergudangan' }}
                        @if ($toko->telepon) &bull; Telp / WA Gudang: <strong>{{ $toko->telepon }}</strong> @endif
                    </div>
                </div>
            </div>

            <div class="title-block">
                <h2>SURAT JALAN & MUAT</h2>
                <table class="meta-table">
                    <tr>
                        <td class="label">No. Surat Jalan:</td>
                        <td class="value font-mono">SJ-{{ $penjualan->no_penjualan }}</td>
                    </tr>
                    <tr>
                        <td class="label">Ref. Faktur:</td>
                        <td class="value font-mono">{{ $penjualan->no_penjualan }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal Muat:</td>
                        <td class="value">
                            {{ $penjualan->tanggal->format('d/m/Y') }}
                            @if ($penjualan->created_at)
                                <span style="font-size: 10px; color: #64748b; font-weight: normal; margin-left: 2px;">
                                    {{ $penjualan->created_at->format('H:i') }} WIB
                                </span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Info Grid (Logistics, Driver, Customer Destination) -->
        <div class="info-grid">
            <div class="info-card">
                <div class="info-card-header">
                    <span>Tujuan Pengiriman & Penerima</span>
                    <span style="font-weight: normal; text-transform: none; color: #64748b;">Lokasi Bongkar</span>
                </div>
                <div class="info-card-body">
                    <div class="info-row">
                        <span class="info-label">Nama Penerima:</span>
                        <span class="info-val" style="font-size: 12px; color: #047857;">{{ $penjualan->pelanggan->nama ?? 'Pelanggan Umum' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Kontak / Telp HP:</span>
                        <span class="info-val font-mono" style="font-size: 12px; color: #047857;">{{ $penjualan->pelanggan->kontak ?? '-' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Alamat / Lokasi Kirim:</span>
                        <span class="info-val" style="color: #0369a1;">
                            {{ $penjualan->alamat_pengiriman ?: 'Ambil Sendiri di Toko / Gudang' }}
                        </span>
                    </div>
                </div>
            </div>

            @php
                $groupedByGudang = $penjualan->details->groupBy('gudang_id');
                $isMultiGudang = $groupedByGudang->count() > 1;
            @endphp
            <div class="info-card">
                <div class="info-card-header">
                    <span>Armada, Sopir & Gudang Pengeluaran</span>
                    <span style="font-weight: normal; text-transform: none; color: #64748b;">
                        @if ($isMultiGudang)
                            Multi-Lokasi ({{ $groupedByGudang->count() }} Gudang)
                        @else
                            {{ $penjualan->gudang->nama_gudang ?? 'Gudang Utama' }}
                        @endif
                    </span>
                </div>
                <div class="info-card-body">
                    <div class="info-row">
                        <span class="info-label">Gudang Muat:</span>
                        <span class="info-val">
                            @if ($isMultiGudang)
                                <strong style="color: #b45309;">Multi-Gudang ({{ $groupedByGudang->map(fn($g) => $g->first()->gudang->nama_gudang ?? '-')->unique()->join(', ') }})</strong>
                            @else
                                {{ $penjualan->gudang->nama_gudang ?? '-' }}
                            @endif
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Nama Sopir:</span>
                        <span class="info-val">{{ $penjualan->nama_sopir ?: 'Armada Toko / Ekspedisi' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">No. Polisi / Plat:</span>
                        <span class="info-val font-mono">{{ $penjualan->plat_nomor ?: '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cargo / Items Table (NO PRICES) -->
        @php
            $activeBeliLewats = $penjualan->details
                ->map(fn ($d) => $d->pemenuhanBeliLewat)
                ->filter(fn ($bl) => $bl && ! $bl->isDibatalkan());
        @endphp
        @if ($activeBeliLewats->isNotEmpty())
            <div style="border: 1.5px solid #d97706; background-color: #fffbeb; color: #92400e; border-radius: 5px; padding: 8px 12px; margin-bottom: 12px; font-size: 10.5px;">
                <div style="font-weight: 800; margin-bottom: 2px;">
                    ⚠️ PERHATIAN SOPIR &amp; GUDANG — ADA BARANG BELI LEWAT (AMBIL LANGSUNG DI SUPPLIER):
                </div>
                <div>
                    Sebagian barang pada pengiriman ini tidak cukup di gudang. Petugas gudang hanya memuat jumlah <strong>Muat Gudang</strong>, sedangkan kekurangannya wajib diambil sopir langsung ke supplier sesuai rincian pada tabel di bawah.
                </div>
            </div>
        @endif

        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 32px;">#</th>
                    <th class="text-start">Nama Material / Barang Bangunan & Spesifikasi</th>
                    <th class="text-center" style="width: 85px;">Gudang Asal</th>
                    <th class="text-center" style="width: 75px;">Qty Muat</th>
                    <th class="text-center" style="width: 65px;">Satuan</th>
                    <th class="text-center" style="width: 65px;" title="Checklist Muat oleh Petugas Gudang">Cek Muat</th>
                    <th class="text-center" style="width: 65px;" title="Checklist Bongkar oleh Penerima Barang">Cek Terima</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalFisik = 0;
                    $itemGlobalIndex = 1;
                @endphp
                @foreach ($groupedByGudang as $gudangId => $detailsGroup)
                    @if ($isMultiGudang)
                        @php
                            $namaGudangGroup = $detailsGroup->first()->gudang->nama_gudang ?? 'Gudang Lain';
                            $countBarang = $detailsGroup->count();
                        @endphp
                        <tr style="background-color: #f8fafc; border-top: 2px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                            <td colspan="7" class="group-header-cell" style="padding: 6px 10px; font-weight: 700; color: #047857; font-size: 11px;">
                                📍 LOKASI PENGAMBILAN / MUAT: <strong>{{ strtoupper($namaGudangGroup) }}</strong> ({{ $countBarang }} jenis barang)
                            </td>
                        </tr>
                    @endif
                    @foreach ($detailsGroup as $detail)
                        @php
                            $qty = (float) $detail->jumlah;
                            $totalFisik += $qty;
                        @endphp
                        <tr>
                            <td class="text-center font-mono" style="color: #64748b;">{{ $itemGlobalIndex++ }}</td>
                            <td class="item-desc-cell">
                                <div style="font-weight: 700; color: #0f172a; font-size: 11.5px;">
                                    {{ $detail->produk->nama ?? '-' }}
                                </div>
                                <div style="margin-top: 1.5px;">
                                    @if ($detail->produk->kode_katalog)
                                        <span class="item-spec-tag">SKU: {{ $detail->produk->kode_katalog }}</span>
                                    @endif
                                    @if ($detail->produk->merek)
                                        <span class="item-spec-tag">{{ $detail->produk->merek->nama_merek }}</span>
                                    @endif
                                    @if (!empty($detail->produk->ukuran))
                                        <span class="item-spec-tag">{{ $detail->produk->ukuran }}</span>
                                    @endif
                                </div>
                                @if ($konversi = $detail->getDeskripsiKemasan())
                                    <div class="pkg-badge">
                                        📦 {{ $konversi }}
                                    </div>
                                @endif
                                @if ($detail->pemenuhanBeliLewat && ! $detail->pemenuhanBeliLewat->isDibatalkan())
                                    @php $bl = $detail->pemenuhanBeliLewat; @endphp
                                    <div style="margin-top: 4px; padding: 3px 6px; border-radius: 4px; background: #fffbeb; border: 1px solid #f59e0b; color: #92400e; font-size: 9.5px; line-height: 1.35;">
                                        <strong>⚠️ BELI LEWAT:</strong>
                                        Muat Gudang: <strong>{{ $bl->getGudangBreakdownText() }}</strong>
                                        &nbsp;|&nbsp;
                                        Ambil Supplier{{ $bl->supplier ? ' ('.$bl->supplier->nama_supplier.')' : '' }}:
                                        <strong>{{ $bl->getSupplierBreakdownText() }}</strong>
                                    </div>
                                @endif
                            </td>
                            <td class="text-center" data-label="Gudang Asal" style="font-size: 10.5px; color: #475569;">
                                {{ $detail->gudang->nama_gudang ?? '-' }}
                            </td>
                            <td class="text-center font-mono" data-label="Qty Muat" style="font-size: 13.5px; font-weight: 800; color: #0f172a;">
                                {{ number_format($qty, 0, ',', '.') }}
                            </td>
                            <td class="text-center" data-label="Satuan" style="font-weight: 600; color: #475569;">
                                {{ $detail->produk->satuan->label() ?? '' }}
                            </td>
                            <td class="text-center" data-label="Cek Muat">
                                <span class="check-box"></span>
                            </td>
                            <td class="text-center" data-label="Cek Terima">
                                <span class="check-box"></span>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
            @php
                $ringkasanMuatan = $penjualan->getRingkasanMuatanFisik();
            @endphp
            <tfoot>
                <tr style="background-color: #f1f5f9; font-weight: 700; border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a;">
                    <td colspan="3" class="text-end" style="padding: 8px 10px; color: #334155;">
                        TOTAL MUATAN FISIK ({{ $ringkasanMuatan['total_jenis'] }} Macam Barang):
                    </td>
                    <td colspan="4" class="font-mono" style="font-size: 13.5px; font-weight: 800; color: #047857; padding: 8px 10px;">
                        {{ $ringkasanMuatan['summary_text'] }}
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- Notes / Instructions -->
        <div class="notes-section">
            <div style="margin-bottom: 4px;">
                <strong>Instruksi Pengiriman / Sopir:</strong> {{ $penjualan->keterangan ?: 'Pastikan penataan barang di kendaraan aman dari benturan & air hujan.' }}
            </div>
            <div style="color: #64748b;">
                <strong>Perhatian:</strong> Harap periksa kembali jenis, spesifikasi, dan jumlah fisik material saat serah terima di lokasi. Tanda tangan di bawah ini menyatakan barang telah diterima dalam kondisi baik, lengkap, dan tanpa cacat.
            </div>
        </div>

        <!-- 3 Formal Signatures (Gudang, Sopir, Penerima) -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-title">Petugas Gudang<br><span style="font-size: 9.5px; font-weight: normal; color: #64748b;">(Yang Menyerahkan)</span></div>
                <div class="sig-line">( {{ $penjualan->user->name ?? ($penjualan->creator->name ?? 'Gudang Toko') }} )</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Sopir / Ekspedisi<br><span style="font-size: 9.5px; font-weight: normal; color: #64748b;">(Yang Membawa Armada)</span></div>
                <div class="sig-line">( {{ $penjualan->nama_sopir ?: 'Pengemudi' }} )</div>
            </div>
            <div class="sig-box">
                <div class="sig-title">Penerima / Mandor Proyek<br><span style="font-size: 9.5px; font-weight: normal; color: #64748b;">(Yang Menerima di Lokasi)</span></div>
                <div class="sig-line">( {{ $penjualan->pelanggan->nama ?? 'Penerima Barang' }} )</div>
            </div>
        </div>

    </div>

    <script>
        function setPaper(size) {
            const container = document.getElementById('suratJalanContainer');
            const btns = document.querySelectorAll('.paper-btn');
            btns.forEach(b => b.classList.remove('active'));

            if (size === 'a5') {
                container.style.maxWidth = '620px';
                event.target.classList.add('active');
            } else {
                container.style.maxWidth = '820px';
                event.target.classList.add('active');
            }
        }

        window.addEventListener('afterprint', function () {
            document.body.classList.add('print-consumed-done');
            const printBtn = document.querySelector('.action-bar .btn-success');
            if (printBtn) {
                printBtn.disabled = true;
                printBtn.style.opacity = '0.55';
                printBtn.style.cursor = 'not-allowed';
                printBtn.textContent = 'Sudah Dicetak (Terkunci)';
            }
        });
    </script>
</body>
</html>

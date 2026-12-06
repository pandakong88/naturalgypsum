<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Jalan Thermal - SJ-{{ $penjualan->no_penjualan }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: "Courier New", Consolas, "Liberation Mono", Courier, monospace;
            font-size: 11px;
            color: #000000;
            background-color: #f1f5f9;
            padding: 20px;
            line-height: 1.35;
        }

        /* Screen Action Bar */
        .action-bar {
            max-width: 360px;
            margin: 0 auto 16px auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .btn-row {
            display: flex;
            gap: 6px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
            border: 1px solid transparent;
            flex: 1;
            transition: all 0.15s ease;
        }
        .btn-success {
            background-color: #059669;
            color: #ffffff;
        }
        .btn-success:hover {
            background-color: #047857;
        }
        .btn-dark {
            background-color: #0f172a;
            color: #ffffff;
        }
        .btn-dark:hover {
            background-color: #1e293b;
        }
        .btn-outline {
            background-color: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-outline:hover {
            background-color: #f8fafc;
        }
        .rawbt-notice {
            display: none;
            font-size: 11px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            border-radius: 5px;
            padding: 8px 10px;
            line-height: 1.4;
        }
        .width-switcher {
            display: flex;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            overflow: hidden;
            font-size: 11px;
        }
        .width-btn {
            flex: 1;
            padding: 6px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-weight: 600;
            color: #475569;
            text-align: center;
        }
        .width-btn.active {
            background: #0f172a;
            color: #ffffff;
        }

        /* Thermal Ticket Container */
        .receipt-ticket {
            max-width: 340px;
            margin: 0 auto;
            background: #ffffff;
            padding: 16px 14px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.1);
            border-radius: 4px;
            transition: max-width 0.2s ease;
        }
        .receipt-ticket.mode-58mm {
            max-width: 250px;
            padding: 12px 10px;
            font-size: 10px;
        }

        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .receipt-header {
            text-align: center;
            margin-bottom: 8px;
        }
        .store-logo {
            height: 36px;
            max-width: 110px;
            width: auto;
            object-fit: contain;
            margin-bottom: 4px;
            filter: grayscale(100%) contrast(150%);
        }
        .doc-title {
            font-size: 13.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .mode-58mm .doc-title {
            font-size: 11.5px;
        }
        .store-title {
            font-size: 11.5px;
            font-weight: bold;
            margin-top: 2px;
        }
        .store-sub {
            font-size: 9.5px;
            margin-top: 1px;
        }

        .divider {
            border-top: 1px dashed #000000;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px dashed #000000;
            margin: 8px 0;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            font-size: 10.5px;
            line-height: 1.4;
        }
        .mode-58mm .meta-row {
            font-size: 9.5px;
        }

        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        .gudang-banner {
            font-size: 10.5px;
            font-weight: bold;
            background: #f1f5f9;
            padding: 2px 5px;
            margin: 6px 0 4px 0;
            border-left: 3px solid #000000;
        }
        .item-block {
            margin-bottom: 6px;
        }
        .item-name {
            font-size: 11px;
            font-weight: bold;
            word-wrap: break-word;
            line-height: 1.25;
        }
        .mode-58mm .item-name {
            font-size: 10px;
        }
        .item-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5px;
            padding-left: 12px;
            margin-top: 2px;
            font-weight: bold;
        }
        .mode-58mm .item-detail {
            font-size: 9.5px;
        }
        .check-square {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1.5px solid #000;
            vertical-align: middle;
            margin-right: 4px;
        }
        .item-badge-note {
            font-size: 9.5px;
            padding-left: 12px;
            color: #111;
            margin-top: 1px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: bold;
            padding: 2px 0;
        }
        .notes-box {
            font-size: 10px;
            line-height: 1.35;
        }
        .sig-grid {
            display: flex;
            justify-content: space-between;
            gap: 4px;
            text-align: center;
            margin-top: 8px;
            font-size: 9.5px;
        }
        .sig-col {
            flex: 1;
        }
        .sig-space {
            height: 36px;
        }
        .sig-line {
            border-top: 1px solid #000;
            padding-top: 2px;
            font-size: 9px;
        }

        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
                margin: 0;
            }
            .action-bar {
                display: none !important;
            }
            .receipt-ticket {
                box-shadow: none;
                padding: 2px;
                max-width: 100% !important;
                width: 100%;
            }
            .gudang-banner {
                background: transparent;
                border-left: 2px solid #000;
            }
            @page {
                size: auto;
                margin: 0mm 2mm;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Action Bar (Clean Monochrome SVG Icons — Zero Emoji) -->
    <div class="action-bar">
        <button type="button" onclick="printDirectRawBt()" class="btn btn-success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Cetak Langsung Surat Jalan (RawBT + Auto-Cut)</span>
        </button>
        <div id="rawbtNotice" class="rawbt-notice"></div>
        <button onclick="window.print()" class="btn btn-dark">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            <span>Cetak via Browser (PC / Fallback)</span>
        </button>
        <div class="width-switcher">
            <button type="button" class="width-btn active" data-width="80mm" onclick="setWidth('80mm')">Lebar 80mm (Epson TM-T81)</button>
            <button type="button" class="width-btn" data-width="58mm" onclick="setWidth('58mm')">Lebar 58mm (Mini)</button>
        </div>
        <div class="btn-row">
            <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn btn-outline">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Detail</span>
            </a>
            <a href="{{ route('penjualan.print.thermal', $penjualan) }}" class="btn btn-outline">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                <span>Struk Kasir</span>
            </a>
            <a href="{{ route('penjualan.print.surat-jalan', $penjualan) }}" class="btn btn-outline">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span>SJ A4</span>
            </a>
        </div>
    </div>

    <!-- Surat Jalan Thermal Ticket (TANPA HARGA) -->
    <div class="receipt-ticket" id="thermalTicket">
        @php
            $toko = \App\Domains\Administration\Models\ProfilPerusahaan::getSettings();
            $shortUnitMap = [
                'meter' => 'm',
                'lembar' => 'lbr',
                'batang' => 'btg',
                'zak' => 'zak',
                'dus' => 'dus',
                'pcs' => 'pcs',
            ];
            $groupedByGudang = $penjualan->details->groupBy(fn ($d) => $d->gudang?->nama_gudang ?? ($penjualan->gudang?->nama_gudang ?? 'Gudang Utama'));
            $totalFisik = 0.0;
            $itemNo = 1;
        @endphp

        <!-- Header -->
        <div class="receipt-header">
            <div>
                <img src="{{ $toko->getLogoUrl() }}" alt="{{ $toko->nama_toko }}" class="store-logo">
            </div>
            <div class="doc-title">SURAT JALAN / SLIP MUAT</div>
            <div class="store-title">{{ $toko->nama_toko }}</div>
            @if ($toko->telepon)
                <div class="store-sub">Telp/WA: {{ $toko->telepon }}</div>
            @endif
        </div>

        <div class="divider-double"></div>

        <!-- Meta (Tanpa Nominal Uang) -->
        <div class="meta-row">
            <span class="fw-bold">No. SJ: SJ-{{ $penjualan->no_penjualan }}</span>
            <span>{{ $penjualan->tanggal->format('d/m/y') }} {{ $penjualan->created_at ? $penjualan->created_at->format('H:i') : '' }}</span>
        </div>
        <div class="meta-row">
            <span>Penerima:</span>
            <span class="fw-bold">{{ $penjualan->pelanggan->nama ?? 'Umum' }}</span>
        </div>
        @if (filled($penjualan->pelanggan?->kontak))
            <div class="meta-row">
                <span>Kontak:</span>
                <span>{{ $penjualan->pelanggan->kontak }}</span>
            </div>
        @endif
        @if (filled($penjualan->pelanggan?->alamat))
            <div class="notes-box" style="margin-top: 2px;">
                Alamat: {{ $penjualan->pelanggan->alamat }}
            </div>
        @endif
        @if (filled($penjualan->nama_sopir) || filled($penjualan->plat_nomor))
            <div class="meta-row" style="margin-top: 2px;">
                <span>Armada: {{ $penjualan->nama_sopir ?: 'Sopir Toko' }}</span>
                <span class="fw-bold">{{ $penjualan->plat_nomor ?: '' }}</span>
            </div>
        @endif

        <div class="divider"></div>

        <div class="section-title">DAFTAR BARANG MUATAN (CEK FISIK):</div>

        @foreach ($groupedByGudang as $namaGudang => $details)
            <div class="gudang-banner">[GUDANG: {{ $namaGudang }}]</div>

            @foreach ($details as $detail)
                @php
                    $qty = (float) $detail->jumlah;
                    $totalFisik += $qty;
                    $unitCode = $detail->produk?->satuan?->value ?? '';
                    $shortUnit = $shortUnitMap[$unitCode] ?? ($detail->produk?->satuan?->label() ?? 'unit');
                    $qtyStr = number_format($qty, $qty == floor($qty) ? 0 : 2, ',', '.');
                    $pkgNote = $detail->produk?->getKonversiFisik($qty);
                    $showPkgNote = $pkgNote
                        && ! empty($pkgNote['has_conversion'])
                        && (((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0 || ($pkgNote['qty_lembar'] ?? null) !== null);
                @endphp
                <div class="item-block">
                    <div class="item-name">{{ $itemNo++ }}. {{ $detail->produk->nama ?? '-' }}</div>
                    <div class="item-detail">
                        <span>
                            <span class="check-square"></span>{{ filled($detail->produk?->kode_katalog) ? 'SKU: ' . $detail->produk->kode_katalog : 'Cek Muat' }}
                        </span>
                        <span>QTY: {{ $qtyStr }} {{ $shortUnit }}</span>
                    </div>
                    @if ($showPkgNote)
                        <div class="item-badge-note">&gt; {{ $pkgNote['badge_text'] }}</div>
                    @endif
                </div>
            @endforeach
        @endforeach

        <div class="divider-double"></div>

        <div class="total-row">
            <span>TOTAL MUATAN FISIK:</span>
            <span>{{ number_format($totalFisik, $totalFisik == floor($totalFisik) ? 0 : 2, ',', '.') }} unit</span>
        </div>

        @if (filled($penjualan->keterangan))
            <div class="divider"></div>
            <div class="notes-box">
                <strong>Catatan:</strong> {{ $penjualan->keterangan }}
            </div>
        @endif

        <div class="divider"></div>

        <div class="text-center" style="font-size: 9.5px;">
            Harap cek fisik barang saat serah terima.
        </div>

        <div class="sig-grid">
            <div class="sig-col">
                <div class="fw-bold">Gudang</div>
                <div class="sig-space"></div>
                <div class="sig-line">Petugas</div>
            </div>
            <div class="sig-col">
                <div class="fw-bold">Sopir</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ Str::limit($penjualan->nama_sopir ?: 'Pengemudi', 12) }}</div>
            </div>
            <div class="sig-col">
                <div class="fw-bold">Penerima</div>
                <div class="sig-space"></div>
                <div class="sig-line">Ttd &amp; Nama</div>
            </div>
        </div>
    </div>

    <script>
        const RAWBT_PAYLOADS = {
            '80mm': @json($rawBt80 ?? null),
            '58mm': @json($rawBt58 ?? null),
        };
        const RAWBT_API_URL = @json(route('penjualan.print.surat-jalan.rawbt', $penjualan));
        let activeThermalWidth = localStorage.getItem('ngp_thermal_width') === '58mm' ? '58mm' : '80mm';

        function applyWidthUI(mode) {
            activeThermalWidth = mode === '58mm' ? '58mm' : '80mm';
            localStorage.setItem('ngp_thermal_width', activeThermalWidth);
            const ticket = document.getElementById('thermalTicket');
            const btns = document.querySelectorAll('.width-btn');
            btns.forEach(b => b.classList.toggle('active', b.dataset.width === activeThermalWidth));
            if (activeThermalWidth === '58mm') {
                ticket.classList.add('mode-58mm');
            } else {
                ticket.classList.remove('mode-58mm');
            }
        }

        function setWidth(mode) {
            applyWidthUI(mode);
        }

        async function printDirectRawBt() {
            const notice = document.getElementById('rawbtNotice');
            const isAndroid = /Android/i.test(navigator.userAgent || '');

            if (!isAndroid) {
                notice.style.display = 'block';
                notice.innerHTML = '<strong>Info:</strong> Tombol <b>RawBT</b> khusus untuk Tablet/HP Android (seperti Samsung Tab A9). Di PC/Laptop, silakan pakai tombol <b>Cetak via Browser</b> di bawah.';
                return;
            }

            notice.style.display = 'none';
            let payload = RAWBT_PAYLOADS[activeThermalWidth];

            if (!payload || !payload.intent_url) {
                const widthNum = activeThermalWidth === '58mm' ? 58 : 80;
                const res = await fetch(`${RAWBT_API_URL}?width=${widthNum}`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) {
                    notice.style.display = 'block';
                    notice.textContent = 'Gagal menyiapkan data surat jalan thermal. Coba muat ulang halaman.';
                    return;
                }
                payload = await res.json();
            }

            window.location.href = payload.intent_url;
        }

        document.addEventListener('DOMContentLoaded', () => applyWidthUI(activeThermalWidth));
    </script>
</body>
</html>

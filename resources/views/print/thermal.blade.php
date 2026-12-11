<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Struk Kasir - {{ $penjualan->no_penjualan }}</title>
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
            max-width: 340px;
            margin: 0 auto 14px auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .doc-tabs {
            display: flex;
            background: #e2e8f0;
            padding: 3px;
            border-radius: 8px;
            gap: 3px;
        }
        .doc-tab {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.15s ease;
        }
        .doc-tab:hover {
            color: #0f172a;
        }
        .doc-tab.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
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
            padding: 9px 12px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 7px;
            cursor: pointer;
            border: 1px solid transparent;
            flex: 1;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-dark {
            background-color: #0f172a;
            color: #ffffff;
        }
        .btn-dark:hover {
            background-color: #1e293b;
        }
        .rawbt-notice {
            display: none;
            font-size: 11px;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            padding: 8px 10px;
            line-height: 1.4;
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
        .btn-sm {
            padding: 6px 10px;
            font-size: 11.5px;
        }
        .meta-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .width-switcher {
            display: inline-flex;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            overflow: hidden;
            font-size: 11px;
            flex-shrink: 0;
        }
        .width-btn {
            padding: 6px 10px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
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

        /* 58mm preview mode */
        .receipt-ticket.mode-58mm {
            max-width: 250px;
            padding: 12px 10px;
            font-size: 10px;
        }

        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }

        /* Store Header */
        .receipt-header {
            text-align: center;
            margin-bottom: 8px;
        }
        .store-logo {
            height: 36px;
            max-height: 40px;
            max-width: 100px;
            width: auto;
            object-fit: contain;
            margin-bottom: 4px;
        }
        .store-title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
            line-height: 1.25;
        }
        .mode-58mm .store-title {
            font-size: 12px;
        }
        .store-sub {
            font-size: 10px;
            margin-top: 2px;
            color: #222;
        }
        .mode-58mm .store-sub {
            font-size: 9px;
        }

        /* Divider lines */
        .divider {
            border-top: 1px dashed #000000;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px dashed #000000;
            margin: 8px 0;
        }

        /* Meta block */
        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            line-height: 1.35;
        }
        .mode-58mm .meta-row {
            font-size: 9.5px;
        }

        /* Line Items */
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
        .item-calc {
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            padding-left: 4px;
            margin-top: 1px;
        }
        .mode-58mm .item-calc {
            font-size: 9.5px;
        }
        .item-badge-note {
            font-size: 9.5px;
            padding-left: 4px;
            color: #111;
        }
        .mode-58mm .item-badge-note {
            font-size: 8.5px;
        }

        /* Totals */
        .totals-row {
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            line-height: 1.4;
        }
        .mode-58mm .totals-row {
            font-size: 9.5px;
        }
        .grand-total-row {
            display: flex;
            justify-content: space-between;
            font-size: 13.5px;
            font-weight: bold;
            padding: 3px 0;
        }
        .mode-58mm .grand-total-row {
            font-size: 12px;
        }

        /* Footer */
        .footer-note {
            text-align: center;
            font-size: 9.5px;
            margin-top: 8px;
            line-height: 1.35;
        }
        .mode-58mm .footer-note {
            font-size: 8.5px;
        }

        .copy-banner {
            border-top: 1.5px dashed #000000;
            border-bottom: 1.5px dashed #000000;
            padding: 5px 4px;
            margin: 6px 0 8px 0;
            text-align: center;
            font-weight: 800;
            font-size: 11px;
        }
        .copy-banner small {
            display: block;
            font-weight: 600;
            font-size: 9.5px;
            margin-top: 2px;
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
            .receipt-ticket:not(.print-authorized) {
                display: none !important;
            }
            .receipt-ticket {
                box-shadow: none;
                padding: 2px;
                max-width: 100% !important;
                width: 100%;
            }
            @page {
                size: auto;
                margin: 0mm 2mm;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Action Bar (Clean, Unified & Anti-Confusing) -->
    <div class="action-bar">
        <!-- Tab Pindah Preview Dokumen Thermal -->
        <div class="doc-tabs">
            <span class="doc-tab active">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/></svg>
                <span>Struk Kasir</span>
            </span>
            <a href="{{ route('penjualan.print.surat-jalan-thermal', $penjualan) }}" class="doc-tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span>Surat Jalan Thermal</span>
            </a>
        </div>

        <!-- Tombol Cetak Utama -->
        <button type="button" onclick="printDirectRawBt('struk')" class="btn btn-dark" id="btnRawBtDirect">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Cetak Langsung Thermal (RawBT + Auto-Cut)</span>
        </button>

        <!-- Tombol Cetak Sekunder Seragam -->
        <div class="btn-row">
            <button type="button" onclick="printDirectRawBt('paket')" class="btn btn-outline btn-sm">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/><path d="M8 22h11a2 2 0 0 0 2-2v-5"/></svg>
                <span>Struk + 2 SJ (3x Cut)</span>
            </button>
            <button type="button" onclick="printViaBrowser()" class="btn btn-outline btn-sm" id="btnPrintBrowser">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                <span>Print Browser (PC)</span>
            </button>
        </div>

        <div id="rawbtNotice" class="rawbt-notice"></div>

        <!-- Ukuran Kertas + Navigasi -->
        <div class="meta-toolbar">
            <div class="width-switcher" title="Ukuran kertas thermal">
                <button type="button" class="width-btn active" data-width="80mm" onclick="setWidth('80mm')">80mm</button>
                <button type="button" class="width-btn" data-width="58mm" onclick="setWidth('58mm')">58mm</button>
            </div>
            <div class="btn-row" style="flex: 1;">
                <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn btn-outline btn-sm">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Detail</span>
                </a>
                <a href="{{ route('penjualan.print.faktur', $penjualan) }}" class="btn btn-outline btn-sm">
                    <span>Faktur A4</span>
                </a>
                <a href="{{ route('penjualan.print.surat-jalan', $penjualan) }}" class="btn btn-outline btn-sm">
                    <span>SJ A4</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Thermal Struk Ticket -->
    <div class="receipt-ticket" id="thermalTicket">

        @php
            $toko = \App\Domains\Administration\Models\ProfilPerusahaan::getSettings();
        @endphp

        <!-- Store Header -->
        <div class="receipt-header">
            <div>
                <img src="{{ $toko->getLogoUrl() }}" alt="{{ $toko->nama_toko }}" class="store-logo">
            </div>
            <div class="store-title">{!! $toko->nama_toko !!}</div>
            @if ($toko->slogan)
                <div class="store-sub">{{ $toko->slogan }}</div>
            @endif
            @if ($toko->alamat)
                <div class="store-sub">{{ $toko->alamat }}</div>
            @endif
            @if ($toko->telepon)
                <div class="store-sub">Telp/WA: {{ $toko->telepon }}</div>
            @endif
        </div>

        <div id="copyBanner" class="copy-banner" style="{{ !empty($copyMeta['is_copy']) ? '' : 'display: none;' }}">
            *** COPY / CETAK ULANG #{{ $copyMeta['print_number'] ?? 2 }} ***
            <small id="copyBannerSub">
                ACC: {{ $copyMeta['approved_by'] ?? 'Owner' }}@if(!empty($copyMeta['printed_at'])) ({{ $copyMeta['printed_at'] }})@endif
            </small>
        </div>

        <div class="divider"></div>

        <!-- Meta Information -->
        <div class="meta-row">
            <span>No: {{ $penjualan->no_penjualan }}</span>
            <span>{{ $penjualan->tanggal->format('d/m/y') }} {{ $penjualan->created_at ? $penjualan->created_at->format('H:i') : '' }}</span>
        </div>
        <div class="meta-row">
            <span>Kasir: {{ Str::limit($penjualan->user->name ?? ($penjualan->creator->name ?? 'Kasir'), 14) }}</span>
            <span>{{ $penjualan->gudang->nama_gudang ?? 'Gudang' }}</span>
        </div>
        <div class="meta-row">
            <span>Plg  : {{ Str::limit($penjualan->pelanggan->nama ?? 'Umum', 16) }}</span>
            <span>[{{ $penjualan->pelanggan->tipe->label() ?? 'Umum' }}]</span>
        </div>
        <div class="meta-row">
            <span>Bayar: {{ $penjualan->getMetodeLabel() }}</span>
            <span>
                @if ($penjualan->status_pembayaran->value === 'lunas')
                    [LUNAS]
                @elseif ($penjualan->status_pembayaran->value === 'sebagian')
                    [SEBAGIAN]
                @else
                    [TEMPO]
                @endif
            </span>
        </div>
        @if ($penjualan->nama_sopir || $penjualan->plat_nomor)
            <div class="meta-row">
                <span>Kirim: {{ Str::limit($penjualan->nama_sopir ?: 'Armada', 12) }}</span>
                <span>{{ $penjualan->plat_nomor ?: '' }}</span>
            </div>
        @endif

        <div class="divider"></div>

        <!-- Line Items (Opsi 3: Inline Diskon 2 Baris) -->
        @php
            $subtotalNetTotal = 0.0;
            $totalDiskon = 0.0;
            $totalItemFisik = 0.0;
            $itemNo = 1;
            $shortUnitMap = [
                'meter' => 'm',
                'lembar' => 'lbr',
                'batang' => 'btg',
                'zak' => 'zak',
                'dus' => 'dus',
                'pcs' => 'pcs',
            ];
        @endphp
        @foreach ($penjualan->getGroupedDetailsForInvoice() as $detail)
            @php
                $qty = (float) $detail->jumlah;
                $harga = (float) $detail->harga_satuan;
                $gross = round($qty * $harga, 2);
                $subtotalNet = (float) $detail->subtotal;
                $diskonNominal = max(0.0, round($gross - $subtotalNet, 2));

                $totalItemFisik += $qty;
                $subtotalNetTotal += $subtotalNet;
                $totalDiskon += $diskonNominal;

                $unitCode = $detail->produk?->satuan?->value ?? '';
                $shortUnit = $shortUnitMap[$unitCode] ?? ($detail->produk?->satuan?->label() ?? '');
                $pkgNote = $detail->produk?->getKonversiFisik($qty);
                $showPkgNote = $pkgNote
                    && ! empty($pkgNote['has_conversion'])
                    && (((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0 || ($pkgNote['qty_lembar'] ?? null) !== null);
            @endphp
            <div class="item-block">
                <div class="item-name">{{ $itemNo++ }}. {{ $detail->produk->nama ?? '-' }}</div>
                <div class="item-calc" style="padding-left: 12px;">
                    <span>
                        {{ number_format($qty, $qty == floor($qty) ? 0 : 2, ',', '.') }}{{ $shortUnit !== '' ? ' ' . $shortUnit : '' }} x {{ number_format($harga, 0, ',', '.') }}@if ($diskonNominal > 0) (Disc -{{ number_format($diskonNominal, 0, ',', '.') }})@endif
                    </span>
                    <span>Rp {{ number_format($subtotalNet, 0, ',', '.') }}</span>
                </div>
                @if ($showPkgNote)
                    <div class="item-badge-note" style="padding-left: 12px;">
                        &gt; {{ $pkgNote['badge_text'] }}
                    </div>
                @endif
            </div>
        @endforeach

        <div class="divider"></div>

        <!-- Totals -->
        <div class="totals-row">
            <span>Total Item ({{ number_format($totalItemFisik, $totalItemFisik == floor($totalItemFisik) ? 0 : 2, ',', '.') }} unit):</span>
            <span>Rp {{ number_format($subtotalNetTotal, 0, ',', '.') }}</span>
        </div>
        @if ($totalDiskon > 0)
            <div class="totals-row">
                <span>Anda Hemat Diskon:</span>
                <span>Rp {{ number_format($totalDiskon, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ((float) $penjualan->biaya_ongkir > 0)
            <div class="totals-row">
                <span>Ongkir:</span>
                <span>Rp {{ number_format((float) $penjualan->biaya_ongkir, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="divider"></div>

        <div class="grand-total-row">
            <span>TOTAL:</span>
            <span>Rp {{ number_format((float) $penjualan->total_akhir, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row">
            <span>Bayar:</span>
            <span>Rp {{ number_format((float) $penjualan->total_dibayar, 0, ',', '.') }}</span>
        </div>

        @if ((float) $penjualan->total_dibayar > (float) $penjualan->total_akhir)
            @php $kembali = (float) $penjualan->total_dibayar - (float) $penjualan->total_akhir; @endphp
            <div class="totals-row fw-bold">
                <span>Kembali:</span>
                <span>Rp {{ number_format($kembali, 0, ',', '.') }}</span>
            </div>
        @endif

        @if ((float) $penjualan->sisa_piutang > 0)
            <div class="totals-row fw-bold">
                <span>Sisa Tagihan:</span>
                <span>Rp {{ number_format((float) $penjualan->sisa_piutang, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="divider-double"></div>

        <!-- Footer -->
        <div class="footer-note">
            @if ($penjualan->metode_pembayaran === 'transfer' || (float) $penjualan->sisa_piutang > 0)
                @if (!empty($toko->rekening_bank) && count($toko->rekening_bank) > 0)
                    <div class="fw-bold" style="margin-bottom: 2px;">REK. TRANSFER RESMI:</div>
                    @foreach ($toko->rekening_bank as $bank)
                        @if (filled($bank['nama_bank'] ?? null))
                            <div>{{ strtoupper($bank['nama_bank']) }}: {{ $bank['nomor_rekening'] }}</div>
                            <div style="font-size: 8.5px; margin-bottom: 2px;">(a.n {{ $bank['atas_nama'] }})</div>
                        @endif
                    @endforeach
                    <div class="divider"></div>
                @endif
            @endif
            <div class="fw-bold">*** TERIMA KASIH ***</div>
            <div style="margin-top: 2px;">
                @if ($toko->catatan_kaki_faktur)
                    {{ $toko->catatan_kaki_faktur }}
                @else
                    Barang yang sudah dibeli tidak dapat ditukar/dikembalikan tanpa nota resmi.
                @endif
            </div>
        </div>

    </div>

    <script>
        const RAWBT_API_URLS = {
            struk: @json(route('penjualan.print.thermal.rawbt', $penjualan)),
            paket: @json(route('penjualan.print.thermal-paket.rawbt', $penjualan)),
            sj: @json(route('penjualan.print.surat-jalan.rawbt', $penjualan)),
        };
        const CONSUME_BROWSER_URL = @json(route('penjualan.print.consume-browser', $penjualan));
        const SJ_THERMAL_PREVIEW_URL = @json(route('penjualan.print.surat-jalan-thermal', $penjualan));
        const APPROVAL_TOKEN = @json($approvalToken ?? null);
        const BYPASS_REASON = @json($bypassReason ?? null);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
        let activeThermalWidth = localStorage.getItem('ngp_thermal_width') === '58mm' ? '58mm' : '80mm';
        let quotaUsedInTab = false;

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

        function updateCopyBanner(copyMeta) {
            if (!copyMeta || !copyMeta.is_copy) return;
            const banner = document.getElementById('copyBanner');
            if (!banner) return;
            banner.style.display = 'block';
            const acc = copyMeta.approved_by || 'Owner';
            const at = copyMeta.printed_at ? ` (${copyMeta.printed_at})` : '';
            banner.innerHTML = `*** COPY / CETAK ULANG #${copyMeta.print_number || 2} ***<small>ACC: ${acc}${at}</small>`;
        }

        function isAndroidDevice() {
            const ua = navigator.userAgent || '';
            if (/Android/i.test(ua)) {
                return true;
            }
            if (navigator.userAgentData && /Android/i.test(navigator.userAgentData.platform || '')) {
                return true;
            }
            if (/Linux/i.test(ua) && !/Windows|Macintosh|iPhone|iPad/i.test(ua) && (navigator.maxTouchPoints > 0 || 'ontouchstart' in window)) {
                return true;
            }
            return false;
        }

        function triggerRawBtPrint(payload) {
            if (!payload) {
                return;
            }
            const isStandalone =
                (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
                window.navigator.standalone === true;

            const targetUrl = isStandalone && payload.direct_url
                ? payload.direct_url
                : (payload.intent_url || payload.direct_url);

            if (!targetUrl) {
                return;
            }

            const link = document.createElement('a');
            link.href = targetUrl;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            setTimeout(() => link.remove(), 500);
        }

        async function printDirectRawBt(mode = 'struk') {
            const notice = document.getElementById('rawbtNotice');
            const isAndroid = isAndroidDevice();

            if (!isAndroid) {
                if (mode === 'sj') {
                    window.location.href = SJ_THERMAL_PREVIEW_URL;
                    return;
                }
                notice.style.display = 'block';
                notice.innerHTML = '<strong>Info:</strong> Tombol <b>RawBT</b> khusus untuk Tablet/HP Android (seperti Samsung Tab A9). Di PC/Laptop, silakan pakai tombol <b>Print Browser (PC)</b> di atas.';
                return;
            }

            notice.style.display = 'none';
            const widthNum = activeThermalWidth === '58mm' ? 58 : 80;
            const endpoint = RAWBT_API_URLS[mode] || RAWBT_API_URLS.struk;
            const body = { width: widthNum };
            if (APPROVAL_TOKEN) body.approval_token = APPROVAL_TOKEN;
            if (BYPASS_REASON) body.bypass_reason = BYPASS_REASON;

            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                credentials: 'same-origin',
                body: JSON.stringify(body)
            });

            const payload = await res.json();
            if (res.status === 423 || payload.locked) {
                notice.style.display = 'block';
                notice.innerHTML = `<strong>Dokumen Terkunci:</strong> ${payload.message || 'Butuh izin cetak ulang Owner.'} <a href="${window.location.pathname}" style="font-weight:700;color:#1e40af;margin-left:4px;">Ajukan Izin / Input Token</a>`;
                return;
            }
            if (!res.ok) {
                notice.style.display = 'block';
                notice.textContent = payload.message || 'Gagal menyiapkan data struk thermal. Coba muat ulang halaman.';
                return;
            }

            quotaUsedInTab = true;
            if (payload.copy_meta) updateCopyBanner(payload.copy_meta);
            triggerRawBtPrint(payload);
        }

        async function printViaBrowser() {
            const notice = document.getElementById('rawbtNotice');
            if (quotaUsedInTab) {
                window.location.href = window.location.pathname;
                return;
            }

            notice.style.display = 'none';
            const body = {
                document_group: 'nota',
                document_format: 'struk_thermal'
            };
            if (APPROVAL_TOKEN) body.approval_token = APPROVAL_TOKEN;
            if (BYPASS_REASON) body.bypass_reason = BYPASS_REASON;

            const res = await fetch(CONSUME_BROWSER_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                credentials: 'same-origin',
                body: JSON.stringify(body)
            });

            const data = await res.json();
            if (res.status === 423 || data.locked) {
                window.location.href = window.location.pathname;
                return;
            }
            if (!res.ok) {
                notice.style.display = 'block';
                notice.textContent = data.message || 'Gagal mengonfirmasi kuota cetak.';
                return;
            }

            quotaUsedInTab = true;
            updateCopyBanner(data.copy_meta);
            const ticket = document.getElementById('thermalTicket');
            ticket.classList.add('print-authorized');
            window.print();
        }

        window.addEventListener('afterprint', () => {
            const ticket = document.getElementById('thermalTicket');
            if (ticket) ticket.classList.remove('print-authorized');
            const btn = document.getElementById('btnPrintBrowser');
            if (btn && quotaUsedInTab) {
                btn.disabled = true;
                btn.style.opacity = '0.55';
                btn.innerHTML = '<span>Sudah Dicetak (Terkunci)</span>';
            }
        });

        document.addEventListener('DOMContentLoaded', () => applyWidthUI(activeThermalWidth));
    </script>
</body>
</html>

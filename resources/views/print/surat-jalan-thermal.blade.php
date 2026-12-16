<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

    <!-- Screen Action Bar (Clean, Unified & Anti-Confusing) -->
    <div class="action-bar">
        <!-- Tab Pindah Preview Dokumen Thermal -->
        <div class="doc-tabs">
            <a href="{{ route('penjualan.print.thermal', $penjualan) }}" class="doc-tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/></svg>
                <span>Struk Kasir</span>
            </a>
            <span class="doc-tab active">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span>Surat Jalan Thermal</span>
            </span>
        </div>

        <!-- Tombol Cetak Utama -->
        <button type="button" onclick="printDirectRawBt('sj')" class="btn btn-dark">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Cetak Surat Jalan Thermal (RawBT + Auto-Cut)</span>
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

        <div id="copyBanner" class="copy-banner" style="{{ !empty($copyMeta['is_copy']) ? '' : 'display: none;' }}">
            *** COPY / CETAK ULANG #{{ $copyMeta['print_number'] ?? 2 }} ***
            <small id="copyBannerSub">
                ACC: {{ $copyMeta['approved_by'] ?? 'Owner' }}@if(!empty($copyMeta['printed_at'])) ({{ $copyMeta['printed_at'] }})@endif
            </small>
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
        @php
            $kontakPelanggan = trim((string) ($penjualan->pelanggan?->kontak ?? ''));
            $alamatPelanggan = trim((string) ($penjualan->pelanggan?->alamat ?? ''));
        @endphp
        @if ($kontakPelanggan !== '' && $kontakPelanggan !== '-')
            <div class="meta-row">
                <span>Kontak:</span>
                <span>{{ $kontakPelanggan }}</span>
            </div>
        @endif
        @if ($alamatPelanggan !== '' && $alamatPelanggan !== '-')
            <div class="notes-box" style="margin-top: 2px;">
                Alamat: {{ $alamatPelanggan }}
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
                    $unitCode = $detail->produk?->satuan?->value ?? '';
                    $shortUnit = $shortUnitMap[$unitCode] ?? ($detail->produk?->satuan?->label() ?? 'unit');
                    $qtyStr = number_format($qty, $qty == floor($qty) ? 0 : 2, ',', '.');
                    $pkgNote = $detail->produk?->getKonversiFisik($qty);

                    if ($pkgNote && ($pkgNote['qty_lembar'] ?? null) !== null) {
                        $qtyLbr = (float) $pkgNote['qty_lembar'];
                        $qtyLbrStr = number_format($qtyLbr, $qtyLbr == floor($qtyLbr) ? 0 : 2, ',', '.');
                        $qtyBadge = $qtyLbrStr . ' lbr (' . $qtyStr . ' m)';
                    } else {
                        $qtyBadge = $qtyStr . ' ' . $shortUnit;
                    }

                    $showPkgNote = $pkgNote
                        && ! empty($pkgNote['has_conversion'])
                        && ((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0;
                @endphp
                <div class="item-block">
                    <div class="item-name">{{ $itemNo++ }}. {{ $detail->produk->nama ?? '-' }}</div>
                    <div class="item-detail">
                        <span>
                            <span class="check-square"></span>{{ filled($detail->produk?->kode_katalog) ? 'SKU: ' . $detail->produk->kode_katalog : 'Cek Muat' }}
                        </span>
                        <span>QTY: {{ $qtyBadge }}</span>
                    </div>
                    @if ($showPkgNote)
                        <div class="item-badge-note">&gt; {{ $pkgNote['badge_text'] }}</div>
                    @endif
                    @if ($detail->pemenuhanBeliLewat && ! $detail->pemenuhanBeliLewat->isDibatalkan())
                        @php $bl = $detail->pemenuhanBeliLewat; @endphp
                        <div class="item-badge-note fw-bold">
                            &gt; [BELI LEWAT] Muat Gudang: {{ $bl->getGudangBreakdownText() }}
                        </div>
                        <div class="item-badge-note fw-bold">
                            &gt; Ambil Supplier{{ $bl->supplier ? ' ('.$bl->supplier->nama_supplier.')' : '' }}: {{ $bl->getSupplierBreakdownText() }}
                        </div>
                    @endif
                </div>
            @endforeach
        @endforeach

        <div class="divider-double"></div>

        @php
            $ringkasanMuatan = $penjualan->getRingkasanMuatanFisik();
        @endphp
        <div class="meta-row">
            <span>TOTAL ITEM:</span>
            <span class="fw-bold">{{ $ringkasanMuatan['total_jenis'] }} macam</span>
        </div>
        <div class="total-row">
            <span>TOTAL MUATAN FISIK:</span>
            <span style="text-align: right;">{{ $ringkasanMuatan['summary_text'] }}</span>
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
        const RAWBT_API_URLS = {
            sj: @json(route('penjualan.print.surat-jalan.rawbt', $penjualan)),
            paket: @json(route('penjualan.print.thermal-paket.rawbt', $penjualan)),
        };
        const CONSUME_BROWSER_URL = @json(route('penjualan.print.consume-browser', $penjualan));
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

        async function printDirectRawBt(mode = 'sj') {
            const notice = document.getElementById('rawbtNotice');
            const isAndroid = isAndroidDevice();

            if (!isAndroid) {
                notice.style.display = 'block';
                notice.innerHTML = '<strong>Info:</strong> Tombol <b>RawBT</b> khusus untuk Tablet/HP Android (Samsung Tab A9). Di PC/Laptop, gunakan tombol <b>Print Browser (PC)</b>.';
                return;
            }

            notice.style.display = 'none';
            const widthNum = activeThermalWidth === '58mm' ? 58 : 80;
            const endpoint = RAWBT_API_URLS[mode] || RAWBT_API_URLS.sj;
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
                notice.textContent = payload.message || 'Gagal menyiapkan data surat jalan thermal. Coba muat ulang halaman.';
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
                document_group: 'surat_jalan',
                document_format: 'surat_jalan_thermal'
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

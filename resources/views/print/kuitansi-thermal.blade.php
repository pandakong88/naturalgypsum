<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk Pembayaran - {{ $pembayaran->no_pembayaran }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            color: #000;
            background-color: #f4f6f9;
            padding: 20px;
        }

        /* Screen Action Bar */
        .action-bar {
            max-width: 320px;
            margin: 0 auto 15px auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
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
            border-radius: 4px;
            cursor: pointer;
            border: 1px solid transparent;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            flex: 1;
        }
        .btn-dark {
            background-color: #212529;
            color: #fff;
        }
        .btn-dark:hover {
            background-color: #1a1e21;
        }
        .btn-success {
            background-color: #059669;
            color: #fff;
        }
        .btn-success:hover {
            background-color: #047857;
        }
        .rawbt-notice {
            display: none;
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            border-radius: 5px;
            padding: 8px 10px;
            line-height: 1.4;
        }
        .width-switcher {
            display: flex;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 4px;
            overflow: hidden;
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .width-btn {
            flex: 1;
            padding: 6px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-weight: 600;
            color: #495057;
            text-align: center;
        }
        .width-btn.active {
            background: #212529;
            color: #fff;
        }
        .btn-outline {
            background-color: #fff;
            color: #333;
            border-color: #ccc;
        }
        .btn-outline:hover {
            background-color: #f8f9fa;
        }

        /* Thermal Ticket Container */
        .receipt-ticket {
            max-width: 320px;
            margin: 0 auto;
            background: #fff;
            padding: 15px 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-radius: 2px;
            transition: max-width 0.2s ease;
        }
        .receipt-ticket.mode-58mm {
            max-width: 245px;
            padding: 12px 10px;
            font-size: 10px;
        }

        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }

        .receipt-header {
            text-align: center;
            margin-bottom: 8px;
        }
        .store-title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .store-sub {
            font-size: 10px;
            margin-top: 2px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px dashed #000;
            margin: 8px 0;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            line-height: 1.35;
        }

        .section-label {
            font-size: 11px;
            font-weight: bold;
            margin: 6px 0 4px 0;
            text-transform: uppercase;
        }

        .item-block {
            margin-bottom: 6px;
        }
        .item-line1 {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 11px;
        }
        .item-line2 {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #333;
            padding-left: 4px;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            line-height: 1.4;
        }
        .grand-total-row {
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
            font-weight: bold;
            padding: 4px 0;
        }

        .footer-note {
            text-align: center;
            font-size: 9.5px;
            margin-top: 10px;
            line-height: 1.35;
        }

        @media print {
            body {
                background-color: #fff;
                padding: 0;
                margin: 0;
            }
            .action-bar {
                display: none !important;
            }
            .receipt-ticket {
                box-shadow: none;
                padding: 4px;
                max-width: 100%;
                width: 72mm;
            }
            @page {
                size: auto;
                margin: 0mm;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Action Bar (Clean Monochrome SVG Icons — Zero Emoji) -->
    <div class="action-bar">
        <button type="button" onclick="printDirectRawBt()" class="btn btn-success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Cetak Langsung Thermal (RawBT + Auto-Cut)</span>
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
            <a href="{{ route('pembayaran.show', $pembayaran->id) }}" class="btn btn-outline">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Detail</span>
            </a>
            <a href="{{ route('pembayaran.print.kuitansi', $pembayaran) }}" class="btn btn-outline">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span>Kuitansi A4</span>
            </a>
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
                <img src="{{ $toko->getLogoUrl() }}" alt="{{ $toko->nama_toko }}" style="height: 36px; max-width: 100px; width: auto; object-fit: contain; margin-bottom: 4px;">
            </div>
            <div class="store-title">{{ $toko->nama_toko }}</div>
            <div class="store-sub">{{ $toko->slogan ?: 'Aplikator dan Penyedia Bahan Gypsum dan PVC' }}</div>
            <div class="store-sub fw-bold" style="margin-top: 4px;">BUKTI PEMBAYARAN PIUTANG</div>
        </div>

        <div class="divider"></div>

        <!-- Meta -->
        <div class="meta-row">
            <span>No. Bukti</span>
            <span class="fw-bold">{{ $pembayaran->no_pembayaran }}</span>
        </div>
        <div class="meta-row">
            <span>Tanggal</span>
            <span>{{ $pembayaran->tanggal->format('d/m/Y') }} {{ $pembayaran->created_at->format('H:i') }}</span>
        </div>
        <div class="meta-row">
            <span>Kasir</span>
            <span>{{ $pembayaran->user->name ?? ($pembayaran->creator->name ?? 'Kasir') }}</span>
        </div>
        <div class="meta-row">
            <span>Pelanggan</span>
            <span class="fw-bold">{{ Str::limit($pembayaran->pelanggan->nama ?? 'Umum', 18) }}</span>
        </div>
        <div class="meta-row">
            <span>Metode</span>
            <span>{{ $pembayaran->metode->label() }}</span>
        </div>

        <div class="divider"></div>

        <!-- Alokasi Detail -->
        <div class="section-label">ALOKASI FAKTUR:</div>

        @forelse ($pembayaran->alokasi as $item)
            <div class="item-block">
                <div class="item-line1">
                    <span>{{ $item->penjualan->no_penjualan ?? 'Faktur' }}</span>
                    <span>Rp {{ number_format($item->jumlah_dialokasikan, 0, ',', '.') }}</span>
                </div>
                <div class="item-line2">
                    <span>Tgl: {{ $item->penjualan?->tanggal?->format('d/m/y') ?? '-' }}</span>
                    <span>Sisa: Rp {{ number_format($item->penjualan?->sisa_piutang ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        @empty
            <div class="text-center" style="font-size: 10px; padding: 4px 0; color: #555;">
                (Tidak ada alokasi langsung)
            </div>
        @endforelse

        <div class="divider-double"></div>

        <!-- Totals -->
        <div class="totals-row">
            <span>Total Bayar:</span>
            <span>Rp {{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</span>
        </div>
        <div class="totals-row">
            <span>Total Dialokasi:</span>
            <span>Rp {{ number_format($pembayaran->total_dialokasikan, 0, ',', '.') }}</span>
        </div>

        @if ($pembayaran->sisa_belum_dialokasikan > 0)
            <div class="totals-row">
                <span>Sisa Titipan:</span>
                <span>Rp {{ number_format($pembayaran->sisa_belum_dialokasikan, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="divider"></div>

        <div class="grand-total-row">
            <span>PELUNASAN</span>
            <span>Rp {{ number_format($pembayaran->total_dialokasikan, 0, ',', '.') }}</span>
        </div>

        @if ($pembayaran->catatan)
            <div class="divider"></div>
            <div style="font-size: 10px; font-style: italic;">
                Ket: {{ $pembayaran->catatan }}
            </div>
        @endif

        <div class="divider"></div>

        <!-- Footer -->
        <div class="footer-note">
            <div>Terima Kasih Atas Pembayaran Anda</div>
            <div>Simpan struk ini sebagai bukti pembayaran sah</div>
            <div style="margin-top: 4px;">*** Natural Gypsum & PVC ***</div>
        </div>

    </div>

    <script>
        const RAWBT_PAYLOADS = {
            '80mm': @json($rawBt80 ?? null),
            '58mm': @json($rawBt58 ?? null),
        };
        const RAWBT_API_URL = @json(route('pembayaran.print.thermal.rawbt', $pembayaran));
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

        async function printDirectRawBt() {
            const notice = document.getElementById('rawbtNotice');
            const isAndroid = isAndroidDevice();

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
                    notice.textContent = 'Gagal menyiapkan data struk thermal. Coba muat ulang halaman.';
                    return;
                }
                payload = await res.json();
            }

            triggerRawBtPrint(payload);
        }

        document.addEventListener('DOMContentLoaded', () => applyWidthUI(activeThermalWidth));
    </script>

</body>
</html>

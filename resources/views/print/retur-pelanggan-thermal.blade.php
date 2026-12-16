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
    <title>Struk Retur - {{ $retur->no_retur }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            color: #000;
            background-color: #f4f6f9;
            padding: 20px;
        }
        .action-bar {
            max-width: 320px;
            margin: 0 auto 15px auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .btn-row { display: flex; gap: 6px; }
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
        .btn-dark { background-color: #212529; color: #fff; }
        .btn-success { background-color: #059669; color: #fff; }
        .btn-outline { background-color: #fff; color: #333; border-color: #ccc; }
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
        .width-btn.active { background: #212529; color: #fff; }
        .receipt-ticket {
            max-width: 320px;
            margin: 0 auto;
            background: #fff;
            padding: 15px 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border-radius: 2px;
        }
        .receipt-ticket.mode-58mm { max-width: 245px; padding: 12px 10px; font-size: 10px; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .store-title { font-size: 14px; font-weight: bold; letter-spacing: 0.4px; }
        .store-sub { font-size: 10px; margin-top: 2px; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-double { border-top: 2px dashed #000; margin: 8px 0; }
        .meta-row, .totals-row {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            font-size: 10.5px;
            line-height: 1.38;
        }
        .section-label { font-size: 11px; font-weight: bold; margin: 6px 0 4px 0; text-transform: uppercase; }
        .item-block { margin-bottom: 5px; }
        .item-name { font-weight: bold; font-size: 10.5px; }
        .item-sub { display: flex; justify-content: space-between; font-size: 10px; padding-left: 6px; }
        .grand-total-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: bold;
            padding: 3px 0;
        }
        .footer-note { text-align: center; font-size: 9.5px; margin-top: 10px; line-height: 1.35; }
        @media print {
            body { background-color: #fff; padding: 0; margin: 0; }
            .action-bar { display: none !important; }
            .receipt-ticket { box-shadow: none; padding: 4px; max-width: 100%; width: 72mm; }
            @page { size: auto; margin: 0mm; }
        }
    </style>
</head>
<body>
    <div class="action-bar">
        <button type="button" onclick="printDirectRawBt()" class="btn btn-success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Cetak Langsung Thermal (RawBT + Auto-Cut)</span>
        </button>
        <div id="rawbtNotice" class="rawbt-notice"></div>
        <button type="button" onclick="window.print()" class="btn btn-dark">
            <span>Cetak via Browser (PC / Fallback)</span>
        </button>
        <div class="width-switcher">
            <button type="button" class="width-btn active" data-width="80mm" onclick="setWidth('80mm')">Lebar 80mm</button>
            <button type="button" class="width-btn" data-width="58mm" onclick="setWidth('58mm')">Lebar 58mm</button>
        </div>
        <div class="btn-row">
            <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="btn btn-outline">&larr; Detail</a>
            <a href="{{ route('retur-pelanggan.print.bukti', $retur->id) }}" class="btn btn-outline">Bukti A4</a>
        </div>
    </div>

    <div id="thermalTicket" class="receipt-ticket">
        <div class="text-center">
            <div class="store-title">BUKTI RETUR / NOTA KREDIT</div>
            <div class="fw-bold">{{ $toko->nama_toko ?: 'NATURAL GYPSUM & PVC' }}</div>
            @if (filled($toko->alamat))
                <div class="store-sub">{{ $toko->alamat }}</div>
            @endif
            @if (filled($toko->telepon))
                <div class="store-sub">Telp/WA: {{ $toko->telepon }}</div>
            @endif
            @if ($isVoid)
                <div class="fw-bold" style="margin-top: 4px;">*** DOKUMEN DIBATALKAN (VOID) ***</div>
            @endif
        </div>

        <div class="divider-double"></div>

        <div class="meta-row"><span>No. Retur:</span><span class="fw-bold">{{ $retur->no_retur }}</span></div>
        <div class="meta-row"><span>Tanggal:</span><span>{{ $retur->tanggal?->format('d/m/Y') ?? '-' }}</span></div>
        <div class="meta-row"><span>Pelanggan:</span><span>{{ $retur->pelanggan?->nama ?? '-' }}</span></div>
        <div class="meta-row"><span>Faktur Asal:</span><span>{{ $retur->penjualan?->no_penjualan ?? 'Tanpa Faktur' }}</span></div>
        <div class="meta-row"><span>Gudang:</span><span>{{ $retur->gudang?->nama_gudang ?? '-' }}</span></div>
        <div class="meta-row"><span>Metode:</span><span class="fw-bold">{{ strtoupper($metode->shortLabel()) }}</span></div>

        <div class="divider"></div>
        <div class="section-label">Barang Diretur:</div>
        @if ($retur->details->isNotEmpty())
            @foreach ($retur->details as $idx => $det)
                @php $kondisi = $det->kondisi ?? \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual; @endphp
                <div class="item-block">
                    <div class="item-name">{{ $idx + 1 }}. {{ $det->produk?->nama ?? '-' }} [{{ $kondisi === \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual ? 'Layak' : 'Rusak/BS' }}]</div>
                    <div class="item-sub">
                        <span>{{ $fmtQty((float) $det->jumlah) }} {{ $det->produk?->satuan?->value ?? '' }} x {{ number_format((float) $det->harga_retur, 0, ',', '.') }}</span>
                        <span>{{ number_format((float) $det->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        @else
            <div class="item-block">
                <div class="item-name">1. {{ $retur->produk?->nama ?? '-' }}</div>
                <div class="item-sub">
                    <span>{{ $fmtQty((float) $retur->jumlah) }} x {{ number_format((float) $retur->harga_retur, 0, ',', '.') }}</span>
                    <span>{{ number_format((float) $retur->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif

        @if ($retur->tukarDetails->isNotEmpty())
            <div class="divider"></div>
            <div class="section-label">Barang Pengganti:</div>
            @foreach ($retur->tukarDetails as $idx => $td)
                <div class="item-block">
                    <div class="item-name">{{ $idx + 1 }}. {{ $td->produk?->nama ?? '-' }}</div>
                    <div class="item-sub">
                        <span>{{ $fmtQty((float) $td->jumlah) }} {{ $td->produk?->satuan?->value ?? '' }} x {{ number_format((float) $td->harga_satuan, 0, ',', '.') }}</span>
                        <span>{{ number_format((float) $td->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        @endif

        <div class="divider-double"></div>

        <div class="grand-total-row">
            <span>TOTAL RETUR</span>
            <span>Rp {{ number_format($nilaiRetur, 0, ',', '.') }}</span>
        </div>
        @if ((float) $retur->nilai_potong_piutang > 0)
            <div class="totals-row"><span>Potong Piutang:</span><span>Rp {{ number_format((float) $retur->nilai_potong_piutang, 0, ',', '.') }}</span></div>
        @endif
        @if ((float) $retur->nilai_refund > 0)
            <div class="totals-row"><span>Refund ({{ ucfirst($retur->metode_refund ?? 'tunai') }}):</span><span>Rp {{ number_format((float) $retur->nilai_refund, 0, ',', '.') }}</span></div>
        @endif
        @if ((float) $retur->nilai_saldo_kredit > 0)
            <div class="totals-row"><span>Saldo Kredit:</span><span>Rp {{ number_format((float) $retur->nilai_saldo_kredit, 0, ',', '.') }}</span></div>
        @endif
        @if ($metode === \App\Domains\Returns\Enums\MetodePenyelesaianRetur::TukarBarang)
            <div class="totals-row"><span>Total Pengganti:</span><span>Rp {{ number_format((float) $retur->total_nilai_tukar, 0, ',', '.') }}</span></div>
            <div class="totals-row fw-bold">
                <span>{{ (float) $retur->selisih_tukar > 0 ? 'PELANGGAN BAYAR:' : ((float) $retur->selisih_tukar < 0 ? 'TOKO KEMBALIKAN:' : 'SELISIH TUKAR:') }}</span>
                <span>{{ (float) $retur->selisih_tukar == 0 ? 'IMPAS (Rp 0)' : 'Rp ' . number_format(abs((float) $retur->selisih_tukar), 0, ',', '.') }}</span>
            </div>
        @endif

        @if (filled($retur->alasan))
            <div class="divider"></div>
            <div style="font-size: 10px;">Alasan: {{ $retur->alasan }}</div>
        @endif

        <div class="divider"></div>
        <div class="footer-note">
            Simpan struk ini sebagai bukti retur resmi.<br>
            <strong>*** {{ $toko->nama_toko ?: 'Natural Gypsum & PVC' }} ***</strong>
        </div>
    </div>

    <script>
        const RAWBT_PAYLOADS = {
            '80mm': @json($rawBt80),
            '58mm': @json($rawBt58)
        };
        const RAWBT_API_URL = @json(route('retur-pelanggan.print.thermal.rawbt', $retur->id));
        let activeThermalWidth = localStorage.getItem('ngp_thermal_width') || '80mm';

        function applyWidthUI(mode) {
            activeThermalWidth = mode === '58mm' ? '58mm' : '80mm';
            localStorage.setItem('ngp_thermal_width', activeThermalWidth);
            const ticket = document.getElementById('thermalTicket');
            document.querySelectorAll('.width-btn').forEach(b => b.classList.toggle('active', b.dataset.width === activeThermalWidth));
            ticket.classList.toggle('mode-58mm', activeThermalWidth === '58mm');
        }

        function setWidth(mode) { applyWidthUI(mode); }

        function isAndroidDevice() {
            const ua = navigator.userAgent || '';
            if (/Android/i.test(ua)) return true;
            if (navigator.userAgentData && /Android/i.test(navigator.userAgentData.platform || '')) return true;
            if (/Linux/i.test(ua) && !/Windows|Macintosh|iPhone|iPad/i.test(ua) && (navigator.maxTouchPoints > 0 || 'ontouchstart' in window)) return true;
            return false;
        }

        function triggerRawBtPrint(payload) {
            if (!payload) return;
            const isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
            const targetUrl = isStandalone && payload.direct_url ? payload.direct_url : (payload.intent_url || payload.direct_url);
            if (!targetUrl) return;
            const link = document.createElement('a');
            link.href = targetUrl;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            setTimeout(() => link.remove(), 500);
        }

        async function printDirectRawBt() {
            const notice = document.getElementById('rawbtNotice');
            if (!isAndroidDevice()) {
                notice.style.display = 'block';
                notice.innerHTML = '<strong>Info:</strong> Tombol <b>RawBT</b> khusus untuk Tablet/HP Android. Di PC/Laptop, silakan pakai tombol <b>Cetak via Browser</b> di bawah.';
                return;
            }
            notice.style.display = 'none';
            let payload = RAWBT_PAYLOADS[activeThermalWidth];
            if (!payload || !payload.intent_url) {
                const widthNum = activeThermalWidth === '58mm' ? 58 : 80;
                const res = await fetch(`${RAWBT_API_URL}?width=${widthNum}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) {
                    notice.style.display = 'block';
                    notice.textContent = 'Gagal menyiapkan data struk thermal.';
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

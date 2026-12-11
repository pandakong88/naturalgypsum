<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dokumen Terkunci - {{ $penjualan->no_penjualan }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 14px;
            line-height: 1.5;
        }
        .lock-card {
            width: 100%;
            max-width: 640px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.1);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .lock-header {
            background: #0f172a;
            color: #ffffff;
            padding: 22px 24px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .lock-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .lock-header h1 {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 3px;
        }
        .lock-header p {
            font-size: 13px;
            color: #cbd5e1;
        }
        .lock-body {
            padding: 22px 24px;
        }
        .info-strip {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #92400e;
        }
        .info-strip strong { color: #78350f; }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: #f1f5f9;
            padding: 5px;
            border-radius: 10px;
            margin-bottom: 16px;
        }
        .tab-btn {
            border: none;
            background: transparent;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tab-btn.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
        }
        .panel { display: none; }
        .panel.active { display: block; }
        label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .preset-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 10px;
        }
        .preset-chip {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .preset-chip:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
        }
        input[type="text"], textarea {
            width: 100%;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            padding: 10px 12px;
            font-size: 14px;
            font-family: inherit;
            color: #0f172a;
            margin-bottom: 12px;
        }
        input[type="text"]:focus, textarea:focus {
            outline: none;
            border-color: #1e40af;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.12);
        }
        .otp-input {
            text-align: center;
            font-size: 24px !important;
            font-weight: 800;
            letter-spacing: 0.35em;
            font-family: "Courier New", Courier, monospace !important;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            width: 100%;
            transition: all 0.15s ease;
        }
        .btn-primary { background: #1e40af; color: #ffffff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-dark { background: #0f172a; color: #ffffff; }
        .btn-dark:hover { background: #1e293b; }
        .btn-success { background: #059669; color: #ffffff; }
        .btn-success:hover { background: #047857; }
        .btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .btn-outline:hover { background: #f8fafc; }
        .bypass-box {
            margin-top: 18px;
            padding: 16px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
        }
        .bypass-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .history-box {
            margin-top: 18px;
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
        }
        .history-title {
            font-size: 11.5px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }
        .history-item {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .history-item:last-child { border-bottom: none; }
        .footer-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }
        .wa-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 10px;
        }
        @media (max-width: 480px) {
            .wa-actions, .footer-actions { grid-template-columns: 1fr; flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="lock-card">
        <div class="lock-header">
            <div class="lock-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div>
                <h1>Dokumen Terkunci (Batas Cetak 1x)</h1>
                <p>{{ $formatTitle }} &bull; <strong>{{ $penjualan->no_penjualan }}</strong></p>
            </div>
        </div>

        <div class="lock-body">
            <div class="info-strip">
                <strong>{{ $documentGroup->label() }}</strong> sudah dicetak sebanyak
                <strong>{{ $groupInfo['print_count'] }} kali</strong>
                @if (!empty($groupInfo['last_printed_by']))
                    (terakhir oleh <strong>{{ $groupInfo['last_printed_by'] }}</strong> pada <strong>{{ $groupInfo['last_printed_at'] }}</strong> via {{ $groupInfo['last_format_label'] }}).
                @endif
                <br>Untuk mencegah cetak ganda, diperlukan izin cetak ulang dari Owner atau akun berizin.
            </div>

            @if (filled($errorMessage) && str_contains(strtolower($errorMessage), 'token'))
                <div class="alert-error">{{ $errorMessage }}</div>
            @endif

            @if (!empty($groupInfo['has_approved_request']))
                <div class="alert-success">
                    <strong>Izin Cetak Ulang Aktif!</strong> Disetujui oleh {{ $groupInfo['approved_by_name'] ?? 'Owner' }} (berlaku s/d {{ $groupInfo['approved_expires_at'] ?? '-' }}).
                    <div style="margin-top: 10px;">
                        <a href="{{ $targetUrl }}" class="btn btn-success">Cetak Ulang Sekarang (COPY #{{ ($groupInfo['print_count'] ?? 1) + 1 }})</a>
                    </div>
                </div>
            @endif

            <div id="requestFeedback" style="display: none;"></div>

            <div class="tabs">
                <button type="button" class="tab-btn active" id="tabBtnRequest" onclick="switchTab('request')">Ajukan Izin ke Owner</button>
                <button type="button" class="tab-btn" id="tabBtnToken" onclick="switchTab('token')">Masukkan Kode Token (OTP)</button>
            </div>

            <!-- Panel 1: Ajukan Izin Online -->
            <div class="panel active" id="panelRequest">
                @if (!empty($groupInfo['has_pending_request']))
                    <div class="alert-success" style="background: #eff6ff; border-color: #bfdbfe; color: #1e40af;">
                        <strong>Permintaan Sedang Menunggu ACC Owner.</strong><br>
                        Alasan: "{{ $groupInfo['pending_reason'] ?? '-' }}"<br>
                        <div class="wa-actions">
                            <button type="button" class="btn btn-primary" onclick="window.location.reload()">Cek Status Izin</button>
                            <a
                                href="https://wa.me/?text={{ rawurlencode("*PERMINTAAN IZIN CETAK ULANG*\nNo. Nota: {$penjualan->no_penjualan}\nDokumen: {$documentGroup->label()}\nAlasan: ".($groupInfo['pending_reason'] ?? '-')."\nLink ACC: ".route('admin.izin-cetak.index')) }}"
                                target="_blank"
                                class="btn btn-success"
                            >Kirim Pengingat WA</a>
                        </div>
                    </div>
                @endif

                <label for="reprintReason">Alasan Cetak Ulang <span style="color: #dc2626;">*</span></label>
                <div class="preset-row">
                    <button type="button" class="preset-chip" onclick="fillReason('reprintReason', 'Kertas printer habis / macet di tengah cetak')">Kertas macet / habis</button>
                    <button type="button" class="preset-chip" onclick="fillReason('reprintReason', 'Nota pelanggan rusak / hilang')">Nota hilang / rusak</button>
                    <button type="button" class="preset-chip" onclick="fillReason('reprintReason', 'Salah pilih format kertas (A4 / Thermal)')">Salah format kertas</button>
                    <button type="button" class="preset-chip" onclick="fillReason('reprintReason', 'Permintaan salinan resmi untuk arsip proyek')">Salinan arsip proyek</button>
                </div>
                <textarea id="reprintReason" rows="2" placeholder="Tuliskan alasan cetak ulang secara singkat...">{{ $groupInfo['pending_reason'] ?? '' }}</textarea>
                <button type="button" id="btnSubmitRequest" class="btn btn-primary" onclick="submitReprintRequest()">
                    Kirim Permintaan Izin ke Owner
                </button>
            </div>

            <!-- Panel 2: Masukkan Kode Token 6 Digit -->
            <div class="panel" id="panelToken">
                <form method="POST" action="{{ $targetUrl }}">
                    @csrf
                    <label for="approvalTokenInput">Kode Token 6 Digit Sekali Pakai dari Owner</label>
                    <input
                        type="text"
                        id="approvalTokenInput"
                        name="approval_token"
                        class="otp-input"
                        inputmode="numeric"
                        maxlength="7"
                        placeholder="000-000"
                        required
                    >
                    <button type="submit" class="btn btn-dark">
                        Verifikasi Kode &amp; Cetak COPY #{{ ($groupInfo['print_count'] ?? 1) + 1 }}
                    </button>
                </form>
            </div>

            @if ($canBypass)
                <div class="bypass-box">
                    <div class="bypass-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1e40af" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/></svg>
                        <span>Akses Khusus (Bypass) — Cetak Ulang Langsung</span>
                    </div>
                    <p style="font-size: 12px; color: #475569; margin-bottom: 10px;">
                        Akun Anda memiliki hak akses cetak ulang langsung. Cetakan tetap diberi stempel <strong>COPY #{{ ($groupInfo['print_count'] ?? 1) + 1 }}</strong> dan dicatat di log audit.
                    </p>
                    <form method="POST" action="{{ $targetUrl }}">
                        @csrf
                        <div class="preset-row">
                            <button type="button" class="preset-chip" onclick="fillReason('bypassReason', 'Kertas printer habis / macet')">Kertas macet</button>
                            <button type="button" class="preset-chip" onclick="fillReason('bypassReason', 'Nota pelanggan hilang / rusak')">Nota hilang</button>
                            <button type="button" class="preset-chip" onclick="fillReason('bypassReason', 'Cetak ulang resmi atas persetujuan Owner')">Keperluan arsip Owner</button>
                        </div>
                        <input
                            type="text"
                            id="bypassReason"
                            name="bypass_reason"
                            placeholder="Wajib isi alasan cetak ulang..."
                            minlength="3"
                            required
                        >
                        <button type="submit" class="btn btn-dark">
                            Cetak Ulang Langsung (COPY #{{ ($groupInfo['print_count'] ?? 1) + 1 }})
                        </button>
                    </form>
                </div>
            @endif

            @if ($recentLogs->isNotEmpty())
                <div class="history-box">
                    <div class="history-title">Riwayat Cetak Dokumen Ini</div>
                    @foreach ($recentLogs as $log)
                        <div class="history-item">
                            <div>
                                <strong>#{{ $log->print_number }} {{ $log->isCopy() ? 'COPY' : 'ASLI' }}</strong>
                                &bull; {{ $log->formatLabel() }}
                                &bull; {{ $log->printer?->name ?? 'Sistem' }}
                                @if ($log->reason)
                                    <div style="color: #64748b; font-size: 11px;">Alasan: {{ $log->reason }}</div>
                                @endif
                            </div>
                            <div style="color: #64748b; white-space: nowrap;">
                                {{ $log->printed_at?->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="footer-actions">
                <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn btn-outline">Kembali ke Detail Penjualan</a>
                @if ($canApprove)
                    <a href="{{ route('admin.izin-cetak.index') }}" class="btn btn-outline">Buka Menu Izin Cetak</a>
                @endif
            </div>
        </div>
    </div>

    <script>
        function switchTab(name) {
            document.getElementById('tabBtnRequest').classList.toggle('active', name === 'request');
            document.getElementById('tabBtnToken').classList.toggle('active', name === 'token');
            document.getElementById('panelRequest').classList.toggle('active', name === 'request');
            document.getElementById('panelToken').classList.toggle('active', name === 'token');
            if (name === 'token') {
                setTimeout(() => document.getElementById('approvalTokenInput')?.focus(), 50);
            }
        }

        function fillReason(id, text) {
            const el = document.getElementById(id);
            if (el) {
                el.value = text;
                el.focus();
            }
        }

        async function submitReprintRequest() {
            const reasonEl = document.getElementById('reprintReason');
            const btn = document.getElementById('btnSubmitRequest');
            const fb = document.getElementById('requestFeedback');
            const reason = (reasonEl.value || '').trim();

            if (reason.length < 3) {
                fb.style.display = 'block';
                fb.className = 'alert-error';
                fb.textContent = 'Alasan cetak ulang wajib diisi minimal 3 karakter.';
                reasonEl.focus();
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Mengirim permintaan...';
            fb.style.display = 'none';

            try {
                const res = await fetch(@json(route('penjualan.print.request-reprint', $penjualan)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        document_group: @json($documentGroup->value),
                        reason: reason
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Gagal mengirim permintaan.');
                }

                fb.style.display = 'block';
                fb.className = 'alert-success';
                fb.innerHTML = `
                    <strong>Permintaan Terkirim ke Owner!</strong><br>
                    Setelah Owner klik Setujui di HP-nya, klik tombol <b>Cek Status Izin</b> di bawah atau kirim pengingat via WhatsApp.
                    <div class="wa-actions">
                        <button type="button" class="btn btn-primary" onclick="window.location.reload()">Cek Status Izin</button>
                        <a href="${data.wa_url}" target="_blank" class="btn btn-success">Kirim Info ke WA Owner</a>
                    </div>
                `;
            } catch (err) {
                fb.style.display = 'block';
                fb.className = 'alert-error';
                fb.textContent = err.message || 'Terjadi kesalahan saat mengirim permintaan.';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Kirim Permintaan Izin ke Owner';
            }
        }
    </script>
</body>
</html>

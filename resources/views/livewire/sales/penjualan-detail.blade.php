<div>
    @php
        $isBatal = $penjualan->isDibatalkan();
    @endphp

    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($isBatal)
        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-start gap-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-3 text-danger mt-1"></i>
            <div>
                <h5 class="fw-bold mb-1">FAKTUR INI TELAH DIBATALKAN (VOID)</h5>
                <p class="mb-1">
                    Nota ini dibatalkan pada <strong>{{ $penjualan->dibatalkan_at?->format('d/m/Y H:i') ?? '-' }}</strong>
                    oleh <strong>{{ $penjualan->dibatalkanBy->name ?? 'User' }}</strong>.
                </p>
                <div class="p-2 bg-white rounded border border-danger-subtle text-danger small">
                    <strong>Alasan Pembatalan:</strong> {{ $penjualan->alasan_batal ?: 'Tidak ada alasan yang dicantumkan.' }}
                </div>
                <small class="text-muted mt-1 d-block">
                    * Seluruh stok produk telah dikembalikan ke gudang dan alokasi pembayaran telah dibalikkan.
                </small>
            </div>
        </div>
    @endif

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h4 class="fw-bold mb-0 {{ $isBatal ? 'text-decoration-line-through text-danger' : '' }}">
                    Faktur Penjualan {{ $penjualan->no_penjualan }}
                </h4>
                @if ($isBatal)
                    <span class="badge bg-danger">
                        <i class="bi bi-x-circle me-1"></i>DIBATALKAN
                    </span>
                @else
                    <span class="badge {{ $penjualan->status_pembayaran->badgeClass() }}">
                        <i class="bi bi-wallet2 me-1"></i>{{ $penjualan->status_pembayaran->label() }}
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary border">
                        <i class="bi bi-credit-card me-1"></i>{{ $penjualan->getMetodeLabel() }}
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Dicatat pada {{ $penjualan->created_at->format('d/m/Y H:i') }} oleh {{ $penjualan->user->name ?? ($penjualan->creator->name ?? 'Sistem') }}
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap w-100 w-md-auto">
            <a href="{{ route('penjualan.index') }}" class="btn btn-sm btn-outline-secondary flex-fill flex-md-grow-0">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            @can('create_sales')
                <a href="{{ route('penjualan.create', ['duplicate_id' => $penjualan->id]) }}" class="btn btn-sm btn-outline-info shadow-sm flex-fill flex-md-grow-0">
                    <i class="bi bi-copy me-1"></i>Duplikat
                </a>
            @endcan
            @if (! $isBatal)
                @can('create_customer_returns')
                    <a href="{{ route('retur-pelanggan.create', ['penjualan_id' => $penjualan->id]) }}" class="btn btn-sm btn-outline-warning text-dark shadow-sm flex-fill flex-md-grow-0 text-nowrap">
                        <i class="bi bi-arrow-return-left me-1"></i>Proses Retur
                    </a>
                @endcan
                <div
                    class="btn-group btn-group-sm flex-fill flex-md-grow-0"
                    x-data="{
                        open: false,
                        busy: false,
                        summary: @js($printSummary),
                        reprintModalOpen: false,
                        reprintTab: 'request',
                        reprintMode: 'nota',
                        reprintUrl: '',
                        reprintFallbackUrl: '',
                        reprintMessage: '',
                        reprintError: '',
                        reprintSuccess: '',
                        reprintWaUrl: '',
                        reprintReason: '',
                        reprintToken: '',
                        bypassReason: '',
                        submittingReprint: false,
                        csrf() {
                            return document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content || '';
                        },
                        async printRawBt(group, url, fallbackUrl, extra = {}) {
                            this.open = false;
                            const isAndroid = typeof window.isAndroidDevice === 'function'
                                ? window.isAndroidDevice()
                                : /Android/i.test(navigator.userAgent || '');
                            if (!isAndroid && !extra.approval_token && !extra.bypass_reason) {
                                window.open(fallbackUrl, '_blank');
                                return;
                            }
                            this.busy = true;
                            this.reprintError = '';
                            try {
                                const w = localStorage.getItem('ngp_thermal_width') === '58mm' ? 58 : 80;
                                const res = await fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    },
                                    credentials: 'same-origin',
                                    body: JSON.stringify({ width: w, ...extra })
                                });
                                const data = await res.json();
                                if (data.summary) {
                                    this.summary = data.summary;
                                }
                                if (res.status === 423 || data.locked) {
                                    this.reprintMode = data.document_group || group;
                                    this.reprintUrl = url;
                                    this.reprintFallbackUrl = fallbackUrl;
                                    this.reprintMessage = data.message || 'Dokumen sudah pernah dicetak dan memerlukan izin Owner.';
                                    this.reprintError = extra.approval_token ? (data.message || 'Kode token tidak valid.') : '';
                                    this.reprintSuccess = '';
                                    this.reprintWaUrl = '';
                                    this.reprintModalOpen = true;
                                    return;
                                }
                                if (!res.ok) throw new Error(data.message || 'HTTP ' + res.status);
                                this.reprintModalOpen = false;
                                this.reprintToken = '';
                                this.bypassReason = '';
                                if (isAndroid) {
                                    if (typeof window.triggerRawBtPrint === 'function') {
                                        window.triggerRawBtPrint(data);
                                    } else {
                                        window.location.href = data.intent_url || data.direct_url;
                                    }
                                }
                                $wire.$refresh();
                            } catch (e) {
                                if (!isAndroid) {
                                    window.open(fallbackUrl, '_blank');
                                } else {
                                    this.reprintError = e.message || 'Gagal menghubungi layanan cetak thermal.';
                                }
                            } finally {
                                this.busy = false;
                            }
                        },
                        async submitOnlineRequest() {
                            const reason = (this.reprintReason || '').trim();
                            if (reason.length < 3) {
                                this.reprintError = 'Alasan cetak ulang wajib diisi minimal 3 karakter.';
                                return;
                            }
                            this.submittingReprint = true;
                            this.reprintError = '';
                            try {
                                const res = await fetch('{{ route('penjualan.print.request-reprint', $penjualan) }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    },
                                    credentials: 'same-origin',
                                    body: JSON.stringify({
                                        document_group: this.reprintMode,
                                        reason: reason
                                    })
                                });
                                const data = await res.json();
                                if (!res.ok) throw new Error(data.message || 'Gagal mengajukan izin.');
                                if (data.summary) this.summary = data.summary;
                                this.reprintSuccess = data.message || 'Permintaan izin telah dikirim ke Owner.';
                                this.reprintWaUrl = data.wa_url || '';
                                $wire.$refresh();
                            } catch (e) {
                                this.reprintError = e.message || 'Gagal mengirim permintaan.';
                            } finally {
                                this.submittingReprint = false;
                            }
                        },
                        async submitTokenPrint() {
                            const token = (this.reprintToken || '').replace(/\D+/g, '');
                            if (token.length < 6) {
                                this.reprintError = 'Masukkan kode token 6 digit dari Owner.';
                                return;
                            }
                            await this.printRawBt(this.reprintMode, this.reprintUrl, this.reprintFallbackUrl, { approval_token: token });
                        },
                        async submitBypassPrint() {
                            const reason = (this.bypassReason || '').trim();
                            if (reason.length < 3) {
                                this.reprintError = 'Alasan cetak ulang wajib diisi minimal 3 karakter.';
                                return;
                            }
                            await this.printRawBt(this.reprintMode, this.reprintUrl, this.reprintFallbackUrl, { bypass_reason: reason });
                        }
                    }"
                    @click.outside="open = false"
                >
                    <button
                        type="button"
                        @click="printRawBt('nota', '{{ route('penjualan.print.thermal.rawbt', $penjualan) }}', '{{ route('penjualan.print.thermal', $penjualan) }}')"
                        :disabled="busy"
                        class="btn btn-dark shadow-sm"
                        title="Cetak Langsung Struk Thermal 80mm"
                    >
                        <i class="bi me-1" :class="summary.nota.locked && !summary.nota.has_approved_request ? 'bi-lock-fill text-warning' : 'bi-printer-fill'"></i>
                        <span>Struk Kasir</span>
                        <template x-if="summary.nota.has_approved_request">
                            <span class="badge bg-success ms-1">ACC</span>
                        </template>
                        <template x-if="summary.nota.locked && !summary.nota.has_approved_request">
                            <span class="badge bg-warning text-dark ms-1" x-text="summary.nota.print_count + 'x'"></span>
                        </template>
                    </button>
                    <button
                        type="button"
                        @click="open = !open"
                        class="btn btn-dark dropdown-toggle dropdown-toggle-split shadow-sm"
                        aria-expanded="false"
                        title="Opsi Cetak Thermal Lainnya"
                    >
                        <span class="visually-hidden">Opsi Cetak</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" :class="open ? 'show' : ''" style="min-width: 265px;">
                        <li class="dropdown-header small text-uppercase fw-bold text-muted">Thermal 80mm (RawBT)</li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2" @click="printRawBt('nota', '{{ route('penjualan.print.thermal.rawbt', $penjualan) }}', '{{ route('penjualan.print.thermal', $penjualan) }}')">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-receipt-cutoff text-dark"></i>
                                    <span>Cetak Struk Kasir</span>
                                </span>
                                <template x-if="summary.nota.locked">
                                    <span class="badge" :class="summary.nota.has_approved_request ? 'bg-success' : 'bg-warning-subtle text-warning-emphasis'" x-text="summary.nota.has_approved_request ? 'Izin Aktif' : 'Terkunci'"></span>
                                </template>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2" @click="printRawBt('paket', '{{ route('penjualan.print.thermal-paket.rawbt', $penjualan) }}', '{{ route('penjualan.print.thermal', $penjualan) }}')">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-files text-success"></i>
                                    <span>Struk + 2x SJ (3 Lembar)</span>
                                </span>
                                <template x-if="summary.paket.locked">
                                    <span class="badge" :class="summary.paket.can_print_now ? 'bg-success' : 'bg-warning-subtle text-warning-emphasis'" x-text="summary.paket.can_print_now ? 'Izin Aktif' : 'Terkunci'"></span>
                                </template>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2" @click="printRawBt('surat_jalan', '{{ route('penjualan.print.surat-jalan.rawbt', $penjualan) }}', '{{ route('penjualan.print.surat-jalan-thermal', $penjualan) }}')">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-truck text-secondary"></i>
                                    <span>Surat Jalan Thermal</span>
                                </span>
                                <template x-if="summary.surat_jalan.locked">
                                    <span class="badge" :class="summary.surat_jalan.has_approved_request ? 'bg-success' : 'bg-warning-subtle text-warning-emphasis'" x-text="summary.surat_jalan.has_approved_request ? 'Izin Aktif' : 'Terkunci'"></span>
                                </template>
                            </button>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a href="{{ route('penjualan.print.thermal', $penjualan) }}" target="_blank" class="dropdown-item d-flex align-items-center gap-2 py-2">
                                <i class="bi bi-eye text-muted"></i>
                                <span>Preview Struk di Browser</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.print.surat-jalan-thermal', $penjualan) }}" target="_blank" class="dropdown-item d-flex align-items-center gap-2 py-2">
                                <i class="bi bi-file-earmark-check text-muted"></i>
                                <span>Preview Surat Jalan Thermal</span>
                            </a>
                        </li>
                    </ul>

                    <!-- Modal Izin Cetak Ulang (RawBT Locked) -->
                    <template x-if="reprintModalOpen">
                        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.58); z-index: 1080;" role="dialog">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4 text-start">
                                    <div class="modal-header bg-dark text-white rounded-top-4">
                                        <div>
                                            <h6 class="modal-title fw-bold mb-0">
                                                <i class="bi bi-lock-fill text-warning me-2"></i>Dokumen Terkunci (Batas 1x Cetak)
                                            </h6>
                                            <div class="small text-white-50">{{ $penjualan->no_penjualan }}</div>
                                        </div>
                                        <button type="button" class="btn-close btn-close-white" @click="reprintModalOpen = false"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="alert alert-warning py-2 px-3 small mb-3" x-text="reprintMessage"></div>

                                        <template x-if="reprintError">
                                            <div class="alert alert-danger py-2 px-3 small mb-3" x-text="reprintError"></div>
                                        </template>

                                        <template x-if="reprintSuccess">
                                            <div class="alert alert-success py-2 px-3 small mb-3">
                                                <div class="fw-bold mb-2" x-text="reprintSuccess"></div>
                                                <div class="d-flex gap-2">
                                                    <a :href="reprintWaUrl" target="_blank" class="btn btn-sm btn-success flex-fill">
                                                        <i class="bi bi-whatsapp me-1"></i>Kirim Info ke WA Owner
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-success" @click="printRawBt(reprintMode, reprintUrl, reprintFallbackUrl)">
                                                        Cek &amp; Cetak
                                                    </button>
                                                </div>
                                            </div>
                                        </template>

                                        <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-3">
                                            <li class="nav-item">
                                                <button type="button" class="nav-link py-1 small fw-semibold" :class="reprintTab === 'request' ? 'active' : 'text-dark'" @click="reprintTab = 'request'; reprintError = ''">
                                                    Ajukan Izin Owner
                                                </button>
                                            </li>
                                            <li class="nav-item">
                                                <button type="button" class="nav-link py-1 small fw-semibold" :class="reprintTab === 'token' ? 'active' : 'text-dark'" @click="reprintTab = 'token'; reprintError = ''">
                                                    Kode Token 6 Digit
                                                </button>
                                            </li>
                                        </ul>

                                        <template x-if="reprintTab === 'request'">
                                            <div>
                                                <label class="form-label small fw-bold">Alasan Cetak Ulang <span class="text-danger">*</span></label>
                                                <div class="d-flex flex-wrap gap-1 mb-2">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="reprintReason = 'Kertas thermal habis / macet di tengah cetak'">Kertas macet</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="reprintReason = 'Nota pelanggan rusak / hilang'">Nota hilang</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="reprintReason = 'Salah pilih format kertas (A4 / Thermal)'">Salah format</button>
                                                </div>
                                                <textarea x-model="reprintReason" rows="2" class="form-control form-control-sm mb-3" placeholder="Tuliskan alasan singkat..."></textarea>
                                                <button type="button" class="btn btn-primary btn-sm w-100 fw-semibold" :disabled="submittingReprint" @click="submitOnlineRequest()">
                                                    <i class="bi bi-send me-1"></i>Kirim Permintaan Izin ke Owner
                                                </button>
                                            </div>
                                        </template>

                                        <template x-if="reprintTab === 'token'">
                                            <div>
                                                <label class="form-label small fw-bold">Kode Token 6 Digit Sekali Pakai dari Owner</label>
                                                <input
                                                    type="text"
                                                    x-model="reprintToken"
                                                    inputmode="numeric"
                                                    maxlength="7"
                                                    class="form-control text-center fw-bold font-monospace fs-4 mb-3"
                                                    style="letter-spacing: 0.3em;"
                                                    placeholder="000-000"
                                                >
                                                <button type="button" class="btn btn-dark btn-sm w-100 fw-semibold" :disabled="busy" @click="submitTokenPrint()">
                                                    <i class="bi bi-printer-fill me-1"></i>Verifikasi Kode &amp; Cetak COPY
                                                </button>
                                            </div>
                                        </template>

                                        @can('bypass_print_limit')
                                            <div class="border-top mt-3 pt-3">
                                                <div class="small fw-bold text-dark mb-1">
                                                    <i class="bi bi-shield-fill-check text-primary me-1"></i>Akses Khusus (Bypass) — Cetak Ulang Langsung
                                                </div>
                                                <div class="d-flex flex-wrap gap-1 mb-2">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="bypassReason = 'Kertas thermal habis / macet'">Kertas macet</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="bypassReason = 'Nota pelanggan hilang / rusak'">Nota hilang</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;" @click="bypassReason = 'Cetak ulang resmi atas persetujuan Owner'">Arsip Owner</button>
                                                </div>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" x-model="bypassReason" class="form-control" placeholder="Wajib isi alasan cetak ulang...">
                                                    <button type="button" class="btn btn-dark fw-semibold" :disabled="busy" @click="submitBypassPrint()">
                                                        Cetak COPY
                                                    </button>
                                                </div>
                                            </div>
                                        @endcan
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                <a href="{{ route('penjualan.print.faktur', $penjualan) }}" target="_blank" class="btn btn-sm {{ $printSummary['nota']['locked'] && ! $printSummary['nota']['has_approved_request'] ? 'btn-outline-primary' : 'btn-primary' }} shadow-sm flex-fill flex-md-grow-0">
                    <i class="bi {{ $printSummary['nota']['locked'] && ! $printSummary['nota']['has_approved_request'] ? 'bi-lock-fill text-warning' : 'bi-file-earmark-text' }} me-1"></i>Faktur A4
                    @if ($printSummary['nota']['has_approved_request'])
                        <span class="badge bg-success ms-1">ACC</span>
                    @elseif ($printSummary['nota']['locked'])
                        <span class="badge bg-warning text-dark ms-1">{{ $printSummary['nota']['print_count'] }}x</span>
                    @endif
                </a>
                <a href="{{ route('penjualan.print.surat-jalan', $penjualan) }}" target="_blank" class="btn btn-sm {{ $printSummary['surat_jalan']['locked'] && ! $printSummary['surat_jalan']['has_approved_request'] ? 'btn-outline-success' : 'btn-success' }} shadow-sm flex-fill flex-md-grow-0">
                    <i class="bi {{ $printSummary['surat_jalan']['locked'] && ! $printSummary['surat_jalan']['has_approved_request'] ? 'bi-lock-fill text-warning' : 'bi-clipboard2-check' }} me-1"></i>Surat Jalan A4
                    @if ($printSummary['surat_jalan']['has_approved_request'])
                        <span class="badge bg-success ms-1">ACC</span>
                    @elseif ($printSummary['surat_jalan']['locked'])
                        <span class="badge bg-warning text-dark ms-1">{{ $printSummary['surat_jalan']['print_count'] }}x</span>
                    @endif
                </a>
                @can('cancel_sales')
                    <button type="button" wire:click="openCancelModal" class="btn btn-sm btn-outline-danger shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-x-circle me-1"></i>Batalkan Nota
                    </button>
                @endcan
            @endif
        </div>
    </div>

    <!-- Summary Info Cards -->
    <div class="row g-2 g-md-4 mb-3 mb-md-4">
        <!-- Customer Information -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="p-2 bg-primary-subtle text-primary rounded me-3">
                            <i class="bi bi-person-badge fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Pelanggan</span>
                            <h6 class="fw-bold mb-0">{{ $penjualan->pelanggan->nama ?? '-' }}</h6>
                        </div>
                    </div>
                    <ul class="list-unstyled mb-0 small text-muted">
                        <li class="mb-1"><i class="bi bi-telephone me-2"></i>{{ $penjualan->pelanggan->kontak ?? 'Tidak ada kontak' }}</li>
                        <li><i class="bi bi-tag me-2"></i>Tipe: <span class="badge bg-light text-dark border">{{ $penjualan->pelanggan->tipe->label() ?? 'Umum' }}</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Transaction & Warehouse Details -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="p-2 bg-info-subtle text-info rounded me-3">
                            <i class="bi bi-building fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Gudang Sumber</span>
                            <h6 class="fw-bold mb-0">{{ $penjualan->gudang->nama_gudang ?? '-' }}</h6>
                        </div>
                    </div>
                    <ul class="list-unstyled mb-0 small text-muted">
                        <li class="mb-1">
                            <span class="fw-semibold">Tanggal & Waktu:</span>
                            <span class="ms-1">{{ $penjualan->tanggal->format('d/m/Y') }}</span>
                            @if ($penjualan->created_at)
                                <span class="badge bg-light text-secondary border font-monospace ms-1">{{ $penjualan->created_at->format('H:i') }} WIB</span>
                            @endif
                        </li>
                        <li>
                            <span class="fw-semibold">Catatan:</span>
                            <span class="ms-1">{{ $penjualan->keterangan ?: 'Tidak ada catatan' }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="col-md-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100 bg-primary text-white">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <span class="text-white-50 small text-uppercase tracking-wider">Total Nilai Faktur</span>
                        <h3 class="fw-bold mb-0 mt-1">
                            Rp {{ number_format((float) $penjualan->total_akhir, 2, ',', '.') }}
                        </h3>
                    </div>
                    <div class="mt-3 pt-3 border-top border-white-50 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Metode:</span>
                            <span class="fw-bold">{{ $penjualan->getMetodeLabel() }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Total Dibayar:</span>
                            <span class="fw-bold">Rp {{ number_format((float) $penjualan->total_dibayar, 2, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Sisa Piutang:</span>
                            <span class="fw-bold">Rp {{ number_format((float) $penjualan->sisa_piutang, 2, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($penjualan->nama_sopir || $penjualan->plat_nomor || $penjualan->alamat_pengiriman)
            <div class="col-12">
                <div class="card border-0 shadow-sm bg-light-subtle">
                    <div class="card-body py-2.5 px-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-truck me-1"></i>Ekspedisi & Pengiriman
                                </span>
                                <div class="small">
                                    <span class="text-muted">Sopir / Armada:</span>
                                    <strong class="text-dark ms-1">{{ $penjualan->nama_sopir ?: '-' }}</strong>
                                    @if ($penjualan->plat_nomor)
                                        <span class="badge bg-light text-dark border ms-1 font-monospace">{{ $penjualan->plat_nomor }}</span>
                                    @endif
                                </div>
                            </div>
                            @if ($penjualan->alamat_pengiriman)
                                <div class="small">
                                    <span class="text-muted"><i class="bi bi-geo-alt me-1 text-danger"></i>Tujuan Kirim:</span>
                                    <strong class="text-dark ms-1">{{ $penjualan->alamat_pengiriman }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Line Items Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0 text-primary">
                <i class="bi bi-list-check me-1"></i> Rincian Barang Penjualan
            </h6>
        </div>
        <div class="card-body p-0">
            @php $totalFisik = 0; @endphp
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                @foreach ($penjualan->details as $index => $detail)
                    @php
                        $totalFisik += (float) $detail->jumlah;
                    @endphp
                    <div class="p-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark" style="font-size: 0.92rem; line-height: 1.3;">
                                <span class="badge bg-light text-secondary border me-1">#{{ $index + 1 }}</span>
                                {{ $detail->produk->nama ?? '-' }}
                            </div>
                        </div>

                        <div class="d-flex align-items-center flex-wrap gap-1 mb-2" style="font-size: 0.74rem;">
                            <span class="badge bg-light text-secondary border font-monospace">{{ $detail->produk->kode_katalog ?? 'Tanpa SKU' }}</span>
                            <span class="badge bg-light text-dark border">{{ $detail->produk->kategori->nama_kategori ?? '-' }}</span>
                            @if ($detail->produk?->merek)
                                <span class="badge bg-secondary-subtle text-secondary">{{ $detail->produk->merek->nama_merek }}</span>
                            @endif
                            @if ($detail->gudang && $detail->gudang->id !== $penjualan->gudang_id)
                                <span class="badge bg-primary-subtle text-primary border">
                                    <i class="bi bi-building me-1"></i>Ambil dari: {{ $detail->gudang->nama_gudang }}
                                </span>
                            @endif
                        </div>

                        @if ($konversi = $detail->getDeskripsiKemasan())
                            <div class="mb-2">
                                <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.72rem;">
                                    <i class="bi bi-box-seam me-1"></i>{{ $konversi }}
                                </span>
                            </div>
                        @endif

                        @if ($detail->pemenuhanBeliLewat)
                            @php $bl = $detail->pemenuhanBeliLewat; @endphp
                            <div class="alert alert-{{ $bl->isMenunggu() ? 'warning' : ($bl->isTerpenuhi() ? 'success' : 'secondary') }} py-1 px-2 mb-2 small" style="font-size: 0.74rem;">
                                <div class="fw-bold">
                                    <i class="bi bi-truck me-1"></i>Beli Lewat ({{ $bl->status->label() }})
                                </div>
                                <div>
                                    Gudang: <strong>{{ $bl->getGudangBreakdownText() }}</strong> &bull;
                                    Supplier{{ $bl->supplier ? ' ('.$bl->supplier->nama_supplier.')' : '' }}: <strong>{{ $bl->getSupplierBreakdownText() }}</strong>
                                </div>
                                @if ($bl->isTerpenuhi() && $bl->pembelian)
                                    <div class="mt-1">
                                        Ref Pembelian:
                                        <a href="{{ route('pembelian.show', $bl->pembelian->id) }}" class="fw-bold text-decoration-none">
                                            {{ $bl->pembelian->no_pembelian }}
                                        </a>
                                    </div>
                                @elseif ($bl->isMenunggu())
                                    @can('create_purchases')
                                        <div class="mt-1">
                                            <a href="{{ route('pembelian.create', ['beli_lewat' => $bl->id]) }}" class="btn btn-warning btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                <i class="bi bi-cart-plus me-1"></i>Catat Pembelian
                                            </a>
                                        </div>
                                    @endcan
                                @endif
                            </div>
                        @endif

                        <div class="p-2 rounded-3 bg-light border d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small">
                                <div class="fw-bold text-dark font-monospace">
                                    {{ number_format((float) $detail->jumlah, 2, ',', '.') }} {{ $detail->produk->satuan->label() ?? '' }}
                                    <span class="text-muted fw-normal">&times;</span>
                                    Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}
                                </div>
                                @if ($detail->isHargaDiubah())
                                    @php $selisihHarga = (float) $detail->harga_satuan - (float) $detail->harga_normal; @endphp
                                    <div class="mt-0.5">
                                        <span class="text-muted text-decoration-line-through me-1" style="font-size: 0.72rem;">
                                            Rp {{ number_format((float) $detail->harga_normal, 0, ',', '.') }}
                                        </span>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">
                                            Harga diubah ({{ $selisihHarga > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihHarga), 0, ',', '.') }})
                                        </span>
                                    </div>
                                @endif
                                @if ($detail->nilai_diskon > 0)
                                    <div class="text-danger small" style="font-size: 0.74rem;">
                                        Diskon:
                                        @if ($detail->jenis_diskon?->value === 'persentase')
                                            -{{ number_format((float) $detail->nilai_diskon, 1, ',', '.') }}%
                                        @else
                                            -Rp {{ number_format((float) $detail->nilai_diskon, 0, ',', '.') }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="text-end ms-auto">
                                <span class="text-muted d-block" style="font-size: 0.68rem;">Subtotal</span>
                                <span class="fw-bold text-primary font-monospace fs-6">
                                    Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Mobile Footer Summary -->
                <div class="p-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted fw-semibold">Total Fisik Muatan:</span>
                        <span class="fw-bold font-monospace text-dark">{{ number_format($totalFisik, 2, ',', '.') }} unit</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small mb-2">
                        <span class="text-muted fw-semibold">Biaya Ongkir:</span>
                        <span class="fw-bold font-monospace text-dark">Rp {{ number_format((float) $penjualan->biaya_ongkir, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold text-dark">Grand Total Penjualan:</span>
                        <span class="fw-bold fs-5 text-primary font-monospace">Rp {{ number_format((float) $penjualan->total_akhir, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Desktop Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 50px;">#</th>
                            <th>Produk & SKU</th>
                            <th>Kategori & Merek</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Diskon</th>
                            <th class="text-end pe-4">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $totalFisik = 0; @endphp
                        @foreach ($penjualan->details as $index => $detail)
                            @php $totalFisik += (float) $detail->jumlah; @endphp
                            <tr>
                                <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $detail->produk->nama ?? '-' }}</div>
                                    @if ($konversi = $detail->getDeskripsiKemasan())
                                        <div class="mt-1">
                                            <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.72rem;" title="Rincian Fisik Kemasan">
                                                <i class="bi bi-box-seam me-1"></i>{{ $konversi }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                        <small class="text-muted font-monospace me-1">{{ $detail->produk->kode_katalog ?? 'Tanpa SKU' }}</small>
                                        @if ($detail->gudang && $detail->gudang->id !== $penjualan->gudang_id)
                                            <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.7rem;">
                                                <i class="bi bi-building me-1"></i>Ambil dari: {{ $detail->gudang->nama_gudang }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($detail->pemenuhanBeliLewat)
                                        @php $bl = $detail->pemenuhanBeliLewat; @endphp
                                        <div class="mt-2 p-2 rounded-2 border border-{{ $bl->isMenunggu() ? 'warning' : ($bl->isTerpenuhi() ? 'success' : 'secondary') }} bg-{{ $bl->isMenunggu() ? 'warning' : ($bl->isTerpenuhi() ? 'success' : 'secondary') }}-subtle bg-opacity-25 small" style="font-size: 0.75rem;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                <span class="fw-bold text-dark">
                                                    <i class="bi bi-truck me-1 text-{{ $bl->isMenunggu() ? 'warning' : ($bl->isTerpenuhi() ? 'success' : 'secondary') }}"></i>
                                                    Beli Lewat
                                                </span>
                                                <span class="badge bg-{{ $bl->status->badgeColor() }}{{ $bl->isMenunggu() ? ' text-dark' : '' }}" style="font-size: 0.66rem;">
                                                    {{ $bl->status->label() }}
                                                </span>
                                            </div>
                                            <div class="mt-1 text-dark">
                                                Gudang: <strong>{{ $bl->getGudangBreakdownText() }}</strong>
                                                &bull;
                                                Ambil Supplier{{ $bl->supplier ? ' ('.$bl->supplier->nama_supplier.')' : '' }}:
                                                <strong class="text-primary">{{ $bl->getSupplierBreakdownText() }}</strong>
                                            </div>
                                            @if ($bl->isTerpenuhi() && $bl->pembelian)
                                                <div class="mt-1">
                                                    <i class="bi bi-link-45deg me-1"></i>Tercatat di Pembelian:
                                                    <a href="{{ route('pembelian.show', $bl->pembelian->id) }}" class="fw-bold text-decoration-none">
                                                        {{ $bl->pembelian->no_pembelian }}
                                                    </a>
                                                </div>
                                            @elseif ($bl->isMenunggu())
                                                @can('create_purchases')
                                                    <div class="mt-1">
                                                        <a href="{{ route('pembelian.create', ['beli_lewat' => $bl->id]) }}" class="btn btn-warning btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                            <i class="bi bi-cart-plus me-1"></i>Catat Pembelian Sekarang
                                                        </a>
                                                    </div>
                                                @endcan
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border me-1">
                                        {{ $detail->produk->kategori->nama_kategori ?? '-' }}
                                    </span>
                                    <small class="text-muted">{{ $detail->produk->merek->nama_merek ?? '-' }}</small>
                                </td>
                                <td class="text-end fw-bold">
                                    {{ number_format((float) $detail->jumlah, 2, ',', '.') }}
                                    <span class="text-muted fw-normal small">{{ $detail->produk->satuan->label() ?? '' }}</span>
                                </td>
                                <td class="text-end">
                                    Rp {{ number_format((float) $detail->harga_satuan, 2, ',', '.') }}
                                    @if ($detail->isHargaDiubah())
                                        @php $selisihHarga = (float) $detail->harga_satuan - (float) $detail->harga_normal; @endphp
                                        <div class="text-muted text-decoration-line-through" style="font-size: 0.75rem;">
                                            Rp {{ number_format((float) $detail->harga_normal, 2, ',', '.') }}
                                        </div>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;" title="Harga normal sistem: Rp {{ number_format((float) $detail->harga_normal, 0, ',', '.') }}">
                                            <i class="bi bi-pencil-square me-1"></i>Harga diubah
                                            ({{ $selisihHarga > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihHarga), 0, ',', '.') }})
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($detail->nilai_diskon > 0)
                                        <span class="text-danger">
                                            @if ($detail->jenis_diskon?->value === 'persentase')
                                                {{ number_format((float) $detail->nilai_diskon, 2, ',', '.') }}%
                                            @else
                                                Rp {{ number_format((float) $detail->nilai_diskon, 2, ',', '.') }}
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4 fw-bold text-primary">
                                    Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="3" class="text-end fw-bold text-muted">Total Fisik Muatan:</td>
                            <td class="text-end fw-bolder font-monospace text-dark">
                                {{ number_format($totalFisik, 2, ',', '.') }} unit
                            </td>
                            <td colspan="2" class="text-end fw-bold">Biaya Ongkir:</td>
                            <td class="text-end pe-4 fw-bold">
                                Rp {{ number_format((float) $penjualan->biaya_ongkir, 2, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end fw-bold fs-6">Grand Total Penjualan:</td>
                            <td class="text-end pe-4 fw-bold fs-6 text-primary">
                                Rp {{ number_format((float) $penjualan->total_akhir, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Card Status & Riwayat Cetak Dokumen -->
    @if (! $isBatal)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock text-primary"></i>
                    <h6 class="fw-bold mb-0">Status Kunci &amp; Riwayat Cetak Dokumen</h6>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge {{ $printSummary['nota']['locked'] ? ($printSummary['nota']['has_approved_request'] ? 'bg-success' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle') : 'bg-light text-secondary border' }}">
                        Faktur/Struk:
                        @if (! $printSummary['nota']['locked'])
                            Belum Dicetak (0/1)
                        @elseif ($printSummary['nota']['has_approved_request'])
                            Izin Aktif (Sudah {{ $printSummary['nota']['print_count'] }}x)
                        @elseif ($printSummary['nota']['has_pending_request'])
                            Menunggu ACC ({{ $printSummary['nota']['print_count'] }}x)
                        @else
                            Terkunci ({{ $printSummary['nota']['print_count'] }}x)
                        @endif
                    </span>
                    <span class="badge {{ $printSummary['surat_jalan']['locked'] ? ($printSummary['surat_jalan']['has_approved_request'] ? 'bg-success' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle') : 'bg-light text-secondary border' }}">
                        Surat Jalan:
                        @if (! $printSummary['surat_jalan']['locked'])
                            Belum Dicetak (0/1)
                        @elseif ($printSummary['surat_jalan']['has_approved_request'])
                            Izin Aktif (Sudah {{ $printSummary['surat_jalan']['print_count'] }}x)
                        @elseif ($printSummary['surat_jalan']['has_pending_request'])
                            Menunggu ACC ({{ $printSummary['surat_jalan']['print_count'] }}x)
                        @else
                            Terkunci ({{ $printSummary['surat_jalan']['print_count'] }}x)
                        @endif
                    </span>
                    @can('approve_reprint_requests')
                        <button type="button" wire:click="openTokenModal('nota')" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-key-fill me-1"></i>Buat Token 6 Digit
                        </button>
                    @endcan
                </div>
            </div>
            <div class="card-body p-0">
                @if ($activeTokens->isNotEmpty())
                    <div class="p-3 bg-success-subtle border-bottom">
                        <div class="small fw-bold text-success mb-2">
                            <i class="bi bi-key-fill me-1"></i>Kode Token Cetak Ulang Aktif (Sekali Pakai):
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($activeTokens as $tok)
                                <div class="bg-white rounded-3 border border-success-subtle px-3 py-2 d-flex align-items-center gap-2 shadow-sm" x-data="{ copied: false }">
                                    <span class="badge {{ $tok->document_group->badgeClass() }}">{{ $tok->document_group->shortLabel() }}</span>
                                    <span class="fw-bold font-monospace fs-6 text-dark" style="letter-spacing: 0.14em;">{{ $tok->formattedToken() }}</span>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary py-0 px-2"
                                        title="Salin kode"
                                        @click="navigator.clipboard?.writeText('{{ $tok->approval_token }}'); copied = true; setTimeout(() => copied = false, 1500);"
                                    >
                                        <i class="bi" :class="copied ? 'bi-check-lg text-success' : 'bi-clipboard'"></i>
                                    </button>
                                    <a
                                        href="https://wa.me/?text={{ rawurlencode("*KODE TOKEN CETAK ULANG*\nNo. Nota: {$penjualan->no_penjualan}\nDokumen: {$tok->document_group->label()}\nKode (1x Pakai): {$tok->formattedToken()}\nBerlaku s/d: ".($tok->expires_at?->format('d/m/Y H:i') ?? '-')) }}"
                                        target="_blank"
                                        class="btn btn-sm btn-success py-0 px-2"
                                        title="Kirim kode ke kasir via WA"
                                    >
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($printLogs->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="ps-3">Cetakan</th>
                                    <th>Dokumen &amp; Format</th>
                                    <th>Dicetak Oleh</th>
                                    <th>Otorisasi &amp; Alasan</th>
                                    <th class="text-end pe-3">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach ($printLogs as $log)
                                    <tr>
                                        <td class="ps-3">
                                            @if ($log->isCopy())
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">COPY #{{ $log->print_number }}</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">ASLI #1</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $log->formatLabel() }}</span>
                                        </td>
                                        <td>{{ $log->printer?->name ?? 'Sistem' }}</td>
                                        <td>
                                            <span class="text-dark">{{ $log->authorizationLabel() }}</span>
                                            @if ($log->approver)
                                                <span class="text-muted">({{ $log->approver->name }})</span>
                                            @endif
                                            @if ($log->reason)
                                                <div class="text-muted" style="font-size: 0.76rem;">Alasan: {{ $log->reason }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 font-monospace text-muted">
                                            {{ $log->printed_at?->format('d/m/Y H:i') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-3 text-center text-muted small">
                        Belum ada dokumen yang dicetak untuk transaksi ini. Cetakan ke-1 untuk Faktur/Struk dan Surat Jalan dapat langsung dilakukan.
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Modal Buat Token Cepat (Khusus Owner / Approver) -->
    @if ($isTokenModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.55);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-key-fill text-primary me-2"></i>Terbitkan Kode Token Cetak Ulang
                        </h6>
                        <button type="button" wire:click="closeTokenModal" class="btn-close"></button>
                    </div>
                    <div class="modal-body p-4">
                        @if ($generatedTokenCode)
                            <div class="alert alert-success text-center mb-3">
                                <div class="small fw-semibold mb-1">Kode Token 1x Pakai ({{ $generatedTokenDocLabel }})</div>
                                <div class="display-6 fw-bold font-monospace text-dark my-2" style="letter-spacing: 0.2em;">
                                    {{ $generatedTokenCode }}
                                </div>
                                <div class="small text-muted mb-3">Berikan kode ini ke kasir. Hangus otomatis setelah 1x cetak.</div>
                                <a
                                    href="https://wa.me/?text={{ rawurlencode("*KODE TOKEN CETAK ULANG*\nNo. Nota: {$penjualan->no_penjualan}\nDokumen: {$generatedTokenDocLabel}\nKode (1x Pakai): {$generatedTokenCode}\nBerlaku {$tokenValidHours} jam.") }}"
                                    target="_blank"
                                    class="btn btn-sm btn-success"
                                >
                                    <i class="bi bi-whatsapp me-1"></i>Kirim Kode ke Kasir via WA
                                </a>
                            </div>
                        @endif

                        <div class="row g-2 mb-3">
                            <div class="col-8">
                                <label class="form-label small fw-bold">Dokumen</label>
                                <select wire:model="tokenDocumentGroup" class="form-select form-select-sm">
                                    <option value="nota">Faktur A4 / Struk Thermal</option>
                                    <option value="surat_jalan">Surat Jalan A4 / Thermal</option>
                                    <option value="paket">Paket (Struk + Surat Jalan)</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold">Berlaku</label>
                                <select wire:model="tokenValidHours" class="form-select form-select-sm">
                                    <option value="2">2 Jam</option>
                                    <option value="6">6 Jam</option>
                                    <option value="24">24 Jam</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="form-label small fw-bold">Alasan Cetak Ulang <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model="tokenReason"
                                class="form-control form-control-sm @error('tokenReason') is-invalid @enderror"
                                placeholder="Contoh: Kertas thermal habis di tengah cetak"
                            >
                            @error('tokenReason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" wire:click="closeTokenModal" class="btn btn-sm btn-outline-secondary">Tutup</button>
                        <button type="button" wire:click="generateQuickToken" class="btn btn-sm btn-primary" wire:loading.attr="disabled">
                            <i class="bi bi-key-fill me-1"></i>Terbitkan Kode 6 Digit
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Konfirmasi Pembatalan Nota (Void) -->
    @if ($isCancelModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Batalkan Faktur Penjualan
                        </h5>
                        <button type="button" wire:click="closeCancelModal" class="btn-close btn-close-white" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-0 small mb-3">
                            <h6 class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1"></i> Konsekuensi Pembatalan:</h6>
                            <ul class="mb-0 ps-3">
                                <li>Stok barang akan <strong>dikembalikan ke gudang</strong> secara otomatis.</li>
                                <li>Pembayaran kasir yang terikat akan <strong>dibatalkan/dibalikkan</strong>.</li>
                                <li>Piutang yang timbul dari nota ini akan <strong>dinolkan</strong>.</li>
                                <li>Faktur ini akan ditandai <strong>DIBATALKAN</strong> dan riwayat pembatalan dicatat.</li>
                            </ul>
                        </div>

                        <p class="mb-3">
                            Apakah Anda yakin ingin membatalkan faktur <strong>{{ $penjualan->no_penjualan }}</strong>?
                        </p>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark">
                                Alasan Pembatalan <span class="text-danger">*</span>
                            </label>
                            <textarea
                                wire:model="alasanBatal"
                                class="form-control @error('alasanBatal') is-invalid @enderror"
                                rows="3"
                                placeholder="Contoh: Pembeli salah memilih barang, salah harga, transaksi dibatalkan..."
                            ></textarea>
                            @error('alasanBatal')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="closeCancelModal" class="btn btn-secondary">
                            Batal
                        </button>
                        <button type="button" wire:click="confirmCancelPenjualan" class="btn btn-danger" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="confirmCancelPenjualan">
                                <i class="bi bi-check-circle me-1"></i>Ya, Batalkan Nota
                            </span>
                            <span wire:loading wire:target="confirmCancelPenjualan">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

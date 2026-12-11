<div>
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-shield-check text-primary me-2"></i>Izin Cetak Ulang Dokumen
            </h4>
            <p class="text-muted small mb-0">
                Kelola persetujuan cetak ulang Faktur/Struk &amp; Surat Jalan serta penerbitan Kode Token 6 Digit sekali pakai.
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" wire:click="openQuickTokenModal" class="btn btn-primary btn-sm shadow-sm">
                <i class="bi bi-key-fill me-1"></i>Buat Token Cepat (OTP)
            </button>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('message') }}
                </div>
                @if ($lastGeneratedToken)
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark font-monospace fs-6 px-3 py-2">{{ $lastGeneratedToken }}</span>
                        <a
                            href="https://wa.me/?text={{ rawurlencode("*IZIN CETAK ULANG DISETUJUI*\nNo. Nota: {$lastGeneratedDocCode}\nDokumen: {$lastGeneratedDocLabel}\nKode Token (1x Pakai): {$lastGeneratedToken}\nBerlaku 24 jam.") }}"
                            target="_blank"
                            class="btn btn-sm btn-success"
                        >
                            <i class="bi bi-whatsapp me-1"></i>Kirim ke Kasir
                        </a>
                    </div>
                @endif
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- KPI Filter Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <button
                type="button"
                wire:click="setStatusFilter('pending')"
                class="card border-0 shadow-sm w-100 text-start h-100 {{ $statusFilter === 'pending' ? 'ring-2 border border-warning bg-warning-subtle' : 'bg-white' }}"
            >
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-muted">Menunggu ACC</span>
                        <i class="bi bi-hourglass-split text-warning fs-5"></i>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $pendingCount }}</div>
                    <div class="small text-muted">Perlu ditindaklanjuti</div>
                </div>
            </button>
        </div>
        <div class="col-6 col-lg-3">
            <button
                type="button"
                wire:click="setStatusFilter('approved')"
                class="card border-0 shadow-sm w-100 text-start h-100 {{ $statusFilter === 'approved' ? 'border border-success bg-success-subtle' : 'bg-white' }}"
            >
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-muted">Izin / Token Aktif</span>
                        <i class="bi bi-key-fill text-success fs-5"></i>
                    </div>
                    <div class="fs-3 fw-bold text-success">{{ $approvedCount }}</div>
                    <div class="small text-muted">Siap dipakai cetak ulang</div>
                </div>
            </button>
        </div>
        <div class="col-6 col-lg-3">
            <button
                type="button"
                wire:click="setStatusFilter('used')"
                class="card border-0 shadow-sm w-100 text-start h-100 {{ $statusFilter === 'used' ? 'border border-info bg-info-subtle' : 'bg-white' }}"
            >
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-muted">Sudah Dipakai</span>
                        <i class="bi bi-printer-fill text-info fs-5"></i>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $usedCount }}</div>
                    <div class="small text-muted">Riwayat cetak copy</div>
                </div>
            </button>
        </div>
        <div class="col-6 col-lg-3">
            <button
                type="button"
                wire:click="setStatusFilter('rejected')"
                class="card border-0 shadow-sm w-100 text-start h-100 {{ $statusFilter === 'rejected' ? 'border border-secondary bg-secondary-subtle' : 'bg-white' }}"
            >
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-muted">Ditolak / Expired</span>
                        <i class="bi bi-x-circle text-secondary fs-5"></i>
                    </div>
                    <div class="fs-3 fw-bold text-secondary">{{ $rejectedExpiredCount }}</div>
                    <div class="small text-muted">Tidak digunakan</div>
                </div>
            </button>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            class="form-control border-start-0"
                            placeholder="Cari No. Faktur, pelanggan, pemohon, alasan, atau kode token..."
                        >
                    </div>
                </div>
                <div class="col-md-6 d-flex justify-content-md-end gap-1 flex-wrap">
                    <button type="button" wire:click="setStatusFilter('all')" class="btn btn-sm {{ $statusFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}">Semua</button>
                    <button type="button" wire:click="setStatusFilter('pending')" class="btn btn-sm {{ $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline-secondary' }}">
                        Pending @if($pendingCount > 0)<span class="badge bg-danger ms-1">{{ $pendingCount }}</span>@endif
                    </button>
                    <button type="button" wire:click="setStatusFilter('approved')" class="btn btn-sm {{ $statusFilter === 'approved' ? 'btn-success' : 'btn-outline-secondary' }}">Aktif</button>
                    <button type="button" wire:click="setStatusFilter('used')" class="btn btn-sm {{ $statusFilter === 'used' ? 'btn-info text-white' : 'btn-outline-secondary' }}">Dipakai</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Table List -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th class="ps-3">Transaksi &amp; Dokumen</th>
                        <th>Pemohon &amp; Alasan</th>
                        <th>Status &amp; Token OTP</th>
                        <th>Waktu &amp; Approver</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $req)
                        @php
                            $docCode = $req->printable?->no_penjualan ?? ('#'.$req->printable_id);
                            $pelangganNama = $req->printable?->pelanggan?->nama ?? '-';
                            $tokenFormatted = $req->formattedToken();
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    @if ($req->printable instanceof \App\Domains\Sales\Models\Penjualan)
                                        <a href="{{ route('penjualan.show', $req->printable->id) }}" class="fw-bold font-monospace text-decoration-none">
                                            {{ $docCode }}
                                        </a>
                                    @else
                                        <span class="fw-bold font-monospace">{{ $docCode }}</span>
                                    @endif
                                    <span class="badge {{ $req->document_group->badgeClass() }}">
                                        {{ $req->document_group->shortLabel() }}
                                    </span>
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-person me-1"></i>{{ $pelangganNama }}
                                </div>
                            </td>
                            <td style="max-width: 300px;">
                                <div class="fw-semibold small text-dark">{{ $req->requester?->name ?? 'Sistem' }}</div>
                                <div class="small text-muted">{{ $req->reason }}</div>
                                @if ($req->review_note)
                                    <div class="small text-secondary fst-italic mt-1">Catatan ACC: {{ $req->review_note }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $req->status->badgeClass() }} mb-1">
                                    {{ $req->status->label() }}
                                </span>
                                @if ($tokenFormatted && $req->status === \App\Domains\Audit\Enums\PrintApprovalStatus::Approved)
                                    <div class="d-flex align-items-center gap-1 mt-1" x-data="{ copied: false }">
                                        <span class="badge bg-dark font-monospace px-2 py-1" style="letter-spacing: 0.12em;">
                                            {{ $tokenFormatted }}
                                        </span>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary py-0 px-2"
                                            title="Salin kode token"
                                            @click="navigator.clipboard?.writeText('{{ $req->approval_token }}'); copied = true; setTimeout(() => copied = false, 1500);"
                                        >
                                            <i class="bi" :class="copied ? 'bi-check-lg text-success' : 'bi-clipboard'"></i>
                                        </button>
                                        <a
                                            href="https://wa.me/?text={{ rawurlencode("*IZIN CETAK ULANG DISETUJUI*\nNo. Nota: {$docCode}\nDokumen: {$req->document_group->label()}\nKode Token (1x Pakai): {$tokenFormatted}\nBerlaku s/d: ".($req->expires_at?->format('d/m/Y H:i') ?? '-')) }}"
                                            target="_blank"
                                            class="btn btn-sm btn-outline-success py-0 px-2"
                                            title="Kirim kode ke kasir via WA"
                                        >
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    </div>
                                    @if ($req->expires_at)
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            Berlaku s/d {{ $req->expires_at->format('d/m/Y H:i') }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="small">
                                <div class="text-dark">{{ $req->created_at?->format('d/m/Y H:i') }}</div>
                                @if ($req->reviewer)
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        ACC: {{ $req->reviewer->name }}
                                    </div>
                                @endif
                                @if ($req->used_at)
                                    <div class="text-info-emphasis" style="font-size: 0.76rem;">
                                        Dipakai: {{ $req->used_at->format('d/m H:i') }} ({{ $req->usedBy?->name ?? '-' }})
                                    </div>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if ($req->status === \App\Domains\Audit\Enums\PrintApprovalStatus::Pending)
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            wire:click="approve({{ $req->id }})"
                                            wire:loading.attr="disabled"
                                            class="btn btn-sm btn-success"
                                            title="Setujui +1 Kuota Cetak (Berlaku 24 Jam)"
                                        >
                                            <i class="bi bi-check-lg me-1"></i>Setujui
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="openRejectModal({{ $req->id }})"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Tolak permintaan"
                                        >
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                @elseif ($req->printable instanceof \App\Domains\Sales\Models\Penjualan)
                                    <a href="{{ route('penjualan.show', $req->printable->id) }}" class="btn btn-sm btn-outline-secondary">
                                        Detail Nota
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold">Tidak ada permintaan izin cetak ulang pada filter ini.</div>
                                <div class="small">Gunakan tombol <strong>Buat Token Cepat (OTP)</strong> di atas jika ingin menerbitkan kode cetak ulang langsung.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="card-footer bg-white">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tolak Permintaan -->
    @if ($isRejectModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15,23,42,0.55);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-x-circle text-danger me-2"></i>Tolak Permintaan Cetak Ulang
                        </h6>
                        <button type="button" class="btn-close" wire:click="closeRejectModal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label small fw-bold">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea
                            wire:model="rejectNote"
                            rows="3"
                            class="form-control @error('rejectNote') is-invalid @enderror"
                            placeholder="Contoh: Nota asli sudah diserahkan ke pelanggan, tidak perlu cetak ulang."
                        ></textarea>
                        @error('rejectNote')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="closeRejectModal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger" wire:click="confirmReject">Tolak Permintaan</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Buat Token Cepat (OTP 6 Digit) -->
    @if ($isQuickTokenModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15,23,42,0.55);" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-key-fill text-primary me-2"></i>Terbitkan Kode Token Cetak Ulang (OTP 6 Digit)
                        </h6>
                        <button type="button" class="btn-close" wire:click="closeQuickTokenModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">1. Cari &amp; Pilih Transaksi Penjualan <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="quickSearchPenjualan"
                                class="form-control form-control-sm mb-2"
                                placeholder="Ketik No. Penjualan (contoh: PJ-2026) atau nama pelanggan..."
                            >
                            <div class="list-group" style="max-height: 200px; overflow-y: auto;">
                                @forelse ($quickPenjualanResults as $pj)
                                    <button
                                        type="button"
                                        wire:click="selectPenjualanForToken({{ $pj->id }})"
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 {{ $selectedPenjualanId === $pj->id ? 'active' : '' }}"
                                    >
                                        <div>
                                            <span class="fw-bold font-monospace">{{ $pj->no_penjualan }}</span>
                                            <span class="small ms-2 {{ $selectedPenjualanId === $pj->id ? 'text-white-50' : 'text-muted' }}">
                                                {{ $pj->pelanggan?->nama ?? 'Umum' }}
                                            </span>
                                        </div>
                                        <span class="small font-monospace">{{ $pj->tanggal?->format('d/m/Y') }}</span>
                                    </button>
                                @empty
                                    <div class="list-group-item small text-muted text-center py-3">Transaksi tidak ditemukan.</div>
                                @endforelse
                            </div>
                            @error('selectedPenjualanId')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">2. Dokumen yang Diizinkan</label>
                                <select wire:model="quickDocumentGroup" class="form-select form-select-sm">
                                    <option value="nota">Faktur A4 / Struk Thermal (1x Cetak Ulang)</option>
                                    <option value="surat_jalan">Surat Jalan A4 / Thermal (1x Cetak Ulang)</option>
                                    <option value="paket">Paket Lengkap (Struk + Surat Jalan 1x)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Masa Berlaku</label>
                                <select wire:model="quickValidHours" class="form-select form-select-sm">
                                    <option value="2">2 Jam</option>
                                    <option value="6">6 Jam</option>
                                    <option value="24">24 Jam (Default)</option>
                                    <option value="48">48 Jam</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="form-label small fw-bold">3. Alasan Cetak Ulang <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model="quickReason"
                                class="form-control form-control-sm @error('quickReason') is-invalid @enderror"
                                placeholder="Contoh: Kertas printer kasir habis saat mencetak"
                            >
                            @error('quickReason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="closeQuickTokenModal">Batal</button>
                        <button type="button" class="btn btn-sm btn-primary" wire:click="generateQuickToken" wire:loading.attr="disabled">
                            <i class="bi bi-key-fill me-1"></i>Terbitkan Kode 6 Digit
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

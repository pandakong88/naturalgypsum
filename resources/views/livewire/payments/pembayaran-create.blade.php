<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1 text-dark">Catat Pembayaran Pelanggan</h4>
            <p class="text-muted small mb-0">Input penerimaan pembayaran piutang dan alokasikan ke faktur pelanggan (FIFO atau per faktur).</p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
            @can('view_receivables')
                <a href="{{ route('piutang.index') }}" class="btn btn-outline-primary px-3 d-inline-flex align-items-center justify-content-center gap-2 flex-fill flex-md-grow-0 text-nowrap">
                    <i class="bi bi-journal-bookmark"></i>
                    <span>Daftar Piutang</span>
                </a>
            @endcan
            <a href="{{ route('pembayaran.index') }}" class="btn btn-outline-secondary px-3 d-inline-flex align-items-center justify-content-center gap-2 flex-fill flex-md-grow-0 text-nowrap">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- Error Summary if any -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="alert-heading fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdapat kesalahan pengisian:</h6>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form wire:submit="save">
        <!-- Payment Header Card (Balanced 2-Column Layout) -->
        <div class="card border-0 shadow-sm mb-3 mb-md-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-primary">
                    <i class="bi bi-wallet2 me-1"></i> Informasi Pembayaran &amp; Pelanggan
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <!-- Left Column: Customer Selection or Selected Customer Card -->
                    <div class="col-lg-5">
                        @if ($selectedPelanggan)
                            <!-- Kartu Pelanggan Terpilih -->
                            <div class="card border border-primary-subtle bg-light shadow-sm p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                                <h6 class="fw-bold mb-0 text-dark">{{ $selectedPelanggan->nama }}</h6>
                                                <span class="badge bg-white text-secondary border" style="font-size: 0.7rem;">
                                                    {{ $selectedPelanggan->tipe->label() ?? 'Umum' }}
                                                </span>
                                            </div>
                                            <div class="text-muted small d-flex flex-wrap gap-2" style="font-size: 0.76rem;">
                                                <span class="text-nowrap"><i class="bi bi-person-badge text-secondary me-1"></i>#{{ $selectedPelanggan->id }}</span>
                                                <span class="text-nowrap"><i class="bi bi-telephone text-secondary me-1"></i>{{ $selectedPelanggan->kontak ?? 'Tanpa nomor' }}</span>
                                            </div>
                                            <div class="text-muted small mt-1" style="font-size: 0.76rem;">
                                                <i class="bi bi-shield-lock text-secondary me-1"></i>Plafon: {{ (float) $selectedPelanggan->limit_piutang > 0 ? 'Rp ' . number_format((float) $selectedPelanggan->limit_piutang, 0, ',', '.') : 'Tanpa Limit' }}
                                            </div>
                                        </div>
                                        <button type="button" wire:click="clearPelanggan" class="btn btn-sm btn-outline-secondary text-nowrap flex-shrink-0" title="Ganti Pelanggan">
                                            <i class="bi bi-arrow-repeat me-1"></i>Ganti
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="small text-muted d-block" style="font-size: 0.74rem;">Total Piutang Berjalan ({{ $selectedPelanggan->total_faktur_piutang ?? count($allocations) }} faktur)</span>
                                        <span class="fw-bold text-danger font-monospace fs-5">Rp {{ number_format((float) ($selectedPelanggan->total_sisa_piutang ?? 0), 0, ',', '.') }}</span>
                                    </div>
                                    @if (count($allocations) > 0)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-nowrap">
                                            {{ count($allocations) }} Nota Aktif
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">
                                            Lunas
                                        </span>
                                    @endif
                                </div>
                                @if ((float) ($selectedPelanggan->saldo_kredit ?? 0) > 0)
                                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center gap-2 bg-primary-subtle bg-opacity-50 rounded-2 px-2 py-1">
                                        <div class="small">
                                            <span class="text-primary fw-semibold d-block" style="font-size: 0.72rem;">
                                                <i class="bi bi-wallet2 me-1"></i>Saldo Kredit Retur Tersedia
                                            </span>
                                            <span class="fw-bold text-primary font-monospace">Rp {{ number_format((float) $selectedPelanggan->saldo_kredit, 0, ',', '.') }}</span>
                                        </div>
                                        <button type="button" wire:click="useSaldoKredit" class="btn btn-sm btn-primary py-1 px-2 text-nowrap" style="font-size: 0.74rem;">
                                            <i class="bi bi-check2-circle me-1"></i>Pakai Saldo
                                        </button>
                                    </div>
                                @endif
                            </div>
                            <input type="hidden" wire:model="pelanggan_id" value="{{ $selectedPelanggan->id }}">
                        @else
                            <!-- Input Pencarian Autocomplete -->
                            <div class="position-relative h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                    <label class="form-label fw-semibold mb-0">Pilih Pelanggan <span class="text-danger">*</span></label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="onlyDebtCheck" wire:model.live="onlyWithDebt">
                                        <label class="form-check-label small text-muted" for="onlyDebtCheck">Berpiutang saja</label>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                    <input
                                        type="text"
                                        wire:model.live.debounce.250ms="pelangganSearchQuery"
                                        class="form-control @error('pelanggan_id') is-invalid @enderror"
                                        placeholder="Ketik nama pelanggan atau no. telp..."
                                    >
                                    @if (filled($pelangganSearchQuery))
                                        <button type="button" wire:click="$set('pelangganSearchQuery', '')" class="btn btn-outline-secondary">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    @endif
                                </div>
                                @error('pelanggan_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                                <!-- Floating Autocomplete Dropdown List -->
                                @if (filled($pelangganSearchQuery) && count($searchResults) > 0)
                                    <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border border-primary overflow-hidden" style="top: 66px; max-height: 260px; overflow-y: auto;">
                                        @foreach ($searchResults as $p)
                                            <button
                                                type="button"
                                                wire:click="selectPelanggan({{ $p->id }})"
                                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 small"
                                            >
                                                <div class="min-w-0 pe-2">
                                                    <strong class="text-dark d-block text-truncate">{{ $p->nama }}</strong>
                                                    <div class="text-muted" style="font-size: 0.74rem;">
                                                        <i class="bi bi-telephone me-1"></i>{{ $p->kontak ?? 'Tanpa nomor' }}
                                                        <span class="badge bg-light text-dark border ms-1">{{ $p->tipe->label() ?? 'Umum' }}</span>
                                                    </div>
                                                </div>
                                                <div class="text-end flex-shrink-0">
                                                    @if ((float) ($p->total_sisa_piutang ?? 0) > 0)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle d-block font-monospace">
                                                            Rp {{ number_format((float) $p->total_sisa_piutang, 0, ',', '.') }}
                                                        </span>
                                                        <small class="text-muted" style="font-size: 0.7rem;">{{ $p->total_faktur_piutang ?? 0 }} faktur</small>
                                                    @else
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            Lunas
                                                        </span>
                                                    @endif
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @elseif (filled($pelangganSearchQuery))
                                    <div class="list-group position-absolute w-100 shadow mt-1 z-3" style="top: 66px;">
                                        <div class="list-group-item py-3 text-center text-muted small">
                                            <i class="bi bi-emoji-neutral me-1"></i>Pelanggan '<strong>{{ $pelangganSearchQuery }}</strong>' tidak ditemukan.
                                        </div>
                                    </div>
                                @endif

                                <!-- Quick Select Customers with Active Debt -->
                                @if (! filled($pelangganSearchQuery) && count($quickDebtCustomers) > 0)
                                    <div class="mt-2 border rounded bg-light p-2 flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center mb-1 px-1">
                                            <span class="small fw-semibold text-secondary" style="font-size: 0.75rem;">
                                                <i class="bi bi-lightning-charge-fill text-warning me-1"></i>Pilih Cepat Pelanggan Berpiutang:
                                            </span>
                                            <span class="small text-muted" style="font-size: 0.7rem;">Klik untuk muat</span>
                                        </div>
                                        <div class="list-group list-group-flush rounded border overflow-hidden" style="max-height: 155px; overflow-y: auto;">
                                            @foreach ($quickDebtCustomers as $qp)
                                                <button
                                                    type="button"
                                                    wire:click="selectPelanggan({{ $qp->id }})"
                                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-1 px-2 small"
                                                >
                                                    <div class="text-truncate me-2">
                                                        <span class="fw-semibold text-dark">{{ $qp->nama }}</span>
                                                        <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.66rem;">
                                                            {{ $qp->tipe->label() ?? 'Umum' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-end text-nowrap flex-shrink-0">
                                                        <span class="fw-bold text-danger font-monospace">
                                                            Rp {{ number_format((float) $qp->total_sisa_piutang, 0, ',', '.') }}
                                                        </span>
                                                        <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 0.66rem;">
                                                            {{ $qp->total_faktur_piutang }} nota
                                                        </span>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <small class="text-muted mt-1 d-block" style="font-size: 0.76rem;">
                                        Ketik nama pelanggan untuk mencari, lalu klik salah satu untuk memuat faktur.
                                    </small>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Right Column: Tanggal, Metode, Jumlah Bayar & Catatan (Zero Wasted Space) -->
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold mb-1">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                <input type="date" wire:model="tanggal" class="form-control @error('tanggal') is-invalid @enderror">
                                @error('tanggal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label fw-semibold mb-1">Metode Pembayaran <span class="text-danger">*</span></label>
                                <select wire:model.live="metode" class="form-select @error('metode') is-invalid @enderror">
                                    @foreach ($metodeOptions as $m)
                                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                                    @endforeach
                                </select>
                                @error('metode')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            @if ($metode === 'transfer')
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small text-muted mb-1">Bank Tujuan</label>
                                    <select wire:model="bank_tujuan" class="form-select form-select-sm">
                                        <option value="">-- Pilih Bank --</option>
                                        @foreach ($bankOptions as $bank)
                                            <option value="{{ $bank }}">{{ $bank }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small text-muted mb-1">No. Referensi / Bukti Transfer</label>
                                    <input type="text" wire:model="nomor_referensi" class="form-control form-control-sm" placeholder="Contoh: TRF-BCA-123456">
                                </div>
                            @endif

                            <!-- Jumlah Bayar Diterima -->
                            <div class="col-sm-6">
                                <div class="d-flex justify-content-between align-items-center mb-1 gap-1">
                                    <label class="form-label fw-semibold mb-0">Jumlah Bayar Diterima <span class="text-danger">*</span></label>
                                    @if ($this->totalDialokasikan > 0 && abs((float) ($jumlah_bayar ?: 0) - $this->totalDialokasikan) > 0.01)
                                        <button
                                            type="button"
                                            wire:click="syncJumlahBayarWithAllocations"
                                            class="btn btn-link btn-sm p-0 text-primary text-decoration-none fw-semibold text-nowrap"
                                            style="font-size: 0.72rem;"
                                        >
                                            Samakan (Rp {{ number_format($this->totalDialokasikan, 0, ',', '.') }})
                                        </button>
                                    @endif
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-success-subtle text-success fw-bold">Rp</span>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        wire:ignore
                                        x-data="moneyInput($wire, 'jumlah_bayar')"
                                        @focus="onFocus($el)"
                                        @input="onInput($el)"
                                        @blur="onBlur()"
                                        class="form-control fw-bold font-monospace text-end text-success @error('jumlah_bayar') is-invalid @enderror"
                                        placeholder="0"
                                    >
                                </div>
                                @error('jumlah_bayar')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @if ((float) ($jumlah_bayar ?: 0) > 0)
                                    <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">
                                        Nominal: <strong>Rp {{ number_format((float) $jumlah_bayar, 2, ',', '.') }}</strong>
                                    </small>
                                @else
                                    <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">
                                        Klik <strong>Penuh</strong> pada faktur, atau isi nominal lalu klik <strong>Alokasi FIFO</strong>.
                                    </small>
                                @endif
                            </div>

                            <!-- Catatan / Keterangan -->
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold mb-1">Catatan / Keterangan</label>
                                <input type="text" wire:model="catatan" class="form-control @error('catatan') is-invalid @enderror" placeholder="Catatan tambahan (opsional)...">
                                @error('catatan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Allocation Card -->
        <div class="card border-0 shadow-sm mb-4 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h6 class="card-title fw-bold mb-0 text-primary">
                    <i class="bi bi-receipt-cutoff me-1"></i> Alokasi Pembayaran ke Faktur Penjualan
                </h6>
                @if (! empty($allocations))
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" wire:click="autoAllocateFifo" class="btn btn-outline-primary btn-sm text-nowrap" title="Alokasikan jumlah bayar ke faktur terlama lebih dulu (FIFO)">
                            <i class="bi bi-magic me-1"></i>Alokasi FIFO
                        </button>
                        <button type="button" wire:click="payAllInvoices" class="btn btn-outline-success btn-sm text-nowrap" title="Isi pembayaran dan lunasi semua faktur sekaligus">
                            <i class="bi bi-check-all me-1"></i>Lunasi Semua ({{ count($allocations) }})
                        </button>
                        <button type="button" wire:click="resetAllocations" class="btn btn-outline-secondary btn-sm text-nowrap" title="Kosongkan semua alokasi">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body p-0">
                @if (empty($pelanggan_id))
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="bi bi-person-exclamation fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        Silakan pilih pelanggan terlebih dahulu untuk memuat daftar faktur yang belum lunas.
                    </div>
                @elseif (empty($allocations))
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                        Pelanggan ini tidak memiliki faktur dengan sisa piutang. Seluruh faktur sudah lunas.
                        <p class="small mt-2 mb-0">Pembayaran tetap dapat dicatat tanpa alokasi sebagai saldo titipan/deposit.</p>
                    </div>
                @else
                    @if ($this->hasUnallocatedWithRemainingDebt)
                        <div class="alert alert-warning border-0 border-start border-4 border-warning rounded-0 m-0 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning fs-4 flex-shrink-0"></i>
                                <div>
                                    <span class="fw-bold d-block text-dark">Sisa Pembayaran Belum Dialokasikan</span>
                                    <small class="text-muted">Masih ada dana <strong>Rp {{ number_format($this->sisaBelumDialokasikan, 0, ',', '.') }}</strong> yang belum dialokasikan ke faktur tertunggak.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @if ($this->totalDialokasikan > 0)
                                    <button type="button" wire:click="syncJumlahBayarWithAllocations" class="btn btn-outline-dark btn-sm fw-semibold text-nowrap">
                                        Sesuaikan Bayar (Rp {{ number_format($this->totalDialokasikan, 0, ',', '.') }})
                                    </button>
                                @endif
                                <button type="button" wire:click="autoAllocateFifo" class="btn btn-warning btn-sm fw-bold text-nowrap">
                                    <i class="bi bi-magic me-1"></i>Alokasi FIFO
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Dedicated Compact Mobile Allocation Cards (< 768px) -->
                    <div class="d-md-none">
                        @foreach ($allocations as $index => $alloc)
                            @php
                                $daysOverdue = (int) ($alloc['days_overdue'] ?? 0);
                                if ($daysOverdue > 30) {
                                    $agingBadge = 'bg-danger text-white';
                                    $agingLabel = $daysOverdue . ' Hr • Tunggak';
                                } elseif ($daysOverdue > 14) {
                                    $agingBadge = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                    $agingLabel = $daysOverdue . ' Hr • Tempo';
                                } else {
                                    $agingBadge = 'bg-success-subtle text-success border-success-subtle';
                                    $agingLabel = $daysOverdue . ' Hr • Lancar';
                                }

                                $sisaAwal = (float) $alloc['sisa_piutang'];
                                $dialokasikan = (float) ($alloc['jumlah_dialokasikan'] ?? 0);
                                $sisaAkhir = max(0.00, round($sisaAwal - $dialokasikan, 2));
                                $isRowFull = $dialokasikan >= $sisaAwal && $sisaAwal > 0;
                                $isRowPartial = $dialokasikan > 0 && $dialokasikan < $sisaAwal;
                            @endphp
                            <div
                                class="p-3 border-bottom {{ $isRowFull ? 'bg-success-subtle bg-opacity-25' : ($isRowPartial ? 'bg-warning-subtle bg-opacity-25' : '') }}"
                                wire:key="alloc-mob-{{ $index }}-{{ $alloc['penjualan_id'] }}"
                            >
                                <!-- Top Row: No Faktur & Aging -->
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="min-w-0">
                                        <a
                                            href="{{ route('penjualan.show', $alloc['penjualan_id']) }}"
                                            target="_blank"
                                            class="fw-bold font-monospace text-primary text-decoration-none"
                                        >
                                            {{ $alloc['no_penjualan'] }}
                                            <i class="bi bi-box-arrow-up-right ms-1" style="font-size: 0.7rem;"></i>
                                        </a>
                                        <div class="text-muted" style="font-size: 0.73rem;">
                                            Tgl: {{ $alloc['tanggal'] }}
                                            @if ((float) $alloc['total_dibayar'] > 0)
                                                &bull; <span class="text-success">Terbayar Rp {{ number_format($alloc['total_dibayar'], 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                        @if (! empty($alloc['items_summary']))
                                            <div class="text-muted text-truncate mt-1" style="font-size: 0.73rem;">
                                                <i class="bi bi-box-seam me-1"></i>{{ $alloc['items_summary'] }}
                                            </div>
                                        @endif
                                    </div>
                                    <span class="badge {{ $agingBadge }} border flex-shrink-0 text-nowrap" style="font-size: 0.68rem;">
                                        {{ $agingLabel }}
                                    </span>
                                </div>

                                <!-- Compact 2-Col Financial Summary -->
                                <div class="p-2 rounded-3 bg-light border mb-2 d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="text-muted" style="font-size: 0.7rem;">Sisa Piutang (Nota Rp {{ number_format($alloc['total_akhir'], 0, ',', '.') }})</div>
                                        <div class="fw-bold text-danger font-monospace">Rp {{ number_format($alloc['sisa_piutang'], 0, ',', '.') }}</div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        @if ($isRowFull)
                                            <span class="badge bg-success text-white">AKAN LUNAS</span>
                                            <div class="text-success fw-semibold" style="font-size: 0.7rem;">Sisa Rp 0</div>
                                        @elseif ($isRowPartial)
                                            <span class="badge bg-warning text-dark">Cicilan</span>
                                            <div class="text-danger fw-semibold" style="font-size: 0.7rem;">Sisa Rp {{ number_format($sisaAkhir, 0, ',', '.') }}</div>
                                        @else
                                            <span class="badge bg-white text-muted border">Belum Dialokasi</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Touch-Friendly Allocation Input -->
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted small">Rp</span>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        wire:ignore
                                        x-data="moneyInput($wire, 'allocations.{{ $index }}.jumlah_dialokasikan')"
                                        @focus="onFocus($el)"
                                        @input="onInput($el)"
                                        @blur="onBlur()"
                                        class="form-control text-end fw-bold font-monospace @error("allocations.{$index}.jumlah_dialokasikan") is-invalid @enderror"
                                        placeholder="0"
                                    >
                                    <button
                                        type="button"
                                        wire:click="allocateMax({{ $index }})"
                                        class="btn {{ $isRowFull ? 'btn-success' : 'btn-outline-primary' }} px-3 text-nowrap"
                                    >
                                        Penuh
                                    </button>
                                    @if ($dialokasikan > 0)
                                        <button
                                            type="button"
                                            wire:click="clearAllocation({{ $index }})"
                                            class="btn btn-outline-secondary"
                                            title="Kosongkan alokasi"
                                        >
                                            <i class="bi bi-x"></i>
                                        </button>
                                    @endif
                                </div>
                                @error("allocations.{$index}.jumlah_dialokasikan")
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 6 Balanced Columns (Zero Overflow at 1024px) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.73rem; letter-spacing: 0.3px;">
                                    <th class="ps-3 py-3 text-center" style="width: 36px;">#</th>
                                    <th class="py-3">Faktur &amp; Material</th>
                                    <th class="py-3 text-nowrap" style="width: 105px;">Tgl &amp; Umur</th>
                                    <th class="text-end py-3 text-nowrap" style="width: 125px;">Sisa &amp; Nota</th>
                                    <th class="text-center py-3 text-nowrap" style="width: 105px;">Status Akhir</th>
                                    <th class="text-end pe-3 py-3 text-nowrap" style="width: 185px;">Alokasi Bayar (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($allocations as $index => $alloc)
                                    @php
                                        $daysOverdue = (int) ($alloc['days_overdue'] ?? 0);
                                        if ($daysOverdue > 30) {
                                            $agingBadge = 'bg-danger text-white';
                                            $agingLabel = $daysOverdue . ' Hr (>30)';
                                        } elseif ($daysOverdue > 14) {
                                            $agingBadge = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                            $agingLabel = $daysOverdue . ' Hr (>14)';
                                        } else {
                                            $agingBadge = 'bg-success-subtle text-success border-success-subtle';
                                            $agingLabel = $daysOverdue . ' Hr';
                                        }

                                        $sisaAwal = (float) $alloc['sisa_piutang'];
                                        $dialokasikan = (float) ($alloc['jumlah_dialokasikan'] ?? 0);
                                        $sisaAkhir = max(0.00, round($sisaAwal - $dialokasikan, 2));
                                        $isRowFull = $dialokasikan >= $sisaAwal && $sisaAwal > 0;
                                        $isRowPartial = $dialokasikan > 0 && $dialokasikan < $sisaAwal;
                                    @endphp
                                    <tr class="{{ $isRowFull ? 'table-success bg-opacity-10' : ($isRowPartial ? 'table-warning bg-opacity-10' : '') }}" wire:key="alloc-row-{{ $index }}-{{ $alloc['penjualan_id'] }}">
                                        <td class="ps-3 text-center text-muted small">{{ $index + 1 }}</td>

                                        <!-- Faktur & Material -->
                                        <td style="min-width: 155px;">
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <a
                                                    href="{{ route('penjualan.show', $alloc['penjualan_id']) }}"
                                                    target="_blank"
                                                    class="fw-bold font-monospace text-primary text-decoration-none text-nowrap"
                                                    title="Buka detail faktur di tab baru"
                                                >
                                                    {{ $alloc['no_penjualan'] }}
                                                    <i class="bi bi-box-arrow-up-right ms-1" style="font-size: 0.68rem;"></i>
                                                </a>
                                                @if ((float) $alloc['total_dibayar'] > 0)
                                                    <span class="badge bg-info-subtle text-info-emphasis border text-nowrap" style="font-size: 0.66rem;">
                                                        Cicil Rp {{ number_format($alloc['total_dibayar'], 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if (! empty($alloc['items_summary']))
                                                <div class="small text-muted mt-1" style="font-size: 0.74rem; line-height: 1.3;">
                                                    <i class="bi bi-box-seam me-1"></i>{{ \Illuminate\Support\Str::limit($alloc['items_summary'], 68) }}
                                                </div>
                                            @endif
                                            @if (! empty($alloc['info_proyek']))
                                                <div class="small text-secondary text-truncate" style="max-width: 220px; font-size: 0.72rem;" title="{{ $alloc['info_proyek'] }}">
                                                    <i class="bi bi-geo-alt me-1"></i>{{ $alloc['info_proyek'] }}
                                                </div>
                                            @endif
                                        </td>

                                        <!-- Tanggal & Umur -->
                                        <td class="text-nowrap">
                                            <div class="fw-semibold text-dark small">{{ $alloc['tanggal'] }}</div>
                                            <span class="badge {{ $agingBadge }} border mt-1" style="font-size: 0.66rem;">
                                                <i class="bi bi-clock me-1"></i>{{ $agingLabel }}
                                            </span>
                                        </td>

                                        <!-- Sisa Piutang & Total Nota -->
                                        <td class="text-end text-nowrap">
                                            <div class="fw-bold text-danger font-monospace">
                                                Rp {{ number_format($alloc['sisa_piutang'], 0, ',', '.') }}
                                            </div>
                                            <div class="small text-muted font-monospace" style="font-size: 0.72rem;">
                                                Nota Rp {{ number_format($alloc['total_akhir'], 0, ',', '.') }}
                                            </div>
                                        </td>

                                        <!-- Status Akhir -->
                                        <td class="text-center text-nowrap">
                                            @if ($isRowFull)
                                                <span class="badge bg-success text-white" style="font-size: 0.68rem;">
                                                    <i class="bi bi-check-circle-fill me-1"></i>AKAN LUNAS
                                                </span>
                                                <div class="text-success fw-semibold mt-1" style="font-size: 0.7rem;">Sisa Rp 0</div>
                                            @elseif ($isRowPartial)
                                                <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                                                    <i class="bi bi-pie-chart-fill me-1"></i>Cicilan
                                                </span>
                                                <div class="text-danger fw-semibold mt-1" style="font-size: 0.7rem;">
                                                    Sisa Rp {{ number_format($sisaAkhir, 0, ',', '.') }}
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">Belum</span>
                                            @endif
                                        </td>

                                        <!-- Alokasi Bayar -->
                                        <td class="pe-3 text-nowrap">
                                            <div class="input-group input-group-sm">
                                                <input
                                                    type="text"
                                                    inputmode="numeric"
                                                    autocomplete="off"
                                                    wire:ignore
                                                    x-data="moneyInput($wire, 'allocations.{{ $index }}.jumlah_dialokasikan')"
                                                    @focus="onFocus($el)"
                                                    @input="onInput($el)"
                                                    @blur="onBlur()"
                                                    class="form-control text-end fw-bold font-monospace @error("allocations.{$index}.jumlah_dialokasikan") is-invalid @enderror"
                                                    placeholder="0"
                                                >
                                                <button
                                                    type="button"
                                                    wire:click="allocateMax({{ $index }})"
                                                    class="btn {{ $isRowFull ? 'btn-success' : 'btn-outline-primary' }} btn-sm px-2"
                                                    title="Lunasi penuh faktur ini"
                                                >
                                                    Penuh
                                                </button>
                                                @if ($dialokasikan > 0)
                                                    <button
                                                        type="button"
                                                        wire:click="clearAllocation({{ $index }})"
                                                        class="btn btn-outline-secondary btn-sm px-1"
                                                        title="Kosongkan alokasi baris ini"
                                                    >
                                                        <i class="bi bi-x"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            @error("allocations.{$index}.jumlah_dialokasikan")
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Responsive Allocation Summary Footer -->
                    <div class="p-3 bg-light border-top">
                        <div class="row g-2 justify-content-end">
                            <div class="col-12 col-md-6 col-lg-5">
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                    <span class="small fw-semibold text-secondary">Total Pembayaran Diterima:</span>
                                    <span class="fw-bold text-success font-monospace">Rp {{ number_format((float) ($jumlah_bayar ?: 0), 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                    <span class="small fw-semibold text-secondary">Total Dialokasikan ke Faktur:</span>
                                    <span class="fw-bold text-primary font-monospace">Rp {{ number_format($this->totalDialokasikan, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 flex-wrap gap-1">
                                    <div>
                                        <span class="small fw-bold text-dark">Sisa Belum Dialokasikan:</span>
                                        @if ($this->hasUnallocatedWithRemainingDebt)
                                            <span class="badge bg-danger ms-1" style="font-size: 0.68rem;">Wajib Dialokasikan</span>
                                        @elseif ($this->sisaBelumDialokasikan > 0)
                                            <span class="badge bg-info text-dark ms-1" style="font-size: 0.68rem;">Titipan / Deposit</span>
                                        @endif
                                    </div>
                                    <span class="fw-bold font-monospace {{ $this->hasUnallocatedWithRemainingDebt ? 'text-danger' : ($this->sisaBelumDialokasikan > 0 ? 'text-info-emphasis' : 'text-muted') }}">
                                        Rp {{ number_format($this->sisaBelumDialokasikan, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="card-footer bg-white py-3 d-flex justify-content-end gap-2">
                <a href="{{ route('pembayaran.index') }}" class="btn btn-light border px-3">Batal</a>
                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Pembayaran
                    </span>
                    <span wire:loading wire:target="save">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    </form>
</div>

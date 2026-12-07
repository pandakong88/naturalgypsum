<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-sm-center mb-3 mb-md-4 flex-column flex-sm-row gap-2">
        <div>
            <h4 class="fw-bold mb-1">Daftar Pembayaran</h4>
            <p class="text-muted small mb-0">Buku kas masuk: pantau seluruh penerimaan pembayaran piutang maupun pembayaran kasir langsung.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('view_receivables')
                <a href="{{ route('piutang.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-journal-bookmark me-1"></i>Daftar Piutang
                </a>
            @endcan
            @can('record_payments')
                <a href="{{ route('pembayaran.create') }}" class="btn btn-primary">
                    <i class="bi bi-cash-stack me-1"></i>Catat Pembayaran Piutang
                </a>
            @endcan
        </div>
    </div>

    <!-- Flash message -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Interactive KPI Summary Cards -->
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        <!-- Total Uang Masuk (Aktif) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setQuickFilter('semua')"
                class="card shadow-sm h-100 {{ $metodeFilter === '' && $sumberFilter === '' && $statusFilter === 'aktif' ? 'border border-success bg-success-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk tampilkan seluruh pembayaran aktif"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Total Uang Masuk (Aktif)</span>
                            <h5 class="fw-bold text-success mb-1 font-monospace text-truncate">
                                Rp {{ number_format($totalNominal, 0, ',', '.') }}
                            </h5>
                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                {{ number_format($totalTransaksi) }} Transaksi
                            </span>
                        </div>
                        <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-wallet2 fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tunai (Cash) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="toggleMetodeFilter('tunai')"
                class="card shadow-sm h-100 {{ $metodeFilter === 'tunai' ? 'border border-primary bg-primary-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk saring pembayaran Tunai (Cash)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Tunai (Cash)</span>
                            <h5 class="fw-bold text-dark mb-1 font-monospace text-truncate">
                                Rp {{ number_format($totalTunai, 0, ',', '.') }}
                            </h5>
                            <span class="text-muted d-none d-sm-block" style="font-size: 0.68rem;">
                                <i class="bi bi-funnel me-1"></i>Uang fisik laci kasir
                            </span>
                        </div>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-cash-coin fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transfer Bank -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="toggleMetodeFilter('transfer')"
                class="card shadow-sm h-100 {{ $metodeFilter === 'transfer' ? 'border border-info bg-info-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk saring pembayaran Transfer Bank"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Transfer Bank</span>
                            <h5 class="fw-bold text-info-emphasis mb-1 font-monospace text-truncate">
                                Rp {{ number_format($totalTransfer, 0, ',', '.') }}
                            </h5>
                            <span class="text-muted d-none d-sm-block" style="font-size: 0.68rem;">
                                <i class="bi bi-funnel me-1"></i>Mutasi masuk rekening
                            </span>
                        </div>
                        <div class="p-2 bg-info-subtle text-info-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-bank fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sumber Kas (Piutang vs Kasir POS — keduanya bisa diklik) -->
        <div class="col-6 col-xl-3">
            <div class="card shadow-sm h-100 {{ filled($sumberFilter) ? 'border border-warning bg-warning-subtle bg-opacity-10' : 'border-0' }}">
                <div class="card-body p-2 p-sm-3 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Sumber Kas</span>
                        <i class="bi bi-pie-chart text-warning-emphasis d-none d-sm-inline"></i>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <button
                            type="button"
                            wire:click="toggleSumberFilter('piutang')"
                            class="btn btn-sm py-0 px-2 d-flex justify-content-between align-items-center text-start rounded-2 {{ $sumberFilter === 'piutang' ? 'btn-primary text-white fw-bold' : 'btn-light border' }}"
                            style="font-size: 0.72rem;"
                            title="Klik untuk saring Pelunasan Piutang"
                        >
                            <span>Piutang</span>
                            <span class="font-monospace fw-bold">Rp {{ number_format($totalPelunasanPiutang, 0, ',', '.') }}</span>
                        </button>
                        <button
                            type="button"
                            wire:click="toggleSumberFilter('kasir')"
                            class="btn btn-sm py-0 px-2 d-flex justify-content-between align-items-center text-start rounded-2 {{ $sumberFilter === 'kasir' ? 'btn-secondary text-white fw-bold' : 'btn-light border' }}"
                            style="font-size: 0.72rem;"
                            title="Klik untuk saring Pembayaran Kasir POS"
                        >
                            <span>Kasir POS</span>
                            <span class="font-monospace fw-semibold">Rp {{ number_format($totalKasirLangsung, 0, ',', '.') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Sleek Filter Card (Selaras dengan Daftar Pembelian) -->
    @php
        $advFilterCount = $this->activeAdvancedFilterCount();
    @endphp
    <div class="card mb-3 mb-md-4 border-0 shadow-sm overflow-hidden" x-data="{ showAdvanced: false }">
        <!-- Top Quick Filter Pills & Reset -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable gap-1 pb-1 pb-lg-0 flex-grow-1" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('semua')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $metodeFilter === '' && $sumberFilter === '' && $statusFilter === 'aktif' ? 'active bg-primary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            Semua Aktif
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('piutang')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $sumberFilter === 'piutang' && $statusFilter === 'aktif' ? 'active bg-info text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-journal-check me-1"></i>Pelunasan Piutang
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('kasir')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $sumberFilter === 'kasir' && $statusFilter === 'aktif' ? 'active bg-secondary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-shop me-1"></i>Kasir POS
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('tunai')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $metodeFilter === 'tunai' && $statusFilter === 'aktif' ? 'active bg-success text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-cash-coin me-1"></i>Tunai
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('transfer')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $metodeFilter === 'transfer' && $statusFilter === 'aktif' ? 'active bg-primary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-bank me-1"></i>Transfer Bank
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('dibatalkan')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'dibatalkan' ? 'active bg-danger text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-x-circle me-1"></i>Dibatalkan
                            @if ($totalDibatalkan > 0)
                                <span class="badge {{ $statusFilter === 'dibatalkan' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }} rounded-pill ms-1" style="font-size: 0.65rem;">{{ $totalDibatalkan }}</span>
                            @endif
                        </button>
                    </li>
                </ul>

                @if ($this->hasActiveFilters())
                    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <!-- Filter Controls -->
        <div class="card-body p-2 p-md-3">
            <!-- Baris Utama (Selalu Tampil): Search + Tanggal + Toggle Filter di HP/Tablet -->
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="d-flex gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="search"
                                class="form-control border-start-0 ps-0"
                                placeholder="Cari no bukti BY-..., faktur PJ-..., pelanggan, catatan bank..."
                            >
                            @if (filled($search))
                                <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>

                        <!-- Toggle Filter Lanjutan pada HP & Tablet (< 992px) -->
                        <button
                            type="button"
                            @click="showAdvanced = !showAdvanced"
                            class="btn btn-sm d-lg-none flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $advFilterCount > 0 ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
                        >
                            <i class="bi bi-sliders"></i>
                            <span>Filter</span>
                            @if ($advFilterCount > 0)
                                <span class="badge bg-white text-primary rounded-pill" style="font-size: 0.65rem;">{{ $advFilterCount }}</span>
                            @endif
                        </button>
                    </div>
                </div>

                <!-- Visual Date Range Picker -->
                <div class="col-12 col-lg-6 d-lg-flex align-items-center justify-content-lg-end" :class="showAdvanced ? 'd-flex' : 'd-none'">
                    <div class="w-100" style="max-width: 280px;">
                        <x-date-range-picker placeholder="Semua Tanggal" />
                    </div>
                </div>
            </div>

            <!-- Baris Filter Detail (Collapsible di HP/Tablet, Selalu Terbuka di Desktop) -->
            <div class="row g-2 align-items-center mt-2 pt-2 border-top d-lg-flex" :class="showAdvanced ? 'd-flex' : 'd-none'">
                <!-- Metode Filter -->
                <div class="col-6 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-credit-card"></i></span>
                        <select wire:model.live="metodeFilter" class="form-select border-start-0 ps-0">
                            <option value="">Metode: Semua</option>
                            @foreach ($metodeOptions as $metode)
                                <option value="{{ $metode->value }}">{{ $metode->label() }}</option>
                            @endforeach
                        </select>
                        @if (filled($metodeFilter))
                            <button type="button" wire:click="$set('metodeFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Sumber Filter -->
                <div class="col-6 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-diagram-3"></i></span>
                        <select wire:model.live="sumberFilter" class="form-select border-start-0 ps-0">
                            <option value="">Sumber: Semua</option>
                            <option value="piutang">Pelunasan Piutang</option>
                            <option value="kasir">Kasir Langsung (POS)</option>
                        </select>
                        @if (filled($sumberFilter))
                            <button type="button" wire:click="$set('sumberFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="col-12 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-shield-check"></i></span>
                        <select wire:model.live="statusFilter" class="form-select border-start-0 ps-0">
                            <option value="aktif">Status: Aktif</option>
                            <option value="dibatalkan">Status: Dibatalkan ({{ $totalDibatalkan }})</option>
                            <option value="semua">Status: Semua (Termasuk Batal)</option>
                        </select>
                        @if ($statusFilter !== 'aktif')
                            <button type="button" wire:click="$set('statusFilter', 'aktif')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Streamlined 7-Column Desktop/Tablet Table) -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0">Rincian Transaksi Pembayaran</h6>
                <span class="badge bg-light text-dark border">
                    Total: {{ $pembayarans->total() }} Data
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Tampilkan:</span>
                <select wire:model.live="perPage" class="form-select form-select-sm" style="width: 80px;">
                    <option value="10">10</option>
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                <div class="list-group list-group-flush">
                    @forelse ($pembayarans as $index => $pembayaran)
                        @php
                            $isCancelled = $pembayaran->trashed();
                            $isKasir = $pembayaran->is_kasir_langsung;
                            $sisaUnallocated = $pembayaran->sisa_belum_dialokasikan;
                        @endphp
                        <div class="list-group-item p-3 {{ $isCancelled ? 'bg-danger bg-opacity-10' : '' }}" wire:key="pay-mob-{{ $pembayaran->id }}">
                            <!-- Top Row: No. Pembayaran + Date & Time -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="text-muted small">#{{ $pembayarans->firstItem() + $index }}</span>
                                        <a href="{{ route('pembayaran.show', $pembayaran->id) }}" class="fw-bold text-decoration-none font-monospace {{ $isCancelled ? 'text-decoration-line-through text-danger' : 'text-primary' }}">
                                            {{ $pembayaran->no_pembayaran }}
                                        </a>
                                        @if ($isCancelled)
                                            <span class="badge bg-danger" style="font-size: 0.66rem;">DIBATALKAN</span>
                                        @endif
                                    </div>
                                    <div class="fw-semibold text-dark mt-1 text-truncate">{{ $pembayaran->pelanggan->nama ?? '-' }}</div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge {{ $pembayaran->metode->badgeClass() }}">
                                        {{ $pembayaran->metode->label() }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        {{ $pembayaran->tanggal->format('d/m/Y') }} &bull; {{ $pembayaran->created_at?->format('H:i') }}
                                    </div>
                                </div>
                            </div>

                            <!-- Amount & Invoice Badges Box -->
                            <div class="p-2 rounded-2 bg-light border mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                        @forelse ($pembayaran->alokasi->take(3) as $alok)
                                            @if ($alok->penjualan)
                                                <a href="{{ route('penjualan.show', $alok->penjualan->id) }}" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none font-monospace">
                                                    {{ $alok->penjualan->no_penjualan }}
                                                </a>
                                            @endif
                                        @empty
                                            @if (!$isCancelled)
                                                <span class="badge bg-secondary-subtle text-secondary">Tanpa Alokasi</span>
                                            @else
                                                <span class="small text-muted fst-italic">Alokasi dilepas</span>
                                            @endif
                                        @endforelse
                                        @if ($pembayaran->alokasi->count() > 3)
                                            <span class="badge bg-white text-dark border">+{{ $pembayaran->alokasi->count() - 3 }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        @if ($isKasir)
                                            <span class="badge bg-white text-secondary border" style="font-size: 0.68rem;">
                                                <i class="bi bi-shop me-1"></i>Kasir POS
                                            </span>
                                        @else
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">
                                                <i class="bi bi-journal-check me-1"></i>Pelunasan Piutang
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-end ms-auto">
                                    <div class="text-muted" style="font-size: 0.7rem;">Jumlah Bayar</div>
                                    <div class="fw-bold fs-6 font-monospace {{ $isCancelled ? 'text-muted text-decoration-line-through' : 'text-success' }}">
                                        Rp {{ number_format((float) $pembayaran->jumlah_bayar, 0, ',', '.') }}
                                    </div>
                                    @if (!$isCancelled && $sisaUnallocated > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">
                                            Titipan: Rp {{ number_format($sisaUnallocated, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if (filled($pembayaran->catatan) && !$isKasir)
                                <div class="small text-muted fst-italic mb-2 text-truncate">
                                    <i class="bi bi-chat-left-text me-1"></i>{{ $pembayaran->catatan }}
                                </div>
                            @endif

                            <!-- Footer Actions -->
                            <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
                                <span class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-person me-1"></i>{{ $pembayaran->user->name ?? ($pembayaran->creator->name ?? '-') }}
                                </span>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('pembayaran.show', $pembayaran->id) }}" class="btn btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </a>
                                    @if (!$isCancelled)
                                        <a href="{{ route('pembayaran.print.kuitansi', $pembayaran->id) }}" target="_blank" class="btn btn-outline-secondary" title="Kuitansi A4/A5">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <a href="{{ route('pembayaran.print.thermal', $pembayaran->id) }}" target="_blank" class="btn btn-outline-dark" title="Struk Thermal">
                                            <i class="bi bi-receipt"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 px-3 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            Tidak ada data pembayaran yang ditemukan sesuai filter pencarian.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 7 Columns -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th role="button" wire:click="sortBy('tanggal')" class="user-select-none text-nowrap">
                                <span>No. Bukti &amp; Waktu</span>
                                @if ($sortField === 'tanggal')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortBy('pelanggan')" class="user-select-none text-nowrap">
                                <span>Pelanggan</span>
                                @if ($sortField === 'pelanggan')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th>Faktur &amp; Sumber</th>
                            <th>Metode &amp; Info</th>
                            <th role="button" wire:click="sortBy('jumlah_bayar')" class="text-end user-select-none text-nowrap">
                                <span>Jumlah Bayar</span>
                                @if ($sortField === 'jumlah_bayar')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th class="text-end pe-3" style="width: 132px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pembayarans as $index => $pembayaran)
                            @php
                                $isCancelled = $pembayaran->trashed();
                                $isKasir = $pembayaran->is_kasir_langsung;
                                $sisaUnallocated = $pembayaran->sisa_belum_dialokasikan;
                            @endphp
                            <tr class="{{ $isCancelled ? 'table-danger bg-opacity-10' : '' }}" wire:key="pay-desk-{{ $pembayaran->id }}">
                                <td class="ps-3 text-muted small">{{ $pembayarans->firstItem() + $index }}</td>
                                <td class="text-nowrap">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <a href="{{ route('pembayaran.show', $pembayaran->id) }}" class="fw-bold text-decoration-none font-monospace {{ $isCancelled ? 'text-decoration-line-through text-danger' : 'text-primary' }}">
                                            {{ $pembayaran->no_pembayaran }}
                                        </a>
                                        @if ($isCancelled)
                                            <span class="badge bg-danger" style="font-size: 0.65rem;">DIBATALKAN</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $pembayaran->tanggal->format('d/m/Y') }}
                                        &bull; {{ $pembayaran->created_at?->format('H:i') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $pembayaran->pelanggan->nama ?? '-' }}</div>
                                    @if ($pembayaran->pelanggan?->tipe)
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                            {{ $pembayaran->pelanggan->tipe->label() }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                        @forelse ($pembayaran->alokasi->take(3) as $alok)
                                            @if ($alok->penjualan)
                                                <a
                                                    href="{{ route('penjualan.show', $alok->penjualan->id) }}"
                                                    class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none font-monospace"
                                                    style="font-size: 0.7rem;"
                                                    title="Alokasi: Rp {{ number_format((float) $alok->jumlah_dialokasikan, 0, ',', '.') }}"
                                                >
                                                    {{ $alok->penjualan->no_penjualan }}
                                                </a>
                                            @endif
                                        @empty
                                            @if (!$isCancelled)
                                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Tanpa Alokasi Faktur</span>
                                            @else
                                                <span class="small text-muted fst-italic">Alokasi dilepas (batal)</span>
                                            @endif
                                        @endforelse
                                        @if ($pembayaran->alokasi->count() > 3)
                                            <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                                +{{ $pembayaran->alokasi->count() - 3 }} faktur
                                            </span>
                                        @endif
                                    </div>
                                    <div>
                                        @if ($isKasir)
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                                <i class="bi bi-shop me-1"></i>Kasir Langsung
                                            </span>
                                        @else
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">
                                                <i class="bi bi-journal-check me-1"></i>Pelunasan Piutang
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="badge {{ $pembayaran->metode->badgeClass() }}" style="font-size: 0.7rem;">
                                            {{ $pembayaran->metode->label() }}
                                        </span>
                                        <span class="small text-muted" style="font-size: 0.72rem;" title="Diterima oleh">
                                            <i class="bi bi-person me-1"></i>{{ $pembayaran->user->name ?? ($pembayaran->creator->name ?? '-') }}
                                        </span>
                                    </div>
                                    @if (filled($pembayaran->catatan) && !$isKasir)
                                        <div class="small text-muted mt-1 text-truncate" style="max-width: 240px; font-size: 0.74rem;" title="{{ $pembayaran->catatan }}">
                                            {{ $pembayaran->catatan }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="fw-bold font-monospace {{ $isCancelled ? 'text-muted text-decoration-line-through' : 'text-success' }}">
                                        Rp {{ number_format((float) $pembayaran->jumlah_bayar, 2, ',', '.') }}
                                    </div>
                                    @if (!$isCancelled && $sisaUnallocated > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;" title="Sisa belum dialokasikan ke faktur">
                                            Belum alokasi: Rp {{ number_format($sisaUnallocated, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('pembayaran.show', $pembayaran->id) }}" class="btn btn-outline-primary" title="Lihat Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if (!$isCancelled)
                                            <a href="{{ route('pembayaran.print.kuitansi', $pembayaran->id) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Kuitansi A4/A5">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <a href="{{ route('pembayaran.print.thermal', $pembayaran->id) }}" target="_blank" class="btn btn-outline-dark" title="Cetak Struk Thermal">
                                                <i class="bi bi-receipt"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pembayaran yang ditemukan sesuai filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($pembayarans->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $pembayarans->links() }}
            </div>
        @endif
    </div>
</div>

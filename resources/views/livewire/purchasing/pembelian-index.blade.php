<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-sm-center mb-3 mb-md-4 flex-column flex-sm-row gap-2">
        <div>
            <h4 class="fw-bold mb-1">Daftar Pembelian</h4>
            <p class="text-muted small mb-0">Kelola dan pantau seluruh transaksi penerimaan barang dari supplier.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-sm-auto flex-shrink-0">
            @can('create_purchases')
                <a href="{{ route('pembelian.create') }}" class="btn btn-primary px-3 shadow-sm d-inline-flex align-items-center justify-content-center gap-2 flex-fill flex-sm-grow-0 text-nowrap">
                    <i class="bi bi-cart-plus"></i>
                    <span class="fw-semibold">Tambah Pembelian</span>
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

    <!-- KPI Summary Cards -->
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        <!-- Total Nilai Pembelian -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Total Nilai Pembelian</span>
                            <h5 class="fw-bold mb-0 text-primary text-truncate">
                                @can('view_purchase_prices')
                                    Rp {{ number_format($kpi['totalNilai'], 0, ',', '.') }}
                                @else
                                    <span class="text-muted fst-italic">Rp ***</span>
                                @endcan
                            </h5>
                        </div>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-cash-stack fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Transaksi -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Total Transaksi</span>
                            <h5 class="fw-bold mb-0 text-dark">
                                {{ number_format($kpi['totalTransaksi'], 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">Faktur/PO</span>
                            </h5>
                        </div>
                        <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-receipt fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Sisa Hutang Supplier (Klik = Filter Belum Lunas) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setQuickFilter('belum_lunas')"
                class="card shadow-sm h-100 {{ $statusPembayaranFilter === 'belum_lunas' ? 'border border-danger bg-danger-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk tampilkan semua faktur yang masih memiliki hutang (Tempo + DP)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">Sisa Hutang Supplier</span>
                            <h5 class="fw-bold mb-0 text-danger text-truncate">
                                @can('view_purchase_prices')
                                    Rp {{ number_format($kpi['totalHutang'], 0, ',', '.') }}
                                @else
                                    <span class="text-muted fst-italic">Rp ***</span>
                                @endcan
                            </h5>
                            <span class="text-muted d-none d-sm-block" style="font-size: 0.68rem;">
                                <i class="bi bi-funnel me-1"></i>Klik untuk lihat hutang
                            </span>
                        </div>
                        <div class="p-2 bg-danger-subtle text-danger rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-clock-history fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PO Menunggu Diterima (Klik = Filter PO & Parsial) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setQuickFilter('pending_receive')"
                class="card shadow-sm h-100 {{ in_array($statusFilter, ['ordered', 'partial', 'pending_receive'], true) ? 'border border-warning bg-warning-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk tampilkan semua PO yang masih menunggu kedatangan barang (Dipesan & Diterima Sebagian)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.72rem;">PO Menunggu Masuk</span>
                            <h5 class="fw-bold mb-0 text-warning">
                                {{ number_format($kpi['totalOrdered'], 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">PO</span>
                            </h5>
                            <span class="text-muted d-none d-sm-block" style="font-size: 0.68rem;">
                                <i class="bi bi-funnel me-1"></i>Dipesan &amp; Parsial
                            </span>
                        </div>
                        <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-box-arrow-in-down fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Antrean Beli Lewat / Ambil Langsung Supplier -->
    @if ($pendingBeliLewats->isNotEmpty())
        <div class="card border-warning shadow-sm mb-3 mb-md-4 overflow-hidden" x-data="{ openQueue: true }">
            <div class="card-header bg-warning-subtle border-bottom border-warning-subtle py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1 fw-bold">
                        <i class="bi bi-truck me-1"></i>{{ $pendingBeliLewats->count() }} Item
                    </span>
                    <div>
                        <h6 class="fw-bold mb-0 text-warning-emphasis" style="font-size: 0.9rem;">
                            Antrean Beli Lewat — Belum Dicatat Pembeliannya
                        </h6>
                        <small class="text-muted d-none d-md-inline" style="font-size: 0.75rem;">
                            Kekurangan stok dari nota penjualan yang diambil langsung ke supplier. Catat pembeliannya agar stok minus kembali 0 &amp; hutang supplier tercatat.
                        </small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @can('create_purchases')
                        @if (count($selectedBeliLewatIds) > 0)
                            <button
                                type="button"
                                wire:click="createPurchaseFromSelectedBeliLewat"
                                class="btn btn-primary btn-sm fw-semibold shadow-sm"
                            >
                                <i class="bi bi-cart-plus me-1"></i>Catat Pembelian Terpilih ({{ count($selectedBeliLewatIds) }})
                            </button>
                        @endif
                    @endcan
                    <button
                        type="button"
                        @click="openQueue = !openQueue"
                        class="btn btn-outline-secondary btn-sm bg-white py-1 px-2"
                        style="font-size: 0.76rem;"
                    >
                        <i class="bi" :class="openQueue ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                        <span x-text="openQueue ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
            </div>
            <div x-show="openQueue" x-cloak class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.84rem;">
                        <thead class="table-light">
                            <tr>
                                @can('create_purchases')
                                    <th class="ps-3 text-center" style="width: 36px;">
                                        <i class="bi bi-check2-square text-muted"></i>
                                    </th>
                                @endcan
                                <th class="{{ auth()->user()?->can('create_purchases') ? '' : 'ps-3' }}">Ref Nota Penjualan</th>
                                <th>Produk &amp; Gudang</th>
                                <th class="text-end">Qty Beli Lewat</th>
                                <th>Supplier (Info Kasir)</th>
                                @can('create_purchases')
                                    <th class="text-end pe-3" style="width: 195px;">Aksi</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingBeliLewats as $bl)
                                <tr>
                                    @can('create_purchases')
                                        <td class="ps-3 text-center">
                                            <input
                                                type="checkbox"
                                                class="form-check-input"
                                                value="{{ $bl->id }}"
                                                wire:model.live="selectedBeliLewatIds"
                                                title="Pilih untuk digabung dalam 1 faktur pembelian"
                                            >
                                        </td>
                                    @endcan
                                    <td class="{{ auth()->user()?->can('create_purchases') ? '' : 'ps-3' }}">
                                        <div class="fw-bold">
                                            @if ($bl->penjualan)
                                                <a href="{{ route('penjualan.show', $bl->penjualan->id) }}" class="text-decoration-none font-monospace">
                                                    {{ $bl->penjualan->no_penjualan }}
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted" style="font-size: 0.74rem;">
                                            {{ $bl->penjualan?->tanggal?->format('d/m/Y') ?? $bl->created_at?->format('d/m/Y') }}
                                            &bull; {{ $bl->penjualan?->pelanggan?->nama ?? 'Umum' }}
                                            @if (filled($bl->penjualan?->nama_sopir))
                                                <span class="d-inline-block text-dark">&bull; Sopir: {{ $bl->penjualan->nama_sopir }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $bl->produk?->nama ?? '-' }}</div>
                                        <div class="small text-muted" style="font-size: 0.74rem;">
                                            <span class="badge bg-light text-secondary border me-1">{{ $bl->gudang?->nama_gudang ?? '-' }}</span>
                                            Muat gudang: {{ $bl->getGudangBreakdownText() }}
                                            @if (filled($bl->catatan))
                                                <span class="d-block text-secondary fst-italic mt-1">“{{ $bl->catatan }}”</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fs-6 fw-bold">
                                            {{ $bl->getSupplierBreakdownText() }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($bl->supplier)
                                            <span class="fw-semibold text-dark">{{ $bl->supplier->nama_supplier }}</span>
                                        @else
                                            <span class="text-muted fst-italic small">Belum ditentukan</span>
                                        @endif
                                    </td>
                                    @can('create_purchases')
                                        <td class="text-end pe-3 text-nowrap">
                                            <a
                                                href="{{ route('pembelian.create', ['beli_lewat' => $bl->id]) }}"
                                                class="btn btn-warning btn-sm fw-semibold text-dark shadow-sm"
                                                style="font-size: 0.76rem;"
                                            >
                                                <i class="bi bi-cart-plus me-1"></i>Catat Pembelian
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="dismissBeliLewat({{ $bl->id }})"
                                                wire:confirm="Tutup antrean Beli Lewat ini tanpa membuat pembelian baru? (Gunakan jika pembeliannya sudah dicatat manual atau batal diambil di supplier)."
                                                class="btn btn-outline-secondary btn-sm ms-1"
                                                style="font-size: 0.76rem;"
                                                title="Tutup / Abaikan antrean ini"
                                            >
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Unified Sleek Filter Card (Compact di Tablet dengan Filter Lanjutan Collapsible) -->
    @php
        $advFilterCount = $this->activeAdvancedFilterCount();
    @endphp
    <div class="card mb-3 mb-md-4 border-0 shadow-sm overflow-hidden" x-data="{ showAdvanced: false }">
        <!-- Top Status Filter Pills & Reset -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable gap-1 pb-1 pb-lg-0 flex-grow-1" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('semua')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ empty($statusFilter) && empty($statusPembayaranFilter) ? 'active bg-primary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            Semua
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('ordered')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'ordered' ? 'active bg-warning text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-hourglass-split me-1"></i>Dipesan (PO)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('partial')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'partial' ? 'active bg-info text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                            title="PO yang baru sebagian barangnya diterima di gudang"
                        >
                            <i class="bi bi-truck-flatbed me-1"></i>Diterima Sebagian
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('received')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'received' ? 'active bg-success text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-box-arrow-in-down me-1"></i>Diterima
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('belum_lunas')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusPembayaranFilter === 'belum_lunas' ? 'active bg-danger text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                            title="Semua faktur yang masih memiliki sisa hutang (Tempo + DP)"
                        >
                            <i class="bi bi-clock-history me-1"></i>Belum Lunas (Hutang)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('sebagian')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusPembayaranFilter === 'sebagian' ? 'active bg-info text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-pie-chart-fill me-1"></i>DP / Sebagian
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('cancelled')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'cancelled' ? 'active bg-secondary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-x-circle me-1"></i>Dibatalkan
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
            <!-- Baris Utama (Selalu Tampil): Search + Tanggal Cepat + Toggle Filter di HP/Tablet -->
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="d-flex gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="search"
                                class="form-control border-start-0 ps-0"
                                placeholder="Cari no faktur, surat jalan, plat, supplier, produk..."
                            >
                            @if ($search)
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

            <!-- Baris Filter Detail (Collapsible pada HP/Tablet, Selalu Terbuka di Desktop) -->
            <div class="row g-2 align-items-center mt-2 pt-2 border-top d-lg-flex" :class="showAdvanced ? 'd-flex' : 'd-none'">
                <!-- Supplier Filter -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-truck"></i></span>
                        <select wire:model.live="supplierFilter" class="form-select border-start-0 ps-0">
                            <option value="">Semua Supplier</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->nama_supplier }}</option>
                            @endforeach
                        </select>
                        @if ($supplierFilter)
                            <button type="button" wire:click="$set('supplierFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Gudang Filter -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-building"></i></span>
                        <select wire:model.live="gudangFilter" class="form-select border-start-0 ps-0">
                            <option value="">Semua Gudang</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @if ($gudangFilter)
                            <button type="button" wire:click="$set('gudangFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Status Barang Detail Dropdown -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-box-seam"></i></span>
                        <select wire:model.live="statusFilter" class="form-select border-start-0 ps-0">
                            <option value="">Status Barang: Semua</option>
                            <option value="pending_receive">Menunggu Masuk (PO + Parsial)</option>
                            <option value="ordered">Dipesan (PO)</option>
                            <option value="partial">Diterima Sebagian</option>
                            <option value="received">Diterima Penuh (Gudang)</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                        @if ($statusFilter)
                            <button type="button" wire:click="$set('statusFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Status Bayar Detail Dropdown (Sinkron 3 Skema + Belum Lunas) -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-wallet2"></i></span>
                        <select wire:model.live="statusPembayaranFilter" class="form-select border-start-0 ps-0">
                            <option value="">Status Bayar: Semua</option>
                            <option value="belum_lunas">Belum Lunas (Tempo + DP)</option>
                            <option value="tempo">Tempo (Belum Bayar)</option>
                            <option value="sebagian">DP / Sebagian</option>
                            <option value="lunas">Lunas</option>
                        </select>
                        @if ($statusPembayaranFilter)
                            <button type="button" wire:click="$set('statusPembayaranFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0">Rincian Transaksi Pembelian</h6>
                <span class="badge bg-light text-dark border">
                    Total: {{ $pembelians->total() }} Data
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
                    @forelse ($pembelians as $index => $pembelian)
                        <div class="list-group-item p-3">
                            <!-- Top Row: Document No, Date & Status Badges -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="text-muted small">#{{ $pembelians->firstItem() + $index }}</span>
                                        <a href="{{ route('pembelian.show', $pembelian->id) }}" class="fw-bold text-primary text-decoration-none font-monospace">
                                            {{ $pembelian->no_pembelian }}
                                        </a>
                                    </div>
                                    <small class="text-muted d-block">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $pembelian->tanggal->format('d/m/Y') }}
                                        @if ($pembelian->isOrdered())
                                            <span class="text-warning ms-1"><i class="bi bi-hourglass-split"></i> Dipesan</span>
                                        @elseif ($pembelian->isPartial())
                                            <span class="text-info-emphasis ms-1"><i class="bi bi-truck-flatbed"></i> Masuk {{ $pembelian->persentaseDiterima() }}%</span>
                                        @elseif ($pembelian->tanggal_diterima)
                                            <span class="text-success ms-1"><i class="bi bi-check2-circle"></i> Masuk {{ $pembelian->tanggal_diterima->format('d/m/Y') }}</span>
                                        @endif
                                    </small>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                    <span class="badge {{ $pembelian->status?->badgeClass() ?? 'bg-secondary' }}">
                                        {{ $pembelian->status?->label() ?? ucfirst($pembelian->status?->value ?? 'Diterima') }}
                                    </span>
                                    <span class="badge {{ $pembelian->status_pembayaran?->badgeClass() ?? 'bg-secondary' }}">
                                        {{ $pembelian->status_pembayaran?->label() ?? ucfirst($pembelian->status_pembayaran?->value ?? 'Lunas') }}
                                    </span>
                                </div>
                            </div>

                            <!-- Supplier & Logistics Badges -->
                            <div class="mb-2">
                                <div class="fw-bold text-dark">
                                    <i class="bi bi-truck me-1 text-primary"></i>{{ $pembelian->supplier->nama_supplier ?? '-' }}
                                </div>
                                @if ($pembelian->no_faktur_supplier || $pembelian->no_surat_jalan || $pembelian->no_kontainer || $pembelian->no_polisi)
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if ($pembelian->no_faktur_supplier)
                                            <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                                <i class="bi bi-file-earmark-text text-primary me-1"></i>{{ $pembelian->no_faktur_supplier }}
                                            </span>
                                        @endif
                                        @if ($pembelian->no_surat_jalan)
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                                                <i class="bi bi-truck me-1"></i>{{ $pembelian->no_surat_jalan }}
                                            </span>
                                        @endif
                                        @if ($pembelian->no_kontainer)
                                            <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.68rem;">
                                                <i class="bi bi-box-seam me-1"></i>{{ $pembelian->no_kontainer }}
                                            </span>
                                        @endif
                                        @if ($pembelian->no_polisi)
                                            <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.68rem;">
                                                {{ $pembelian->no_polisi }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Financial Box -->
                            <div class="bg-light rounded-2 p-2 mb-2 border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Total Nilai</span>
                                    @can('view_purchase_prices')
                                        <span class="fw-bold text-dark font-monospace">Rp {{ number_format((float) $pembelian->total, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </div>
                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">
                                        Sisa Hutang
                                        @if ($pembelian->tanggal_jatuh_tempo && !$pembelian->isLunas())
                                            (TOP: {{ $pembelian->tanggal_jatuh_tempo->format('d/m/Y') }})
                                        @endif
                                    </span>
                                    @can('view_purchase_prices')
                                        @if ((float) $pembelian->sisa_hutang > 0)
                                            <span class="fw-bold text-danger font-monospace">Rp {{ number_format((float) $pembelian->sisa_hutang, 0, ',', '.') }}</span>
                                        @elseif ($pembelian->isOrdered() && !$pembelian->isLunas())
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Estimasi PO</span>
                                        @elseif ($pembelian->isCancelled())
                                            <span class="badge bg-secondary-subtle text-secondary">Batal</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">Lunas</span>
                                        @endif
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2">
                                <a href="{{ route('pembelian.show', $pembelian->id) }}" class="btn btn-sm btn-outline-primary flex-fill">
                                    <i class="bi bi-eye me-1"></i>Detail Pembelian
                                </a>
                                @if ($pembelian->isOrdered())
                                    @can('update', $pembelian)
                                        <a href="{{ route('pembelian.edit', $pembelian->id) }}" class="btn btn-sm btn-outline-warning flex-fill">
                                            <i class="bi bi-pencil me-1"></i>Edit PO
                                        </a>
                                    @endcan
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 px-3 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            Tidak ada data pembelian yang ditemukan sesuai filter pencarian.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 7 Columns for Tablet Comfort -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th>No. Referensi / Dokumen</th>
                            <th role="button" wire:click="sortBy('tanggal')" class="user-select-none text-nowrap">
                                <span>Tanggal</span>
                                @if ($sortField === 'tanggal')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortBy('supplier')" class="user-select-none text-nowrap">
                                <span>Supplier</span>
                                @if ($sortField === 'supplier')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th class="text-center text-nowrap">Status</th>
                            <th role="button" wire:click="sortBy('total')" class="text-end user-select-none text-nowrap">
                                <span>Total &amp; Hutang</span>
                                @if ($sortField === 'total')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th class="text-end pe-3" style="width: 96px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pembelians as $index => $pembelian)
                            <tr>
                                <td class="ps-3 text-muted small">{{ $pembelians->firstItem() + $index }}</td>
                                <td>
                                    <a href="{{ route('pembelian.show', $pembelian->id) }}" class="fw-bold text-decoration-none font-monospace">
                                        {{ $pembelian->no_pembelian }}
                                    </a>
                                    @if ($pembelian->no_faktur_supplier || $pembelian->no_surat_jalan || $pembelian->no_kontainer || $pembelian->no_polisi)
                                        <div class="small mt-1 d-flex flex-wrap gap-1">
                                            @if ($pembelian->no_faktur_supplier)
                                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;" title="No Faktur Supplier">
                                                    <i class="bi bi-file-earmark-text text-primary me-1"></i>{{ $pembelian->no_faktur_supplier }}
                                                </span>
                                            @endif
                                            @if ($pembelian->no_surat_jalan)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;" title="No Surat Jalan">
                                                    <i class="bi bi-truck text-secondary me-1"></i>{{ $pembelian->no_surat_jalan }}
                                                </span>
                                            @endif
                                            @if ($pembelian->no_kontainer)
                                                <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.68rem;" title="No Kontainer">
                                                    <i class="bi bi-box-seam me-1"></i>{{ $pembelian->no_kontainer }}
                                                </span>
                                            @endif
                                            @if ($pembelian->no_polisi)
                                                <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.68rem;" title="Plat Nomor">
                                                    {{ $pembelian->no_polisi }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $pembelian->tanggal->format('d/m/Y') }}</div>
                                    @if ($pembelian->isOrdered())
                                        <div class="small text-warning" style="font-size: 0.73rem;"><i class="bi bi-hourglass-split me-1"></i>Dipesan</div>
                                    @elseif ($pembelian->isPartial())
                                        <div class="small text-info-emphasis fw-semibold" style="font-size: 0.73rem;"><i class="bi bi-truck-flatbed me-1"></i>Masuk {{ $pembelian->persentaseDiterima() }}%</div>
                                    @elseif ($pembelian->tanggal_diterima)
                                        <div class="small text-success" style="font-size: 0.73rem;"><i class="bi bi-check2-circle me-1"></i>Masuk {{ $pembelian->tanggal_diterima->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $pembelian->supplier->nama_supplier ?? '-' }}</span>
                                    @if ($pembelian->supplier?->kontak)
                                        <div class="small text-muted" style="font-size: 0.74rem;">
                                            <i class="bi bi-telephone me-1"></i>{{ $pembelian->supplier->kontak }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-column align-items-center gap-1">
                                        <span class="badge {{ $pembelian->status?->badgeClass() ?? 'bg-secondary' }}" style="font-size: 0.72rem;">
                                            {{ $pembelian->status?->label() ?? ucfirst($pembelian->status?->value ?? 'Diterima') }}
                                        </span>
                                        <span class="badge {{ $pembelian->status_pembayaran?->badgeClass() ?? 'bg-secondary' }}" style="font-size: 0.7rem;">
                                            {{ $pembelian->status_pembayaran?->label() ?? ucfirst($pembelian->status_pembayaran?->value ?? 'Lunas') }}
                                        </span>
                                        @if ($pembelian->tanggal_jatuh_tempo && !$pembelian->isLunas())
                                            <span class="text-muted text-nowrap" style="font-size: 0.68rem;">
                                                TOP: {{ $pembelian->tanggal_jatuh_tempo->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('view_purchase_prices')
                                        <div class="fw-bold font-monospace text-dark">
                                            Rp {{ number_format((float) $pembelian->total, 2, ',', '.') }}
                                        </div>
                                        @if ((float) $pembelian->sisa_hutang > 0)
                                            <div class="small text-danger fw-semibold font-monospace" style="font-size: 0.74rem;">
                                                Sisa: Rp {{ number_format((float) $pembelian->sisa_hutang, 2, ',', '.') }}
                                            </div>
                                        @elseif ($pembelian->isOrdered() && !$pembelian->isLunas())
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;">Estimasi PO</span>
                                        @elseif ($pembelian->isCancelled())
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.66rem;">Batal</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.66rem;">Lunas</span>
                                        @endif
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('pembelian.show', $pembelian->id) }}" class="btn btn-outline-primary" title="Lihat Detail">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </a>
                                        @if ($pembelian->isOrdered())
                                            @can('update', $pembelian)
                                                <a href="{{ route('pembelian.edit', $pembelian->id) }}" class="btn btn-outline-warning" title="Edit Surat Pesanan (PO)">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pembelian yang ditemukan sesuai filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($pembelians->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $pembelians->links() }}
            </div>
        @endif
    </div>
</div>

<div>
    <style>
        @media print {
            #sidebar-wrapper, .sidebar-overlay, #topbar, .btn, .card-footer, .input-group, select, .d-print-none, .modal, .modal-backdrop {
                display: none !important;
            }
            #main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .content-body {
                padding: 0 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .table {
                width: 100% !important;
                font-size: 11px !important;
            }
            .print-header {
                display: block !important;
            }
        }
        .print-header {
            display: none;
        }
        .metric-card-interactive {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            cursor: pointer;
        }
        .metric-card-interactive:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08) !important;
        }
    </style>

    <!-- Print Header (Only visible on paper print) -->
    <div class="print-header mb-4 text-center">
        <h3 class="fw-bold mb-1">LAPORAN STOK FISIK SAAT INI</h3>
        <p class="text-muted small mb-1">Natural Gypsum &amp; PVC &bull; Dicetak: {{ now()->translatedFormat('d F Y, H:i') }}</p>
        @if(filled($filterGudang))
            <p class="small fw-semibold mb-0">Lokasi: {{ $gudangs->firstWhere('id', $filterGudang)?->nama_gudang ?? 'Gudang Terpilih' }}</p>
        @else
            <p class="small fw-semibold mb-0">Lokasi: Seluruh Gudang</p>
        @endif
    </div>

    <!-- Page Header (Screen) -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2 d-print-none">
        <div>
            <h4 class="fw-bold mb-1">Stok Saat Ini</h4>
            <p class="text-muted small mb-0">Monitor kuantitas stok fisik aktual per gudang, ambang batas minimum, dan status ketersediaan barang.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary" title="Cetak data stok saat ini">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>
            <button
                type="button"
                wire:click="exportExcel"
                wire:loading.attr="disabled"
                class="btn btn-outline-success"
                title="Unduh data stok dalam format Excel (.xlsx)"
            >
                <span wire:loading.remove wire:target="exportExcel"><i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel</span>
                <span wire:loading wire:target="exportExcel"><span class="spinner-border spinner-border-sm me-1" role="status"></span>Membuat Excel...</span>
            </button>
            <a href="{{ route('stok.mutasi.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-clock-history me-1"></i>Lihat Mutasi Stok
            </a>
        </div>
    </div>

    <!-- Symmetric Interactive KPI Metric Cards -->
    <div class="row row-cols-2 {{ $canViewPurchasePrices ? 'row-cols-md-3 row-cols-xl-5' : 'row-cols-xl-4' }} g-2 g-md-3 mb-3 mb-md-4 d-print-none">
        <!-- Total SKU Card -->
        <div class="col">
            <div
                role="button"
                wire:click="filterByStatus('')"
                class="card shadow-sm h-100 metric-card-interactive {{ $filterStatus === '' ? 'border border-primary bg-primary-subtle bg-opacity-10' : 'border-0' }}"
                title="Klik untuk tampilkan semua status stok"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total SKU</span>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-boxes fs-6"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-dark">{{ number_format($metrics['totalSku'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Jenis Barang Aktif</span>
                </div>
            </div>
        </div>

        <!-- Total Unit Fisik Card -->
        <div class="col">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Unit Fisik</span>
                        <div class="p-2 bg-info-subtle text-info-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-layers-fill fs-6"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-dark text-truncate">{{ number_format($metrics['totalFisik'], 2, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Akumulasi Kuantitas</span>
                </div>
            </div>
        </div>

        <!-- Stok Menipis Card (Interactive) -->
        <div class="col">
            <div
                role="button"
                wire:click="filterByStatus('menipis')"
                class="card shadow-sm h-100 metric-card-interactive {{ $filterStatus === 'menipis' ? 'border border-warning bg-warning-subtle bg-opacity-25' : 'border-0' }}"
                title="Klik untuk filter barang menipis"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Stok Menipis</span>
                        <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-exclamation-triangle-fill fs-6"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-warning-emphasis">{{ number_format($metrics['totalMenipis'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">&le; Batas Minimum</span>
                </div>
            </div>
        </div>

        <!-- Stok Habis Card (Interactive) -->
        <div class="col">
            <div
                role="button"
                wire:click="filterByStatus('habis')"
                class="card shadow-sm h-100 metric-card-interactive {{ $filterStatus === 'habis' ? 'border border-danger bg-danger-subtle bg-opacity-25' : 'border-0' }}"
                title="Klik untuk filter barang habis/kosong"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Stok Habis</span>
                        <div class="p-2 bg-danger-subtle text-danger rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-x-circle-fill fs-6"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-danger">{{ number_format($metrics['totalHabis'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Stok &le; 0 (Kosong)</span>
                </div>
            </div>
        </div>

        <!-- Nilai Aset Stok (Only for users who can view purchase prices) -->
        @if ($canViewPurchasePrices)
            <div class="col col-12 col-md">
                <div class="card border-0 shadow-sm h-100 bg-success-subtle bg-opacity-50">
                    <div class="card-body p-2 p-sm-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="text-success-emphasis small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Estimasi Valuasi Aset</span>
                            <div class="p-2 bg-success bg-opacity-25 text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                                <i class="bi bi-cash-stack fs-6"></i>
                            </div>
                        </div>
                        <h5 class="fw-bold mb-0 font-monospace text-success text-truncate" title="Rp {{ number_format($metrics['totalNilaiAset'], 0, ',', '.') }}">
                            Rp {{ number_format($metrics['totalNilaiAset'], 0, ',', '.') }}
                        </h5>
                        <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Valuasi Harga Pokok</span>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Unified Sleek Filter Card (Selaras dengan Daftar Pembelian & Pembayaran) -->
    @php
        $advFilterCount = $this->activeAdvancedFilterCount();
    @endphp
    <div class="card mb-3 mb-md-4 border-0 shadow-sm overflow-hidden d-print-none" x-data="{ showAdvanced: false }">
        <!-- Top Status Quick Filter Pills & Reset -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable gap-1 pb-1 pb-lg-0 flex-grow-1" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="filterByStatus('')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterStatus === '' ? 'active bg-primary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            Semua
                            <span class="badge {{ $filterStatus === '' ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }} rounded-pill ms-1" style="font-size: 0.65rem;">{{ number_format($metrics['totalSku'], 0, ',', '.') }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="filterByStatus('aman')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterStatus === 'aman' ? 'active bg-success text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-check-circle me-1"></i>Aman
                            <span class="badge {{ $filterStatus === 'aman' ? 'bg-white text-success' : 'bg-success-subtle text-success' }} rounded-pill ms-1" style="font-size: 0.65rem;">{{ number_format($metrics['totalAman'], 0, ',', '.') }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="filterByStatus('menipis')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterStatus === 'menipis' ? 'active bg-warning text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-exclamation-triangle me-1"></i>Menipis
                            <span class="badge {{ $filterStatus === 'menipis' ? 'bg-dark text-warning' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill ms-1" style="font-size: 0.65rem;">{{ number_format($metrics['totalMenipis'], 0, ',', '.') }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="filterByStatus('habis')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterStatus === 'habis' ? 'active bg-danger text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-x-circle me-1"></i>Habis
                            <span class="badge {{ $filterStatus === 'habis' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }} rounded-pill ms-1" style="font-size: 0.65rem;">{{ number_format($metrics['totalHabis'], 0, ',', '.') }}</span>
                        </button>
                    </li>
                </ul>

                @if ($hasActiveFilters)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap"
                        title="Kembalikan semua filter ke pengaturan awal"
                    >
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <div class="card-body p-2 p-md-3">
            <!-- Baris Utama (Selalu Tampil): Search + Toggle Filter di HP/Tablet -->
            <div class="row g-2 align-items-center">
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="search"
                                class="form-control border-start-0 ps-0"
                                placeholder="Cari kode katalog, nama barang, ukuran spesifikasi..."
                            >
                            @if(filled($search))
                                <button
                                    type="button"
                                    wire:click="$set('search', '')"
                                    class="btn btn-outline-secondary border-start-0 border text-muted"
                                    title="Hapus teks pencarian"
                                >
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
            </div>

            <!-- Baris Filter Detail (Collapsible di HP/Tablet, Selalu Terbuka di Desktop) -->
            <div class="row g-2 align-items-center mt-2 pt-2 border-top d-lg-flex" :class="showAdvanced ? 'd-flex' : 'd-none'">
                <!-- Gudang -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-building text-primary"></i></span>
                        <select wire:model.live="filterGudang" class="form-select border-start-0 ps-0">
                            <option value="">Semua Gudang</option>
                            @foreach ($gudangs as $gudang)
                                <option value="{{ $gudang->id }}">{{ $gudang->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @if (filled($filterGudang))
                            <button type="button" wire:click="$set('filterGudang', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Kategori -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-grid text-info"></i></span>
                        <select wire:model.live="filterKategori" class="form-select border-start-0 ps-0">
                            <option value="">Semua Kategori</option>
                            @foreach ($rootKategoris as $root)
                                @if ($root->children->isNotEmpty())
                                    <optgroup label="{{ $root->nama_kategori }}">
                                        <option value="{{ $root->id }}">&bull; Semua {{ $root->nama_kategori }}</option>
                                        @foreach ($root->children as $child)
                                            <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;↳ {{ $child->nama_kategori }}</option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $root->id }}">{{ $root->nama_kategori }}</option>
                                @endif
                            @endforeach
                        </select>
                        @if (filled($filterKategori))
                            <button type="button" wire:click="$set('filterKategori', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Merek -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-tag text-warning"></i></span>
                        <select wire:model.live="filterMerek" class="form-select border-start-0 ps-0">
                            <option value="">Semua Merek</option>
                            @foreach ($mereks as $merek)
                                <option value="{{ $merek->id }}">{{ $merek->nama_merek }}</option>
                            @endforeach
                        </select>
                        @if (filled($filterMerek))
                            <button type="button" wire:click="$set('filterMerek', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Status Stok -->
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-shield-check text-success"></i></span>
                        <select wire:model.live="filterStatus" class="form-select border-start-0 ps-0">
                            <option value="">Status: Semua</option>
                            @foreach ($statusOptions as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @if (filled($filterStatus))
                            <button type="button" wire:click="$set('filterStatus', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Active Filter Chips (Instant individual dismissal) -->
            @if ($hasActiveFilters)
                <div class="d-flex align-items-center gap-1 flex-wrap mt-2 pt-2 border-top small">
                    <span class="text-muted me-1"><i class="bi bi-funnel-fill text-primary"></i> Filter Aktif:</span>
                    @if(filled($search))
                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-1 px-2">
                            <span>Teks: "{{ $search }}"</span>
                            <button type="button" wire:click="$set('search', '')" class="btn-close p-0 m-0" style="font-size: 0.5rem;" title="Hapus pencarian ini"></button>
                        </span>
                    @endif
                    @if(filled($filterGudang))
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle d-flex align-items-center gap-1 py-1 px-2">
                            <span>Gudang: {{ $gudangs->firstWhere('id', $filterGudang)?->nama_gudang }}</span>
                            <button type="button" wire:click="$set('filterGudang', '')" class="btn-close p-0 m-0" style="font-size: 0.5rem;" title="Hapus filter gudang"></button>
                        </span>
                    @endif
                    @if(filled($filterKategori))
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-flex align-items-center gap-1 py-1 px-2">
                            <span>Kategori: {{ $kategoris->firstWhere('id', $filterKategori)?->nama_kategori }}</span>
                            <button type="button" wire:click="$set('filterKategori', '')" class="btn-close p-0 m-0" style="font-size: 0.5rem;" title="Hapus filter kategori"></button>
                        </span>
                    @endif
                    @if(filled($filterMerek))
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-flex align-items-center gap-1 py-1 px-2">
                            <span>Merek: {{ $mereks->firstWhere('id', $filterMerek)?->nama_merek }}</span>
                            <button type="button" wire:click="$set('filterMerek', '')" class="btn-close p-0 m-0" style="font-size: 0.5rem;" title="Hapus filter merek"></button>
                        </span>
                    @endif
                    @if(filled($filterStatus))
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle d-flex align-items-center gap-1 py-1 px-2">
                            <span>Status: {{ ucfirst($filterStatus) }}</span>
                            <button type="button" wire:click="$set('filterStatus', '')" class="btn-close p-0 m-0" style="font-size: 0.5rem;" title="Hapus filter status"></button>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Streamlined 7-Column Desktop/Tablet Table) -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <!-- Standardized Table Card Header -->
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 d-print-none">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="fw-bold mb-0">Daftar Stok Fisik</h6>
                <span class="badge bg-light text-dark border">
                    Total: {{ number_format($stoks->total(), 0, ',', '.') }} Produk
                </span>
                @if ($isConsolidated)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none d-sm-inline-block" style="font-size: 0.7rem;">
                        <i class="bi bi-buildings me-1"></i>Konsolidasi Semua Gudang
                    </span>
                @else
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-none d-sm-inline-block" style="font-size: 0.7rem;">
                        <i class="bi bi-building me-1"></i>{{ $gudangs->firstWhere('id', $filterGudang)?->nama_gudang }}
                    </span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="d-flex align-items-center gap-1">
                    <span class="small text-muted d-none d-sm-inline text-nowrap">Urut:</span>
                    <select wire:model.live="sortBy" class="form-select form-select-sm" style="width: auto; min-width: 155px;">
                        <option value="terbaru">Terakhir Diperbarui</option>
                        <option value="stok_asc">Stok: Sedikit &rarr; Banyak</option>
                        <option value="stok_desc">Stok: Banyak &rarr; Sedikit</option>
                        <option value="nama_asc">Nama Produk (A &rarr; Z)</option>
                        <option value="nama_desc">Nama Produk (Z &rarr; A)</option>
                        <option value="kode_asc">Kode Katalog (A &rarr; Z)</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span class="small text-muted d-none d-sm-inline">Tampilkan:</span>
                    <select wire:model.live="perPage" class="form-select form-select-sm" style="width: 78px;">
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none d-print-none">
                <div class="list-group list-group-flush">
                    @forelse ($stoks as $index => $item)
                        @php
                            $produk = $isConsolidated ? $item : $item->produk;
                            $qty = $isConsolidated ? (float) ($item->total_stok ?? 0) : (float) $item->jumlah;
                            $min = (float) $produk->stok_minimum;
                            $status = $isConsolidated
                                ? \App\Domains\Inventory\Enums\StatusStok::determine($qty, $min)
                                : $item->status;
                            $isNegative = $qty < 0;
                            $isEmpty = $qty == 0;
                            $isCritical = $qty > 0 && $qty <= $min;
                            $produkId = $produk->id;
                        @endphp
                        <div class="list-group-item p-3 {{ ($isNegative || $isEmpty) ? 'bg-danger-subtle bg-opacity-10' : ($isCritical ? 'bg-warning-subtle bg-opacity-10' : '') }}" wire:key="stok-mob-{{ $produkId }}-{{ $isConsolidated ? 'all' : $item->gudang_id }}">
                            <!-- Top Row: Image, SKU, Status & Product Name -->
                            <div class="d-flex align-items-start gap-2 mb-2">
                                @if ($produk->foto)
                                    <div
                                        role="button"
                                        @click="$dispatch('open-image-lightbox', {
                                            url: {{ \Illuminate\Support\Js::from($produk->foto_url ?? asset('storage/' . $produk->foto)) }},
                                            nama: {{ \Illuminate\Support\Js::from($produk->nama) }},
                                            kode: {{ \Illuminate\Support\Js::from($produk->kode_katalog) }},
                                            kategori: {{ \Illuminate\Support\Js::from($produk->kategori?->nama_kategori) }},
                                            ukuran: {{ \Illuminate\Support\Js::from($produk->ukuran) }},
                                            harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $produk->harga_jual, 0, ',', '.')) }},
                                            satuan: {{ \Illuminate\Support\Js::from($produk->satuan?->label()) }},
                                            detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', ['id' => $produkId, 'from' => 'stok'])) }}
                                        })"
                                        class="position-relative overflow-hidden rounded border flex-shrink-0"
                                        style="width: 48px; height: 48px; cursor: pointer;"
                                    >
                                        <img src="{{ $produk->foto_url ?? asset('storage/' . $produk->foto) }}" alt="{{ $produk->nama }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                                    </div>
                                @else
                                    <div class="rounded bg-light border d-flex align-items-center justify-content-center text-secondary flex-shrink-0" style="width: 48px; height: 48px;">
                                        <i class="bi bi-box-seam fs-6"></i>
                                    </div>
                                @endif
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="text-muted small">#{{ $stoks->firstItem() + $index }}</span>
                                            <span class="badge bg-light text-dark border font-monospace fw-semibold">
                                                {{ $produk->kode_katalog }}
                                            </span>
                                        </div>
                                        <span class="badge {{ $status->badgeClass() }}">
                                            {{ $status->label() }}
                                        </span>
                                    </div>
                                    <a href="{{ route('master.produk.show', ['id' => $produkId, 'from' => 'stok']) }}" class="fw-bold text-dark text-decoration-none d-block">
                                        {{ $produk->nama }}
                                    </a>
                                    @if ($produk->ukuran)
                                        <small class="text-muted d-block">Ukuran: {{ $produk->ukuran }}</small>
                                    @endif
                                </div>
                            </div>

                            <!-- Category, Brand & Warehouse Info -->
                            <div class="d-flex align-items-center flex-wrap gap-1 mb-2">
                                <span class="badge bg-light text-dark border">
                                    {{ $produk->kategori->nama_kategori ?? '-' }}
                                </span>
                                @if ($produk->merek)
                                    <span class="badge bg-secondary-subtle text-secondary border">
                                        {{ $produk->merek->nama_merek }}
                                    </span>
                                @endif
                                @if ($isConsolidated)
                                    @php
                                        $activeStoks = $produk->stok->filter(fn ($s) => (float) $s->jumlah != 0);
                                    @endphp
                                    @if ($activeStoks->isEmpty())
                                        <span class="badge bg-secondary-subtle text-secondary border">Belum Ada Stok</span>
                                    @elseif ($activeStoks->count() === 1)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="bi bi-building me-1"></i>{{ $activeStoks->first()->gudang->nama_gudang }}
                                        </span>
                                    @else
                                        <button type="button" wire:click="openDetailModal({{ $produkId }})" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none">
                                            <i class="bi bi-buildings me-1"></i>{{ $activeStoks->count() }} Gudang (Detail)
                                        </button>
                                    @endif
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi bi-building me-1"></i>{{ $item->gudang->nama_gudang }}
                                    </span>
                                @endif
                            </div>

                            <!-- Stock & Valuation Summary Box -->
                            <div class="bg-light rounded-2 p-2 mb-2 border d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Stok Fisik (Min: {{ number_format($min, 0, ',', '.') }})</span>
                                    <span class="fw-bold font-monospace fs-6 {{ $isNegative ? 'text-danger' : 'text-dark' }}">
                                        {{ number_format($qty, 2, ',', '.') }} {{ $produk->satuan->value }}
                                    </span>
                                    @if ($isNegative)
                                        <div class="mt-1">
                                            <span class="badge bg-danger text-white" style="font-size: 0.68rem;">
                                                <i class="bi bi-exclamation-octagon-fill me-1"></i>Minus (Perlu Restock)
                                            </span>
                                        </div>
                                    @elseif ($qty != 0)
                                        @php $konversi = $produk->getKonversiFisik($qty); @endphp
                                        @if ($konversi['has_conversion'] && filled($konversi['badge_text']))
                                            <small class="d-block text-primary fw-semibold" style="font-size: 0.7rem;">
                                                <i class="bi bi-box-seam me-1"></i>{{ $konversi['badge_text'] }}
                                            </small>
                                        @endif
                                    @endif
                                </div>
                                @if ($canViewPurchasePrices)
                                    <div class="text-end">
                                        <span class="text-muted d-block" style="font-size: 0.7rem;">Estimasi Nilai</span>
                                        <span class="fw-bold text-dark font-monospace">
                                            Rp {{ number_format($qty * (float)$produk->harga_beli, 0, ',', '.') }}
                                        </span>
                                        <small class="text-muted d-block" style="font-size: 0.68rem;">@ Rp {{ number_format((float)$produk->harga_beli, 0, ',', '.') }}</small>
                                    </div>
                                @endif
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-1">
                                <button type="button" wire:click="openDetailModal({{ $produkId }})" class="btn btn-sm btn-outline-secondary flex-fill">
                                    <i class="bi bi-diagram-3 me-1"></i>Gudang
                                </button>
                                <a href="{{ route('stok.mutasi.index', $isConsolidated ? ['filterProduk' => $produkId, 'from' => 'stok'] : ['filterProduk' => $produkId, 'filterGudang' => $item->gudang_id, 'from' => 'stok']) }}" class="btn btn-sm btn-outline-primary flex-fill">
                                    <i class="bi bi-clock-history me-1"></i>Mutasi
                                </a>
                                <a href="{{ route('master.produk.show', ['id' => $produkId, 'from' => 'stok']) }}" class="btn btn-sm btn-outline-info flex-fill">
                                    <i class="bi bi-eye me-1"></i>Produk
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 px-3">
                            <div class="text-muted">
                                <i class="bi bi-boxes display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">Tidak ada data stok yang sesuai dengan filter.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px & Print) — Streamlined 7 Columns (6 for non-Owner) -->
            <div class="table-responsive d-none d-md-block d-print-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th role="button" wire:click="toggleSortColumn('nama')" class="user-select-none" style="min-width: 260px;">
                                <span>Produk &amp; Kategori</span>
                                @if ($sortBy === 'nama_asc')
                                    <i class="bi bi-arrow-up text-primary"></i>
                                @elseif ($sortBy === 'nama_desc')
                                    <i class="bi bi-arrow-down text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th style="min-width: 145px;">Gudang</th>
                            <th role="button" wire:click="toggleSortColumn('stok')" class="text-end text-nowrap user-select-none" style="min-width: 140px;">
                                <span>Stok Fisik &amp; Min</span>
                                @if ($sortBy === 'stok_asc')
                                    <i class="bi bi-arrow-up text-primary"></i>
                                @elseif ($sortBy === 'stok_desc')
                                    <i class="bi bi-arrow-down text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th class="text-center text-nowrap" style="width: 110px;">Status</th>
                            @if ($canViewPurchasePrices)
                                <th class="text-end text-nowrap" style="min-width: 135px;">Estimasi Nilai</th>
                            @endif
                            <th class="text-end pe-3 d-print-none text-nowrap" style="width: 126px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stoks as $index => $item)
                            @php
                                $produk = $isConsolidated ? $item : $item->produk;
                                $qty = $isConsolidated ? (float) ($item->total_stok ?? 0) : (float) $item->jumlah;
                                $min = (float) $produk->stok_minimum;
                                $status = $isConsolidated
                                    ? \App\Domains\Inventory\Enums\StatusStok::determine($qty, $min)
                                    : $item->status;
                                $isNegative = $qty < 0;
                                $isEmpty = $qty == 0;
                                $isCritical = $qty > 0 && $qty <= $min;
                                $rowClass = ($isNegative || $isEmpty) ? 'table-danger bg-opacity-10' : ($isCritical ? 'table-warning bg-opacity-10' : '');
                                $produkId = $produk->id;
                            @endphp
                            <tr class="{{ $rowClass }}" wire:key="stok-desk-{{ $produkId }}-{{ $isConsolidated ? 'all' : $item->gudang_id }}">
                                <td class="ps-3 text-muted small">{{ $stoks->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-start gap-2">
                                        <!-- Thumbnail Foto Produk (Instant Alpine Lightbox — Zero Delay) -->
                                        @if ($produk->foto)
                                            <div
                                                role="button"
                                                @click="$dispatch('open-image-lightbox', {
                                                    url: {{ \Illuminate\Support\Js::from($produk->foto_url ?? asset('storage/' . $produk->foto)) }},
                                                    nama: {{ \Illuminate\Support\Js::from($produk->nama) }},
                                                    kode: {{ \Illuminate\Support\Js::from($produk->kode_katalog) }},
                                                    kategori: {{ \Illuminate\Support\Js::from($produk->kategori?->nama_kategori) }},
                                                    ukuran: {{ \Illuminate\Support\Js::from($produk->ukuran) }},
                                                    harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $produk->harga_jual, 0, ',', '.')) }},
                                                    satuan: {{ \Illuminate\Support\Js::from($produk->satuan?->label()) }},
                                                    detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', ['id' => $produkId, 'from' => 'stok'])) }}
                                                })"
                                                class="position-relative overflow-hidden rounded border flex-shrink-0 mt-1"
                                                style="width: 42px; height: 42px; cursor: pointer;"
                                                title="Klik untuk memperbesar foto {{ $produk->nama }}"
                                            >
                                                <img
                                                    src="{{ $produk->foto_url ?? asset('storage/' . $produk->foto) }}"
                                                    alt="{{ $produk->nama }}"
                                                    class="w-100 h-100 object-fit-cover"
                                                    loading="lazy"
                                                >
                                                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center bg-dark bg-opacity-50 text-white"
                                                     style="opacity: 0; transition: opacity 0.15s ease-in-out;"
                                                     onmouseenter="this.style.opacity='1'"
                                                     onmouseleave="this.style.opacity='0'">
                                                    <i class="bi bi-zoom-in" style="font-size: 0.85rem;"></i>
                                                </div>
                                            </div>
                                        @else
                                            <div
                                                class="rounded bg-light border d-flex align-items-center justify-content-center text-secondary flex-shrink-0 mt-1"
                                                style="width: 42px; height: 42px;"
                                                title="Tanpa Foto"
                                            >
                                                <i class="bi bi-box-seam fs-6"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a
                                                href="{{ route('master.produk.show', ['id' => $produkId, 'from' => 'stok']) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="fw-semibold text-dark text-decoration-none d-block"
                                                title="Lihat Detail Master Produk (Buka di tab baru)"
                                            >
                                                {{ $produk->nama }} <i class="bi bi-box-arrow-up-right text-muted small ms-1" style="font-size: 0.7rem;"></i>
                                            </a>
                                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">
                                                    {{ $produk->kode_katalog }}
                                                </span>
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                                    {{ $produk->kategori->nama_kategori ?? '-' }}
                                                </span>
                                                @if ($produk->merek)
                                                    <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.68rem;">
                                                        {{ $produk->merek->nama_merek }}
                                                    </span>
                                                @endif
                                                @if ($produk->ukuran)
                                                    <span class="small text-muted" style="font-size: 0.72rem;">&bull; {{ $produk->ukuran }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($isConsolidated)
                                        @php
                                            $activeStoks = $produk->stok->filter(fn ($s) => (float) $s->jumlah != 0);
                                        @endphp
                                        @if ($activeStoks->isEmpty())
                                            <span class="badge bg-secondary-subtle text-secondary border">
                                                <i class="bi bi-dash-circle me-1"></i>Belum Ada Stok
                                            </span>
                                        @elseif ($activeStoks->count() === 1)
                                            @php $single = $activeStoks->first(); @endphp
                                            <span class="fw-medium text-dark small">
                                                <i class="bi bi-building me-1 text-secondary"></i>{{ $single->gudang->nama_gudang }}
                                            </span>
                                        @else
                                            <div class="d-flex flex-column gap-1">
                                                <button
                                                    type="button"
                                                    wire:click="openDetailModal({{ $produkId }})"
                                                    class="btn btn-sm btn-link text-decoration-none p-0 text-start d-inline-flex align-items-center gap-1"
                                                    title="Klik untuk melihat rincian stok tiap gudang"
                                                >
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        <i class="bi bi-buildings me-1"></i>{{ $activeStoks->count() }} Gudang
                                                    </span>
                                                    <i class="bi bi-info-circle text-primary" style="font-size: 0.72rem;"></i>
                                                </button>
                                                <div class="small text-muted" style="font-size: 0.73rem; line-height: 1.3;">
                                                    @foreach ($activeStoks as $s)
                                                        <span class="me-2 text-nowrap">
                                                            <span class="text-secondary">{{ $s->gudang->nama_gudang }}:</span>
                                                            <span class="fw-semibold text-dark font-monospace">{{ number_format((float) $s->jumlah, 0, ',', '.') }}</span>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <span class="fw-medium text-dark small">
                                            <i class="bi bi-building me-1 text-secondary"></i>{{ $item->gudang->nama_gudang }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div>
                                        <span class="fw-bold font-monospace fs-6 {{ $isNegative ? 'text-danger' : 'text-dark' }}">
                                            {{ number_format($qty, 2, ',', '.') }}
                                        </span>
                                        <span class="text-muted small">{{ $produk->satuan->value }}</span>
                                    </div>
                                    <div class="text-muted font-monospace" style="font-size: 0.72rem;">
                                        Min: {{ number_format($min, 2, ',', '.') }}
                                    </div>
                                    @if ($isNegative)
                                        <div class="mt-1">
                                            <span class="badge bg-danger text-white py-1 px-2" style="font-size: 0.68rem;">
                                                <i class="bi bi-exclamation-octagon-fill me-1"></i>Minus (Perlu Restock)
                                            </span>
                                        </div>
                                    @elseif ($qty != 0)
                                        @php
                                            $konversi = $produk->getKonversiFisik($qty);
                                        @endphp
                                        @if ($konversi['has_conversion'] && filled($konversi['badge_text']))
                                            <div class="mt-1" title="Estimasi fisik di gudang & kemasan">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal text-nowrap" style="font-size: 0.7rem;">
                                                    <i class="bi bi-box-seam me-1"></i>{{ $konversi['badge_text'] }}
                                                </span>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $status->badgeClass() }} px-2 py-1">
                                        {{ $status->label() }}
                                    </span>
                                    @if ($min > 0)
                                        @php
                                            $ratio = min(100, max(0, round(($qty / $min) * 100)));
                                            $progressColor = $qty > $min ? 'bg-success' : ($qty > 0 ? 'bg-warning' : 'bg-danger');
                                        @endphp
                                        <div class="progress mt-1 mx-auto" style="height: 4px; width: 64px;" title="Ketersediaan: {{ $ratio }}% dari batas minimum">
                                            <div class="progress-bar {{ $progressColor }}" style="width: {{ $ratio }}%"></div>
                                        </div>
                                    @endif
                                </td>
                                @if ($canViewPurchasePrices)
                                    <td class="text-end text-nowrap">
                                        <div class="fw-semibold text-dark font-monospace">
                                            Rp {{ number_format($qty * (float)$produk->harga_beli, 0, ',', '.') }}
                                        </div>
                                        <small class="text-muted font-monospace d-block" style="font-size: 0.72rem;">@ Rp {{ number_format((float)$produk->harga_beli, 0, ',', '.') }}</small>
                                    </td>
                                @endif
                                <td class="text-end pe-3 d-print-none text-nowrap">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $produkId }})"
                                            class="btn btn-outline-secondary"
                                            title="Rincian Multi-Gudang"
                                        >
                                            <i class="bi bi-diagram-3"></i>
                                        </button>
                                        <a
                                            href="{{ route('stok.mutasi.index', $isConsolidated ? ['filterProduk' => $produkId, 'from' => 'stok'] : ['filterProduk' => $produkId, 'filterGudang' => $item->gudang_id, 'from' => 'stok']) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-outline-primary"
                                            title="{{ $isConsolidated ? 'Riwayat Mutasi Barang (Semua Gudang)' : 'Riwayat Mutasi Barang di Gudang Ini' }} (Buka di tab baru)"
                                        >
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                        <a
                                            href="{{ route('master.produk.show', ['id' => $produkId, 'from' => 'stok']) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-outline-info"
                                            title="Buka Master Produk (Buka di tab baru)"
                                        >
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewPurchasePrices ? '7' : '6' }}" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-boxes display-4 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0">Tidak ada data stok yang sesuai dengan filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($stoks->hasPages())
            <div class="card-footer bg-white border-0 py-3 d-print-none">
                {{ $stoks->links() }}
            </div>
        @endif
    </div>

    <!-- Enhanced Multi-Warehouse Detail Modal with Direct Actions -->
    @if ($isDetailModalOpen && $selectedProduk)
        @php
            $modalKonversi = $totalCrossWarehouseStock > 0
                ? $selectedProduk->getKonversiFisik($totalCrossWarehouseStock)
                : null;
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light py-2 py-sm-3 px-3 px-sm-4">
                        <div class="min-w-0 pe-2">
                            <h5 class="modal-title fw-bold mb-0">Rincian Stok Lintas Gudang</h5>
                            <small class="text-muted font-monospace d-block text-truncate">{{ $selectedProduk->kode_katalog }} &mdash; {{ $selectedProduk->nama }}</small>
                        </div>
                        <button type="button" wire:click="closeDetailModal" class="btn-close flex-shrink-0" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3 p-sm-4">
                        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3 py-2 px-3 flex-wrap gap-2">
                            <div>
                                <span class="text-muted small d-block">Total Akumulasi Stok Seluruh Gudang:</span>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold fs-5 font-monospace {{ $totalCrossWarehouseStock < 0 ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format($totalCrossWarehouseStock, 2, ',', '.') }} {{ $selectedProduk->satuan->value }}
                                    </span>
                                    @if ($modalKonversi && $modalKonversi['has_conversion'] && filled($modalKonversi['badge_text']))
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="bi bi-box-seam me-1"></i>{{ $modalKonversi['badge_text'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-sm-end">
                                <span class="text-muted small d-block">Ambang Batas Minimum:</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace">
                                    {{ number_format((float)$selectedProduk->stok_minimum, 2, ',', '.') }} {{ $selectedProduk->satuan->value }}
                                </span>
                            </div>
                        </div>

                        @if (! empty($variantMatrix['has_variants']))
                            <div class="card border border-primary-subtle bg-light-subtle mb-3">
                                <div class="card-header bg-primary-subtle bg-opacity-50 py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span class="fw-bold text-primary small">
                                        <i class="bi bi-rulers me-1"></i>Stok Varian Panjang Motif: {{ $variantMatrix['motif_label'] }}
                                    </span>
                                    <span class="badge bg-white text-primary border border-primary-subtle" style="font-size: 0.7rem;">
                                        {{ count($variantMatrix['variants']) }} Ukuran (klik untuk lihat gudang)
                                    </span>
                                </div>
                                <div class="list-group list-group-flush">
                                    @foreach ($variantMatrix['variants'] as $v)
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $v['id'] }})"
                                            class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2 {{ $v['is_current'] ? 'bg-primary-subtle border-start border-4 border-primary' : '' }}"
                                        >
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="badge {{ $v['is_current'] ? 'bg-primary text-white' : 'bg-dark text-white' }} font-monospace" style="min-width: 44px;">
                                                        {{ $v['length_label'] }}
                                                    </span>
                                                    <span class="fw-semibold small text-dark text-truncate">{{ $v['nama'] }}</span>
                                                    @if ($v['is_current'])
                                                        <span class="badge bg-white text-primary border border-primary-subtle" style="font-size: 0.65rem;">Sedang Dibuka</span>
                                                    @endif
                                                </div>
                                                @if (! empty($v['gudangs']))
                                                    <div class="text-muted mt-1 d-flex flex-wrap gap-2" style="font-size: 0.72rem;">
                                                        @foreach ($v['gudangs'] as $gRow)
                                                            <span><i class="bi bi-building me-1"></i>{{ $gRow['nama_gudang'] }}: <strong class="text-dark">{{ $gRow['stok_label'] }}</strong></span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="text-end flex-shrink-0">
                                                <span class="badge {{ $v['total_stok'] <= 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace">
                                                    {{ $v['total_stok'] <= 0 ? 'Habis (0)' : $v['stok_label'] }}
                                                </span>
                                                <div class="text-muted font-monospace mt-1" style="font-size: 0.7rem;">
                                                    Rp {{ number_format($v['harga_jual'], 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Mobile Compact Card List (< 768px) -->
                        <div class="d-md-none">
                            <div class="list-group">
                                @foreach ($warehouseBreakdown as $row)
                                    <div class="list-group-item p-2 px-3">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <div class="fw-bold text-dark text-truncate">
                                                <i class="bi bi-building me-1 text-secondary"></i>{{ $row['gudang'] }}
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <span class="font-monospace fw-bold {{ $row['jumlah'] < 0 ? 'text-danger' : 'text-dark' }}">
                                                    {{ number_format($row['jumlah'], 2, ',', '.') }} {{ $selectedProduk->satuan->value }}
                                                </span>
                                                <span class="badge {{ $row['status']->badgeClass() }}">
                                                    {{ $row['status']->label() }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <small class="text-muted text-truncate d-block" style="max-width: 58%;" title="{{ $row['lokasi'] }}">
                                                <i class="bi bi-geo-alt me-1"></i>{{ $row['lokasi'] ?: '-' }}
                                            </small>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                @can('create', App\Domains\Inventory\Models\TransferGudang::class)
                                                    @if ($row['jumlah'] > 0)
                                                        <a
                                                            href="{{ route('transfer.create', ['from_gudang_id' => $row['gudang_id'], 'produk_id' => $selectedProduk->id]) }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="btn btn-sm btn-outline-success py-0 px-2"
                                                            style="font-size: 0.72rem;"
                                                        >
                                                            <i class="bi bi-arrow-right-circle me-1"></i>Transfer
                                                        </a>
                                                    @endif
                                                @endcan
                                                <a
                                                    href="{{ route('stok.mutasi.index', ['filterProduk' => $selectedProduk->id, 'filterGudang' => $row['gudang_id'], 'from' => 'stok']) }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2"
                                                    style="font-size: 0.72rem;"
                                                >
                                                    <i class="bi bi-clock-history me-1"></i>Mutasi
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Desktop & Tablet Table (>= 768px) -->
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-nowrap ps-3">Nama Gudang</th>
                                        <th>Lokasi</th>
                                        <th class="text-end text-nowrap">Kuantitas Stok</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-3 text-nowrap" style="width: 200px;">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($warehouseBreakdown as $row)
                                        <tr>
                                            <td class="fw-semibold text-nowrap ps-3">
                                                <i class="bi bi-building me-1 text-secondary"></i>{{ $row['gudang'] }}
                                            </td>
                                            <td class="text-muted small">
                                                <div class="text-truncate" style="max-width: 210px;" title="{{ $row['lokasi'] }}">
                                                    {{ $row['lokasi'] ?: '-' }}
                                                </div>
                                            </td>
                                            <td class="text-end font-monospace fw-bold text-nowrap {{ $row['jumlah'] < 0 ? 'text-danger' : 'text-dark' }}">
                                                {{ number_format($row['jumlah'], 2, ',', '.') }} {{ $selectedProduk->satuan->value }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $row['status']->badgeClass() }}">
                                                    {{ $row['status']->label() }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-3 text-nowrap">
                                                <div class="d-flex justify-content-end gap-1">
                                                    @can('create', App\Domains\Inventory\Models\TransferGudang::class)
                                                        @if ($row['jumlah'] > 0)
                                                            <a
                                                                href="{{ route('transfer.create', ['from_gudang_id' => $row['gudang_id'], 'produk_id' => $selectedProduk->id]) }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="btn btn-sm btn-outline-success py-0 px-2"
                                                                style="font-size: 0.74rem;"
                                                                title="Transfer keluar dari {{ $row['gudang'] }} (Tab Baru)"
                                                            >
                                                                <i class="bi bi-arrow-right-circle me-1"></i>Transfer
                                                            </a>
                                                        @endif
                                                    @endcan
                                                    <a
                                                        href="{{ route('stok.mutasi.index', ['filterProduk' => $selectedProduk->id, 'filterGudang' => $row['gudang_id'], 'from' => 'stok']) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="btn btn-sm btn-outline-primary py-0 px-2"
                                                        style="font-size: 0.74rem;"
                                                        title="Lihat Riwayat Mutasi di {{ $row['gudang'] }} (Tab Baru)"
                                                    >
                                                        <i class="bi bi-clock-history me-1"></i>Mutasi
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-3 px-sm-4 d-flex justify-content-between flex-wrap gap-2">
                        <div class="d-flex gap-2 flex-wrap">
                            @can('create', App\Domains\Inventory\Models\TransferGudang::class)
                                <a
                                    href="{{ route('transfer.create', ['produk_id' => $selectedProduk->id]) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-primary"
                                    title="Buat Transfer Antar Gudang untuk produk ini (Tab Baru)"
                                >
                                    <i class="bi bi-arrow-repeat me-1"></i>Transfer Antar Gudang
                                </a>
                            @endcan
                            <a
                                href="{{ route('master.produk.show', ['id' => $selectedProduk->id, 'from' => 'stok']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-sm btn-outline-info"
                                title="Buka Master Produk di tab baru"
                            >
                                <i class="bi bi-box-arrow-up-right me-1"></i>Detail Produk
                            </a>
                        </div>
                        <button type="button" wire:click="closeDetailModal" class="btn btn-sm btn-secondary">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Backwards-Compatible Fallback Image Lightbox Modal -->
    @if ($isImageModalOpen && $imageModalProduk)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.75); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                    <div class="modal-header bg-light border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="badge bg-primary font-monospace">{{ $imageModalProduk->kode_katalog }}</span>
                            <h6 class="modal-title fw-bold text-dark text-truncate mb-0" title="{{ $imageModalProduk->nama }}">
                                {{ $imageModalProduk->nama }}
                            </h6>
                            @if ($imageModalProduk->kategori)
                                <span class="badge bg-light text-dark border d-none d-sm-inline-block">{{ $imageModalProduk->kategori->nama_kategori }}</span>
                            @endif
                        </div>
                        <button type="button" wire:click="closeImageModal" class="btn-close" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-0 text-center bg-dark d-flex align-items-center justify-content-center position-relative" style="min-height: 380px; max-height: 70vh;">
                        <img
                            src="{{ $imageModalProduk->foto_url }}"
                            alt="{{ $imageModalProduk->nama }}"
                            class="img-fluid p-2"
                            style="max-height: 68vh; object-fit: contain; user-select: none;"
                        >
                        <a
                            href="{{ $imageModalProduk->foto_url }}"
                            target="_blank"
                            class="btn btn-sm btn-dark bg-opacity-75 text-white position-absolute top-0 end-0 m-3 border shadow-sm"
                            title="Buka gambar di tab baru dengan ukuran asli"
                        >
                            <i class="bi bi-box-arrow-up-right me-1"></i>Ukuran Penuh
                        </a>
                    </div>

                    <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small text-muted">
                            @if ($imageModalProduk->ukuran)
                                <span class="me-3"><i class="bi bi-aspect-ratio me-1"></i>{{ $imageModalProduk->ukuran }}</span>
                            @endif
                            <span class="fw-bold text-success fs-6">
                                Rp {{ number_format($imageModalProduk->harga_jual, 0, ',', '.') }}
                            </span>
                            <span class="text-secondary">/ {{ $imageModalProduk->satuan->label() }}</span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('master.produk.show', ['id' => $imageModalProduk->id, 'from' => 'stok']) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i>Detail Produk (Tab Baru)
                            </a>
                            <button type="button" wire:click="closeImageModal" class="btn btn-sm btn-secondary">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

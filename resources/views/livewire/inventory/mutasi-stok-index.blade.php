<div>
    <style>
        @media print {
            .no-print, .btn, .pagination, .card-header, .alert, .modal, .modal-backdrop {
                display: none !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table {
                font-size: 11px !important;
                width: 100% !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                background: #fff !important;
                font-size: 12px !important;
            }
        }
        .print-only {
            display: none;
        }
        .kpi-card {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08) !important;
        }
    </style>

    <!-- Print Only Header -->
    <div class="print-only mb-4 pb-2 border-bottom">
        <h3 class="fw-bold mb-1">LAPORAN MUTASI STOK</h3>
        <p class="text-muted small mb-0">Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB | Operator: {{ auth()->user()->name ?? 'Staff' }}</p>
    </div>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2 no-print">
        <div>
            <h4 class="fw-bold mb-1">Riwayat Mutasi Stok</h4>
            <p class="text-muted small mb-0">Audit trail seluruh pergerakan barang masuk, keluar, transfer, dan penyesuaian stok secara kronologis.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(request()->query('from') === 'stok')
                <a href="{{ route('stok.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Stok Saat Ini
                </a>
            @else
                <a href="{{ route('stok.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-layers me-1"></i>Lihat Stok Saat Ini
                </a>
            @endif

            <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>

            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" class="btn btn-outline-success">
                <span wire:loading.remove wire:target="exportExcel"><i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel</span>
                <span wire:loading wire:target="exportExcel">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Menyiapkan File...
                </span>
            </button>
        </div>
    </div>

    <!-- Movement KPI Metric Cards (Interactive) -->
    <div class="row g-2 g-md-3 mb-3 mb-md-4 no-print">
        <!-- Total Mutasi Transaksi -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="filterByArah('')"
                class="card shadow-sm h-100 kpi-card {{ $filterArah === '' ? 'border border-primary bg-primary-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk tampilkan semua pergerakan"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Mutasi Transaksi</span>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-dark">{{ number_format($metrics['totalMutasi'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Baris pergerakan tercatat</span>
                </div>
            </div>
        </div>

        <!-- Total Barang Masuk (+) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="filterByArah('masuk')"
                class="card shadow-sm h-100 kpi-card {{ $filterArah === 'masuk' ? 'border border-success bg-success-subtle bg-opacity-25' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk filter hanya barang masuk (+)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Barang Masuk (+)</span>
                        <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-arrow-down-left-circle fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-success text-truncate">+{{ number_format($metrics['totalMasuk'], 2, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Unit masuk bertambah</span>
                </div>
            </div>
        </div>

        <!-- Total Barang Keluar (-) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="filterByArah('keluar')"
                class="card shadow-sm h-100 kpi-card {{ $filterArah === 'keluar' ? 'border border-danger bg-danger-subtle bg-opacity-25' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk filter hanya barang keluar (-)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Barang Keluar (-)</span>
                        <div class="p-2 bg-danger-subtle text-danger rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-arrow-up-right-circle fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-danger text-truncate">-{{ number_format($metrics['totalKeluar'], 2, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Unit keluar berkurang</span>
                </div>
            </div>
        </div>

        <!-- Net Pergerakan Bersih -->
        @php
            $isNetPositive = $metrics['netPergerakan'] >= 0;
        @endphp
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Net Pergerakan Bersih</span>
                        <div class="p-2 {{ $isNetPositive ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning-emphasis' }} rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi {{ $isNetPositive ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' }} fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-truncate {{ $isNetPositive ? 'text-primary' : 'text-warning-emphasis' }}">
                        {{ $isNetPositive ? '+' : '' }}{{ number_format($metrics['netPergerakan'], 2, ',', '.') }}
                    </h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Selisih arus stok</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Sleek Filter Card -->
    @php
        $advFilterCount = $this->activeAdvancedFilterCount();
    @endphp
    <div class="card mb-3 mb-md-4 border-0 shadow-sm overflow-hidden no-print" x-data="{ showAdvanced: false }">
        <!-- Top Quick Filter Pills & Reset -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable gap-1 pb-1 pb-lg-0 flex-grow-1" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('semua')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ empty($filterArah) && empty($filterJenis) ? 'active bg-primary text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            Semua
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('masuk')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterArah === 'masuk' && empty($filterJenis) ? 'active bg-success text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-arrow-down-left me-1"></i>Masuk (+)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('keluar')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterArah === 'keluar' && empty($filterJenis) ? 'active bg-danger text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-arrow-up-right me-1"></i>Keluar (-)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('pembelian_masuk')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenis === 'pembelian_masuk' ? 'active bg-success text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-cart-plus me-1"></i>Pembelian
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('penjualan_keluar')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenis === 'penjualan_keluar' ? 'active bg-danger text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-cart-check me-1"></i>Penjualan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('transfer')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenis === 'transfer' ? 'active bg-info text-dark fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-arrow-repeat me-1"></i>Transfer
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setQuickFilter('penyesuaian_opname')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenis === 'penyesuaian_opname' ? 'active bg-dark text-white fw-bold shadow-xs' : 'text-secondary bg-light-subtle border' }}"
                        >
                            <i class="bi bi-clipboard-check me-1"></i>Opname
                        </button>
                    </li>
                </ul>

                @if ($this->hasActiveFilters)
                    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                    </button>
                @endif
            </div>
        </div>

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
                                placeholder="Cari nomor referensi, nama produk, kode katalog..."
                            >
                            @if(filled($search))
                                <button class="btn btn-outline-secondary border-start-0 border text-muted" type="button" wire:click="$set('search', '')" title="Bersihkan pencarian">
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
                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-arrow-down-up"></i></span>
                        <select wire:model.live="filterArah" class="form-select border-start-0 ps-0">
                            <option value="">Arah: Semua</option>
                            <option value="masuk">Barang Masuk (+)</option>
                            <option value="keluar">Barang Keluar (-)</option>
                        </select>
                        @if (filled($filterArah))
                            <button type="button" wire:click="$set('filterArah', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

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

                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-tag text-info"></i></span>
                        <select wire:model.live="filterJenis" class="form-select border-start-0 ps-0">
                            <option value="">Jenis: Semua</option>
                            @foreach ($jenisOptions as $jenis)
                                <option value="{{ $jenis->value }}">{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                        @if (filled($filterJenis))
                            <button type="button" wire:click="$set('filterJenis', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-person"></i></span>
                        <select wire:model.live="filterUser" class="form-select border-start-0 ps-0">
                            <option value="">Operator: Semua</option>
                            @foreach ($users as $usr)
                                <option value="{{ $usr->id }}">{{ $usr->name }}</option>
                            @endforeach
                        </select>
                        @if (filled($filterUser))
                            <button type="button" wire:click="$set('filterUser', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Active Filter Chips Bar -->
            @if($this->hasActiveFilters)
                <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top small">
                    <span class="text-muted me-1"><i class="bi bi-funnel-fill text-primary me-1"></i>Filter Aktif:</span>

                    @if(filled($search))
                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Pencarian: "<strong>{{ $search }}</strong>"</span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('search', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($startDate) || filled($endDate))
                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Periode: {{ $startDate ?: 'Awal' }} s/d {{ $endDate ?: 'Sekarang' }}</span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('startDate', ''); $set('endDate', '');" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($filterArah))
                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Arah: <strong>{{ $filterArah === 'masuk' ? 'Barang Masuk (+)' : 'Barang Keluar (-)' }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('filterArah', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($filterGudang))
                        @php $gudangAktif = $gudangs->firstWhere('id', $filterGudang); @endphp
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Gudang: <strong>{{ $gudangAktif->nama_gudang ?? '-' }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('filterGudang', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($filterJenis))
                        @php $jenisEnum = \App\Domains\Inventory\Enums\JenisMutasiStok::tryFrom($filterJenis); @endphp
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Jenis: <strong>{{ $jenisEnum ? $jenisEnum->label() : $filterJenis }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('filterJenis', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($filterUser))
                        @php $userAktif = $users->firstWhere('id', $filterUser); @endphp
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Operator: <strong>{{ $userAktif->name ?? '-' }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('filterUser', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if($selectedFilterProduk)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Produk: <strong>{{ $selectedFilterProduk->nama }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('filterProduk', '')" aria-label="Close"></button>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Streamlined 7-Column Desktop/Tablet Table) -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0">Log Pergerakan Stok</h6>
                <span class="badge bg-light text-dark border">
                    Total: {{ number_format($mutasis->total(), 0, ',', '.') }} Data
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Tampilkan:</span>
                <select wire:model.live="perPage" class="form-select form-select-sm" style="width: 80px;">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none no-print">
                <div class="list-group list-group-flush">
                    @forelse ($mutasis as $index => $mutasi)
                        @php
                            $qty = (float) $mutasi->jumlah;
                            $isPositive = $qty > 0;
                            $docUrl = $this->getDocumentUrl($mutasi);
                        @endphp
                        <div class="list-group-item p-3" wire:key="mutasi-mob-{{ $mutasi->id }}">
                            <!-- Top Row: Number, Badge, Date & Mutation Qty -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                        <span class="text-muted small">#{{ $mutasis->firstItem() + $index }}</span>
                                        <span class="badge {{ $mutasi->jenis->badgeClass() }}">
                                            {{ $mutasi->jenis->label() }}
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $mutasi->tanggal ? $mutasi->tanggal->translatedFormat('d/m/Y H:i') : '-' }} WIB
                                    </small>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="fw-bold font-monospace fs-6 {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                        {{ $isPositive ? '+' : '' }}{{ number_format($qty, 2, ',', '.') }}
                                    </span>
                                    <small class="text-muted d-block">{{ $mutasi->produk->satuan->value ?? '' }}</small>
                                </div>
                            </div>

                            <!-- Product & Warehouse Info -->
                            <div class="bg-light rounded-2 p-2 mb-2 border">
                                <div class="fw-bold text-dark">{{ $mutasi->produk->nama ?? '-' }}</div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-1 small">
                                    <span class="text-muted font-monospace">{{ $mutasi->produk->kode_katalog ?? '-' }}</span>
                                    <span class="text-secondary"><i class="bi bi-building me-1"></i>{{ $mutasi->gudang->nama_gudang ?? '-' }}</span>
                                </div>
                            </div>

                            <!-- Footer: Reference, Operator & Detail Button -->
                            <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
                                <div class="d-flex align-items-center flex-wrap gap-1 min-w-0">
                                    @if ($docUrl)
                                        <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="badge bg-light text-primary border text-decoration-none font-monospace">
                                            {{ $mutasi->referensi }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    @else
                                        <span class="badge bg-light text-dark border font-monospace">
                                            {{ $mutasi->referensi }}
                                        </span>
                                    @endif
                                    <span class="text-muted" style="font-size: 0.72rem;">&bull; {{ $mutasi->user->name ?? 'Sistem' }}</span>
                                </div>
                                <button type="button" wire:click="openDetailModal({{ $mutasi->id }})" class="btn btn-sm btn-outline-secondary flex-shrink-0">
                                    <i class="bi bi-info-circle me-1"></i>Detail
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 px-3">
                            <div class="text-muted">
                                <i class="bi bi-clock-history display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">Tidak ada data riwayat mutasi yang sesuai filter.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px & Print) — Streamlined 7 Columns -->
            <div class="table-responsive d-none d-md-block d-print-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th role="button" wire:click="sortBy('tanggal')" class="user-select-none text-nowrap">
                                <span>Waktu &amp; Jenis</span>
                                @if ($sortField === 'tanggal')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th>Produk</th>
                            <th class="text-nowrap">Gudang</th>
                            <th role="button" wire:click="sortBy('jumlah')" class="text-end text-nowrap user-select-none">
                                <span>Jumlah Mutasi</span>
                                @if ($sortField === 'jumlah')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th class="text-nowrap">Referensi &amp; Operator</th>
                            <th class="text-end pe-3 no-print" style="width: 92px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mutasis as $index => $mutasi)
                            @php
                                $qty = (float) $mutasi->jumlah;
                                $isPositive = $qty > 0;
                                $docUrl = $this->getDocumentUrl($mutasi);
                            @endphp
                            <tr wire:key="mutasi-desk-{{ $mutasi->id }}">
                                <td class="ps-3 text-muted small">{{ $mutasis->firstItem() + $index }}</td>
                                <td class="text-nowrap">
                                    <div class="mb-1">
                                        <span class="badge {{ $mutasi->jenis->badgeClass() }}" style="font-size: 0.7rem;">
                                            {{ $mutasi->jenis->label() }}
                                        </span>
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $mutasi->tanggal ? $mutasi->tanggal->translatedFormat('d/m/Y') : '-' }}
                                        &bull; {{ $mutasi->tanggal ? $mutasi->tanggal->format('H:i') : '' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $mutasi->produk->nama ?? '-' }}</div>
                                    <small class="text-muted font-monospace">{{ $mutasi->produk->kode_katalog ?? '-' }}</small>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-light text-dark border fw-normal">
                                        <i class="bi bi-building me-1 text-secondary"></i>{{ $mutasi->gudang->nama_gudang ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="fw-bold font-monospace fs-6 {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                        {{ $isPositive ? '+' : '' }}{{ number_format($qty, 2, ',', '.') }}
                                    </div>
                                    <small class="text-muted">{{ $mutasi->produk->satuan->value ?? '' }}</small>
                                </td>
                                <td class="text-nowrap">
                                    <div>
                                        @if ($docUrl)
                                            <a
                                                href="{{ $docUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="badge bg-light text-primary border text-decoration-none font-monospace"
                                                style="font-size: 0.72rem;"
                                                title="Buka Dokumen Transaksi di Tab Baru"
                                            >
                                                {{ $mutasi->referensi }}
                                                <i class="bi bi-box-arrow-up-right ms-1"></i>
                                            </a>
                                        @else
                                            <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.72rem;">
                                                {{ $mutasi->referensi }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-person me-1"></i>{{ $mutasi->user->name ?? 'Sistem' }}
                                    </div>
                                </td>
                                <td class="text-end pe-3 no-print text-nowrap">
                                    <button
                                        type="button"
                                        wire:click="openDetailModal({{ $mutasi->id }})"
                                        class="btn btn-sm btn-outline-secondary"
                                        title="Detail Mutasi"
                                    >
                                        <i class="bi bi-info-circle me-1"></i>Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-clock-history display-4 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0">Tidak ada data riwayat mutasi yang sesuai filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($mutasis->hasPages())
            <div class="card-footer bg-white border-0 py-3 no-print">
                {{ $mutasis->links() }}
            </div>
        @endif
    </div>

    <!-- Mutation Detail Modal -->
    @if ($isDetailModalOpen && $selectedMutasi)
        @php
            $mQty = (float) $selectedMutasi->jumlah;
            $modalDocUrl = $this->getDocumentUrl($selectedMutasi);
            $modalKonv = $selectedMutasi->produk ? $selectedMutasi->produk->getKonversiFisik(abs($mQty)) : null;
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold">Detail Mutasi Stok</h5>
                        <button type="button" wire:click="closeDetailModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="text-center mb-4 pb-3 border-bottom">
                            <span class="badge {{ $selectedMutasi->jenis->badgeClass() }} fs-6 mb-2">
                                {{ $selectedMutasi->jenis->label() }}
                            </span>
                            <h2 class="fw-bold font-monospace mb-1 {{ $mQty > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $mQty > 0 ? '+' : '' }}{{ number_format($mQty, 2, ',', '.') }} {{ $selectedMutasi->produk->satuan->value ?? '' }}
                            </h2>
                            @if ($modalKonv && $modalKonv['has_conversion'] && filled($modalKonv['badge_text']))
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                    <i class="bi bi-box-seam me-1"></i>{{ $modalKonv['badge_text'] }}
                                </span>
                            @endif
                        </div>

                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">No. Referensi Dokumen</span>
                                <div>
                                    @if ($modalDocUrl)
                                        <a href="{{ $modalDocUrl }}" target="_blank" rel="noopener noreferrer" class="fw-bold font-monospace text-primary text-decoration-none">
                                            {{ $selectedMutasi->referensi }}
                                            <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                                        </a>
                                    @else
                                        <span class="fw-bold font-monospace text-dark">{{ $selectedMutasi->referensi }}</span>
                                    @endif
                                </div>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Tipe Sumber</span>
                                <span class="text-secondary">{{ $selectedMutasi->referensi_type ?: 'Manual / Penyesuaian' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Produk</span>
                                <span class="fw-semibold text-dark text-end">{{ $selectedMutasi->produk->nama ?? '-' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Kode Katalog</span>
                                <span class="font-monospace text-secondary">{{ $selectedMutasi->produk->kode_katalog ?? '-' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Gudang</span>
                                <span class="fw-medium text-dark">{{ $selectedMutasi->gudang->nama_gudang ?? '-' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Tanggal Efektif Mutasi</span>
                                <span class="text-dark">{{ $selectedMutasi->tanggal ? $selectedMutasi->tanggal->translatedFormat('d F Y, H:i') : '-' }} WIB</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Operator Penanggung Jawab</span>
                                <span class="fw-medium text-dark">{{ $selectedMutasi->user->name ?? 'Sistem Otomatis' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted">Tercatat di Sistem</span>
                                <span class="text-muted">{{ $selectedMutasi->created_at ? $selectedMutasi->created_at->translatedFormat('d F Y, H:i:s') : '-' }} WIB</span>
                            </li>
                        </ul>
                    </div>
                    <div class="modal-footer bg-light">
                        @if ($modalDocUrl)
                            <a href="{{ $modalDocUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary me-auto">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Buka Dokumen Transaksi
                            </a>
                        @endif
                        <button type="button" wire:click="closeDetailModal" class="btn btn-sm btn-secondary">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

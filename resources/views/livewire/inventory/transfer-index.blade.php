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
    </style>

    <!-- Print Only Header -->
    <div class="print-only mb-4 pb-2 border-bottom">
        <h3 class="fw-bold mb-1">LAPORAN TRANSFER ANTAR GUDANG</h3>
        <p class="text-muted small mb-0">Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB | Operator: {{ auth()->user()->name ?? 'Staff' }}</p>
    </div>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2 no-print">
        <div>
            <h4 class="fw-bold mb-1">Transfer Antar Gudang</h4>
            <p class="text-muted small mb-0">Kelola dan pantau riwayat mutasi perpindahan stok antar lokasi gudang.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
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

            @can('create', \App\Domains\Inventory\Models\TransferGudang::class)
                <a href="{{ route('transfer.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Transfer Baru
                </a>
            @endcan
        </div>
    </div>

    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Transfer KPI Metric Cards -->
    <div class="row g-2 g-md-3 mb-3 mb-md-4 no-print">
        <!-- Total Dokumen Transfer -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Dokumen Transfer</span>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-arrow-left-right fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-dark">{{ number_format($metrics['totalTransfers'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Surat transfer tercatat</span>
                </div>
            </div>
        </div>

        <!-- Total Variasi SKU -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Variasi SKU</span>
                        <div class="p-2 bg-info-subtle text-info-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-boxes fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-info-emphasis">{{ number_format($metrics['totalItems'], 0, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Item unik dipindahkan</span>
                </div>
            </div>
        </div>

        <!-- Total Kuantitas Fisik -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Total Kuantitas Fisik</span>
                        <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-cart-check fs-5"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 font-monospace text-success text-truncate">{{ number_format($metrics['totalQuantity'], 2, ',', '.') }}</h5>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Unit berpindah lokasi</span>
                </div>
            </div>
        </div>

        <!-- Rute Transfer Terpopuler -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="text-muted small text-uppercase fw-semibold text-truncate" style="font-size: 0.72rem;">Rute Transfer Terpopuler</span>
                        <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-geo-alt fs-5"></i>
                        </div>
                    </div>
                    <h6 class="fw-bold mb-0 text-truncate text-dark" title="{{ $metrics['mostActiveRoute'] }}">{{ $metrics['mostActiveRoute'] }}</h6>
                    <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">Asal &rarr; Tujuan terbanyak</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Sleek Filter Card -->
    @php
        $advFilterCount = $this->activeAdvancedFilterCount();
    @endphp
    <div class="card border-0 shadow-sm mb-3 mb-md-4 overflow-hidden no-print" x-data="{ showAdvanced: false }">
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
                                placeholder="Cari nomor transfer, keterangan, gudang, nama produk..."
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

                <!-- Visual Date Range Picker + Reset -->
                <div class="col-12 col-lg-6 d-lg-flex align-items-center justify-content-lg-end gap-2" :class="showAdvanced ? 'd-flex flex-wrap' : 'd-none'">
                    <div class="flex-grow-1 flex-lg-grow-0" style="max-width: 280px;">
                        <x-date-range-picker placeholder="Semua Tanggal" />
                    </div>
                    @if($this->hasActiveFilters)
                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                        </button>
                    @endif
                </div>
            </div>

            <!-- Baris Filter Detail (Collapsible di HP/Tablet, Selalu Terbuka di Desktop) -->
            <div class="row g-2 align-items-center mt-2 pt-2 border-top d-lg-flex" :class="showAdvanced ? 'd-flex' : 'd-none'">
                <div class="col-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-box-arrow-right"></i></span>
                        <select wire:model.live="gudangAsalFilter" class="form-select border-start-0 ps-0">
                            <option value="">Gudang Asal: Semua</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @if (filled($gudangAsalFilter))
                            <button type="button" wire:click="$set('gudangAsalFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
                <div class="col-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-box-arrow-in-right text-primary"></i></span>
                        <select wire:model.live="gudangTujuanFilter" class="form-select border-start-0 ps-0">
                            <option value="">Gudang Tujuan: Semua</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @if (filled($gudangTujuanFilter))
                            <button type="button" wire:click="$set('gudangTujuanFilter', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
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

                    @if(filled($gudangAsalFilter))
                        @php $gAsal = $gudangs->firstWhere('id', $gudangAsalFilter); @endphp
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Asal: <strong>{{ $gAsal->nama_gudang ?? '-' }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('gudangAsalFilter', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($gudangTujuanFilter))
                        @php $gTujuan = $gudangs->firstWhere('id', $gudangTujuanFilter); @endphp
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Tujuan: <strong>{{ $gTujuan->nama_gudang ?? '-' }}</strong></span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('gudangTujuanFilter', '')" aria-label="Close"></button>
                        </span>
                    @endif

                    @if(filled($startDate) || filled($endDate))
                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-1 px-2 fw-normal">
                            <span>Periode: {{ $startDate ?: 'Awal' }} s/d {{ $endDate ?: 'Sekarang' }}</span>
                            <button type="button" class="btn-close p-0 m-0 ms-1" style="font-size: 0.5rem;" wire:click="$set('startDate', ''); $set('endDate', '');" aria-label="Close"></button>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Streamlined 6-Column Desktop/Tablet Table) -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0">Riwayat Transfer Antar Gudang</h6>
                <span class="badge bg-light text-dark border">
                    Total: {{ number_format($transfers->total(), 0, ',', '.') }} Dokumen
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
                    @forelse ($transfers as $t)
                        <div class="list-group-item p-3" wire:key="tr-mob-{{ $t->id }}">
                            <!-- Top Row: No. Transfer, Date & Item Count -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <a href="{{ route('transfer.show', $t->id) }}" class="fw-bold text-primary text-decoration-none font-monospace d-block">
                                        {{ $t->no_transfer }}
                                    </a>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $t->tanggal ? $t->tanggal->format('d/m/Y') : '-' }}
                                        &bull; {{ $t->created_at ? $t->created_at->format('H:i') : '' }} WIB
                                    </small>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge bg-light text-dark border">
                                        {{ $t->details->count() }} Item
                                    </span>
                                    <small class="d-block text-muted font-monospace" style="font-size: 0.7rem;">
                                        {{ number_format((float) $t->details->sum('jumlah'), 2, ',', '.') }} unit
                                    </small>
                                </div>
                            </div>

                            <!-- Route Box -->
                            <div class="bg-light rounded-2 p-2 mb-2 border d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    <i class="bi bi-box-arrow-right me-1"></i>{{ $t->gudangAsal->nama_gudang ?? '-' }}
                                </span>
                                <i class="bi bi-arrow-right text-primary"></i>
                                <span class="badge bg-primary-subtle text-primary border">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>{{ $t->gudangTujuan->nama_gudang ?? '-' }}
                                </span>
                            </div>

                            <!-- Footer: Creator & Action Buttons -->
                            <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-person me-1"></i>{{ $t->user->name ?? ($t->creator->name ?? 'Sistem') }}
                                </small>
                                <div class="d-flex gap-1">
                                    <button type="button" wire:click="openQuickModal({{ $t->id }})" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-list-ul me-1"></i>Pratinjau
                                    </button>
                                    <a href="{{ route('transfer.show', $t->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 px-3">
                            <div class="text-muted">
                                <i class="bi bi-arrow-left-right display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">Tidak ada data transfer stok yang sesuai kriteria filter.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px & Print) — Streamlined 6 Columns -->
            <div class="table-responsive d-none d-md-block d-print-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th role="button" wire:click="sortBy('tanggal')" class="user-select-none text-nowrap">
                                <span>No. Transfer &amp; Waktu</span>
                                @if ($sortField === 'tanggal')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </th>
                            <th>Rute Pengiriman (Asal &rarr; Tujuan)</th>
                            <th class="text-end text-nowrap">Total Barang</th>
                            <th>Operator &amp; Catatan</th>
                            <th class="text-end pe-3 no-print" style="width: 112px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transfers as $index => $t)
                            <tr wire:key="tr-desk-{{ $t->id }}">
                                <td class="ps-3 text-muted small">{{ $transfers->firstItem() + $index }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('transfer.show', $t->id) }}" class="fw-bold text-primary text-decoration-none font-monospace">
                                        {{ $t->no_transfer }}
                                    </a>
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $t->tanggal ? $t->tanggal->format('d/m/Y') : '-' }}
                                        &bull; {{ $t->created_at ? $t->created_at->format('H:i') : '' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <i class="bi bi-box-arrow-right me-1"></i>{{ $t->gudangAsal->nama_gudang ?? '-' }}
                                        </span>
                                        <i class="bi bi-arrow-right text-primary small"></i>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="bi bi-box-arrow-in-right me-1"></i>{{ $t->gudangTujuan->nama_gudang ?? '-' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="fw-semibold text-dark">{{ $t->details->count() }} Item</div>
                                    <small class="text-muted font-monospace">{{ number_format((float) $t->details->sum('jumlah'), 2, ',', '.') }} unit</small>
                                </td>
                                <td>
                                    <div class="small fw-medium text-dark">
                                        <i class="bi bi-person me-1 text-muted"></i>{{ $t->user->name ?? ($t->creator->name ?? 'Sistem') }}
                                    </div>
                                    @if (filled($t->keterangan))
                                        <div class="small text-muted text-truncate" style="max-width: 210px; font-size: 0.73rem;" title="{{ $t->keterangan }}">
                                            {{ $t->keterangan }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-3 no-print text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <button
                                            type="button"
                                            wire:click="openQuickModal({{ $t->id }})"
                                            class="btn btn-outline-secondary"
                                            title="Pratinjau Barang"
                                        >
                                            <i class="bi bi-list-ul"></i>
                                        </button>
                                        <a href="{{ route('transfer.show', $t->id) }}" class="btn btn-outline-primary" title="Buka Detail Lengkap">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-arrow-left-right display-4 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0">Tidak ada data transfer stok yang sesuai kriteria filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($transfers->hasPages())
            <div class="card-footer bg-white border-0 py-3 no-print">
                {{ $transfers->links() }}
            </div>
        @endif
    </div>

    <!-- Quick Preview Modal -->
    @if ($isQuickModalOpen && $selectedTransfer)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Pratinjau Transfer {{ $selectedTransfer->no_transfer }}</h5>
                            <small class="text-muted">Tanggal: {{ $selectedTransfer->tanggal ? $selectedTransfer->tanggal->translatedFormat('d F Y') : '-' }}</small>
                        </div>
                        <button type="button" wire:click="closeQuickModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <!-- Route Card -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block">Gudang Asal (Pengirim):</small>
                                    <span class="fw-bold text-dark"><i class="bi bi-box-arrow-right me-1 text-secondary"></i>{{ $selectedTransfer->gudangAsal->nama_gudang ?? '-' }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block">Gudang Tujuan (Penerima):</small>
                                    <span class="fw-bold text-primary"><i class="bi bi-box-arrow-in-right me-1"></i>{{ $selectedTransfer->gudangTujuan->nama_gudang ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        @if(filled($selectedTransfer->keterangan))
                            <div class="alert alert-secondary py-2 small mb-3">
                                <strong>Catatan:</strong> {{ $selectedTransfer->keterangan }}
                            </div>
                        @endif

                        <!-- Transferred Items Table -->
                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-boxes me-1"></i>Daftar Barang yang Dipindahkan:</h6>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3" style="width: 40px;">#</th>
                                        <th>Nama Produk</th>
                                        <th>Kategori &amp; Merek</th>
                                        <th class="text-end pe-3">Jumlah Transfer</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selectedTransfer->details as $idx => $d)
                                        <tr>
                                            <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $d->produk?->nama ?? 'Produk Terhapus' }}</div>
                                                <small class="text-muted font-monospace">{{ $d->produk?->kode_katalog ?? '-' }}</small>
                                            </td>
                                            <td>
                                                <small class="text-secondary">{{ $d->produk?->kategori?->nama_kategori ?? '-' }} / {{ $d->produk?->merek?->nama_merek ?? '-' }}</small>
                                            </td>
                                            <td class="text-end pe-3 fw-bold text-dark font-monospace text-nowrap">
                                                {{ number_format((float) $d->jumlah, 2, ',', '.') }}
                                                <span class="text-muted fw-normal small">{{ $d->produk?->satuan?->label() ?? '' }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <a href="{{ route('transfer.show', $selectedTransfer->id) }}" class="btn btn-sm btn-outline-primary me-auto">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Buka Halaman Lengkap
                        </a>
                        @can('delete', $selectedTransfer)
                            <button type="button" wire:click="promptCancelTransfer({{ $selectedTransfer->id }})" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-circle me-1"></i>Batalkan Transfer
                            </button>
                        @endcan
                        <button type="button" wire:click="closeQuickModal" class="btn btn-sm btn-secondary">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Cancellation Confirmation Modal (No Heavy Blur) -->
    @if ($isCancelModalOpen && $transferToCancel)
        <div class="modal fade show d-block no-print" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1065;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex p-3 rounded-circle bg-danger bg-opacity-10 text-danger mb-3">
                            <i class="bi bi-exclamation-triangle-fill display-5"></i>
                        </div>

                        <h4 class="fw-bold text-dark mb-1">Batalkan Transfer Ini?</h4>
                        <p class="text-muted small mb-3">
                            Tindakan ini akan mengembalikan stok barang ke posisi semula dan mencatat jurnal pembalikan.
                        </p>

                        <div class="card bg-light border-0 rounded-3 text-start mb-3 p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small">No. Transfer:</span>
                                <span class="fw-bold font-monospace text-danger">{{ $transferToCancel->no_transfer }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small">Rute Pengiriman:</span>
                                <span class="fw-semibold text-dark small text-end">
                                    {{ $transferToCancel->gudangAsal->nama_gudang ?? '-' }}
                                    <i class="bi bi-arrow-right mx-1 text-primary"></i>
                                    {{ $transferToCancel->gudangTujuan->nama_gudang ?? '-' }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Total Barang Terkena:</span>
                                <span class="fw-bold text-dark small">
                                    {{ $transferToCancel->details->count() }} item ({{ number_format((float) $transferToCancel->details->sum('jumlah'), 2, ',', '.') }} unit)
                                </span>
                            </div>
                        </div>

                        <div class="alert alert-warning text-start py-2 px-3 small border-0 mb-4 rounded-3 d-flex align-items-start gap-2">
                            <i class="bi bi-info-circle-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
                            <div>
                                <strong>Dampak Pembatalan:</strong>
                                <ul class="mb-0 ps-3 mt-1 text-muted">
                                    <li>Stok di <strong>{{ $transferToCancel->gudangTujuan->nama_gudang ?? 'Gudang Tujuan' }}</strong> akan otomatis dikurangi kembali.</li>
                                    <li>Stok di <strong>{{ $transferToCancel->gudangAsal->nama_gudang ?? 'Gudang Asal' }}</strong> akan otomatis dikembalikan utuh.</li>
                                    <li>Audit riwayat mutasi pembatalan otomatis tercatat.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-center">
                            <button
                                type="button"
                                wire:click="closeCancelModal"
                                class="btn btn-light px-4 py-2 border rounded-3 fw-medium text-secondary"
                            >
                                Kembali / Batal
                            </button>
                            <button
                                type="button"
                                wire:click="executeCancelTransfer"
                                wire:loading.attr="disabled"
                                class="btn btn-danger px-4 py-2 rounded-3 fw-bold text-white shadow-sm"
                            >
                                <span wire:loading.remove wire:target="executeCancelTransfer">
                                    <i class="bi bi-x-circle me-1"></i> Ya, Batalkan Sekarang
                                </span>
                                <span wire:loading wire:target="executeCancelTransfer">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-sm-center mb-3 mb-md-4 flex-column flex-sm-row gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-receipt-cutoff text-danger me-2"></i>Hutang Supplier
            </h4>
            <p class="text-muted small mb-0">Pantau sisa kewajiban faktur pabrik, jadwal jatuh tempo, dan bayar gabungan multi-faktur.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('hutang-supplier.print.all') }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center">
                <i class="bi bi-printer me-1"></i>Cetak Rekap Semua
            </a>
            <a href="{{ route('pembelian.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center">
                <i class="bi bi-cart-plus me-1"></i>Daftar Pembelian
            </a>
        </div>
    </div>

    <!-- Flash Feedback -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 4 Clickable Due-Date KPI Cards -->
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        <!-- Total Sisa Hutang -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setDueBucket('')"
                class="card shadow-sm h-100 {{ $dueBucket === '' ? 'border border-primary bg-primary-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Tampilkan seluruh supplier berhutang"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-muted text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.7rem;">Total Sisa Hutang</span>
                            <h5 class="fw-bold mb-1 text-primary font-monospace text-truncate">
                                Rp {{ number_format($kpi['totalHutang'], 0, ',', '.') }}
                            </h5>
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">
                                {{ $kpi['totalSuppliers'] }} Supplier &bull; {{ $kpi['totalUnpaidInvoices'] }} Faktur
                            </span>
                        </div>
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-wallet2 fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sudah Jatuh Tempo (Overdue) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setDueBucket('overdue')"
                class="card shadow-sm h-100 {{ $dueBucket === 'overdue' ? 'border border-danger bg-danger-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk filter supplier dengan faktur sudah jatuh tempo"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-danger text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.7rem;">Sudah Jatuh Tempo</span>
                            <h5 class="fw-bold mb-1 text-danger font-monospace text-truncate">
                                Rp {{ number_format($kpi['overdueAmount'], 0, ',', '.') }}
                            </h5>
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">
                                <i class="bi bi-exclamation-circle text-danger me-1"></i>{{ $kpi['overdueCount'] }} Faktur Telat
                            </span>
                        </div>
                        <div class="p-2 bg-danger-subtle text-danger rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-alarm-fill fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jatuh Tempo <= 7 Hari (Minggu Ini) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setDueBucket('due_soon')"
                class="card shadow-sm h-100 {{ $dueBucket === 'due_soon' ? 'border border-warning bg-warning-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk filter faktur jatuh tempo dalam 7 hari ke depan"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-warning-emphasis text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.7rem;">Tempo &le; 7 Hari</span>
                            <h5 class="fw-bold mb-1 text-warning-emphasis font-monospace text-truncate">
                                Rp {{ number_format($kpi['dueSoonAmount'], 0, ',', '.') }}
                            </h5>
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">
                                <i class="bi bi-calendar-week text-warning me-1"></i>{{ $kpi['dueSoonCount'] }} Faktur Minggu Ini
                            </span>
                        </div>
                        <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-clock-history fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aman (> 7 Hari) -->
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setDueBucket('safe')"
                class="card shadow-sm h-100 {{ $dueBucket === 'safe' ? 'border border-info bg-info-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk filter faktur yang masih aman (> 7 hari)"
            >
                <div class="card-body p-2 p-sm-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="text-info-emphasis text-uppercase fw-semibold d-block mb-1 text-truncate" style="font-size: 0.7rem;">Aman (&gt; 7 Hari)</span>
                            <h5 class="fw-bold mb-1 text-info-emphasis font-monospace text-truncate">
                                Rp {{ number_format($kpi['safeAmount'], 0, ',', '.') }}
                            </h5>
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">
                                <i class="bi bi-shield-check text-info me-1"></i>{{ $kpi['safeCount'] }} Faktur
                            </span>
                        </div>
                        <div class="p-2 bg-info-subtle text-info rounded-3 d-none d-sm-flex flex-shrink-0">
                            <i class="bi bi-calendar-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card border-0 shadow-sm mb-3 mb-md-4">
        <div class="card-body p-2 p-md-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            class="form-control border-start-0 ps-0"
                            placeholder="Cari nama supplier, kontak, rekening, atau no faktur/PO..."
                        >
                        @if ($search)
                            <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary border-start-0">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-md-7 d-flex align-items-center justify-content-md-end gap-2 flex-wrap">
                    <div class="btn-group btn-group-sm" role="group">
                        <button
                            type="button"
                            wire:click="$set('statusFilter', 'berhutang')"
                            class="btn {{ $statusFilter === 'berhutang' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white' }}"
                        >
                            Ada Hutang ({{ $kpi['totalSuppliers'] }})
                        </button>
                        <button
                            type="button"
                            wire:click="$set('statusFilter', 'semua')"
                            class="btn {{ $statusFilter === 'semua' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}"
                        >
                            Semua Supplier
                        </button>
                    </div>

                    @if (filled($search) || filled($dueBucket) || $statusFilter !== 'berhutang')
                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Supplier Debt List Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0">Rekap Hutang per Supplier</h6>
                <span class="badge bg-light text-dark border">{{ $rows->total() }} Supplier</span>
                @if ($dueBucket === 'overdue')
                    <span class="badge bg-danger">Filter: Sudah Jatuh Tempo</span>
                @elseif ($dueBucket === 'due_soon')
                    <span class="badge bg-warning text-dark">Filter: Jatuh Tempo &le; 7 Hari</span>
                @elseif ($dueBucket === 'safe')
                    <span class="badge bg-info text-dark">Filter: Aman (&gt; 7 Hari)</span>
                @endif
            </div>
        </div>

        <div class="card-body p-0">
            <!-- Mobile Card View (< 768px) -->
            <div class="d-md-none">
                <div class="list-group list-group-flush">
                    @forelse ($rows as $row)
                        @php
                            $sup = $row['supplier'];
                            $nearDiff = $row['nearest_due_diff_days'];
                        @endphp
                        <div class="list-group-item p-3" wire:key="mobile-sup-debt-{{ $sup->id }}">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark">{{ $sup->nama_supplier }}</div>
                                    <small class="text-muted d-block">
                                        <i class="bi bi-telephone me-1"></i>{{ $sup->kontak ?: 'Tanpa kontak' }}
                                    </small>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    @if ($row['unpaid_count'] > 0)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            {{ $row['unpaid_count'] }} Faktur
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Lunas</span>
                                    @endif
                                </div>
                            </div>

                            @if ($sup->no_rekening)
                                <div
                                    class="bg-light border rounded-2 px-2 py-1 mb-2 d-flex align-items-center justify-content-between gap-2 small"
                                    x-data="{
                                        copied: false,
                                        copyRek(rek) {
                                            navigator.clipboard?.writeText(rek).then(() => {
                                                this.copied = true;
                                                setTimeout(() => { this.copied = false; }, 1600);
                                            }).catch(() => {});
                                        }
                                    }"
                                >
                                    <div class="min-w-0 text-truncate" style="font-size: 0.74rem;">
                                        <i class="bi bi-bank text-primary me-1"></i>
                                        <strong>{{ $sup->nama_bank ?: 'Bank' }}</strong>
                                        <span class="font-monospace ms-1">{{ $sup->no_rekening }}</span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="copyRek({{ \Illuminate\Support\Js::from($sup->no_rekening) }})"
                                        class="btn btn-sm py-0 px-2 flex-shrink-0"
                                        :class="copied ? 'btn-success' : 'btn-outline-primary'"
                                        style="font-size: 0.7rem;"
                                    >
                                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            @endif

                            <div class="bg-light rounded-2 p-2 border mb-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Jatuh Tempo Terdekat</span>
                                    @if ($row['nearest_due_date'])
                                        <span class="fw-semibold small">{{ $row['nearest_due_date']->format('d/m/Y') }}</span>
                                        @if ($nearDiff !== null && $nearDiff < 0)
                                            <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Telat {{ abs($nearDiff) }} hr</span>
                                        @elseif ($nearDiff === 0)
                                            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">Hari Ini</span>
                                        @elseif ($nearDiff !== null && $nearDiff <= 7)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border ms-1" style="font-size: 0.65rem;">H-{{ $nearDiff }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </div>
                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Sisa Hutang</span>
                                    <span class="fw-bold font-monospace {{ $row['total_sisa_hutang'] > 0 ? 'text-danger' : 'text-success' }}">
                                        Rp {{ number_format($row['total_sisa_hutang'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            @if ($row['unpaid_count'] > 0)
                                <div class="d-flex gap-2">
                                    @can('update_purchases')
                                        <button type="button" wire:click="openBatchPaymentModal({{ $sup->id }})" class="btn btn-sm btn-primary flex-fill fw-semibold">
                                            <i class="bi bi-cash-coin me-1"></i>Bayar
                                        </button>
                                    @endcan
                                    <button type="button" wire:click="showSupplierInvoices({{ $sup->id }})" class="btn btn-sm btn-outline-primary flex-fill">
                                        <i class="bi bi-list-ul me-1"></i>Rincian
                                    </button>
                                    <a href="{{ route('hutang-supplier.print.supplier', $sup->id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Cetak Rekap Supplier">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 px-3 text-muted">
                            <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                            <div class="fw-semibold">Tidak ada data hutang supplier yang cocok.</div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 42px;">No</th>
                            <th role="button" wire:click="sortByColumn('nama_supplier')" class="user-select-none">
                                Supplier &amp; Rekening Bank
                                @if ($sortBy === 'nama_supplier')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortByColumn('nearest_due_date')" class="user-select-none text-nowrap">
                                Faktur &amp; Jatuh Tempo
                                @if ($sortBy === 'nearest_due_date')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @endif
                            </th>
                            <th class="text-end text-nowrap">Tagihan / Dibayar</th>
                            <th role="button" wire:click="sortByColumn('total_sisa_hutang')" class="text-end user-select-none text-nowrap">
                                Sisa Hutang
                                @if ($sortBy === 'total_sisa_hutang')
                                    <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></i>
                                @endif
                            </th>
                            <th class="text-end pe-3" style="width: 195px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $idx => $row)
                            @php
                                $sup = $row['supplier'];
                                $nearDiff = $row['nearest_due_diff_days'];
                            @endphp
                            <tr wire:key="desk-sup-debt-{{ $sup->id }}">
                                <td class="ps-3 text-muted small">{{ $rows->firstItem() + $idx }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $sup->nama_supplier }}</div>
                                    <div class="small text-muted d-flex align-items-center flex-wrap gap-2 mt-1" style="font-size: 0.74rem;">
                                        @if ($sup->kontak)
                                            <span><i class="bi bi-telephone me-1"></i>{{ $sup->kontak }}</span>
                                        @endif
                                        @if ($sup->no_rekening)
                                            <span
                                                class="d-inline-flex align-items-center gap-1 bg-light border rounded px-2 py-0"
                                                x-data="{
                                                    copied: false,
                                                    copyRek(rek) {
                                                        navigator.clipboard?.writeText(rek).then(() => {
                                                            this.copied = true;
                                                            setTimeout(() => { this.copied = false; }, 1600);
                                                        }).catch(() => {});
                                                    }
                                                }"
                                            >
                                                <i class="bi bi-bank text-primary"></i>
                                                <strong class="text-dark">{{ $sup->nama_bank ?: 'Bank' }}</strong>
                                                <span class="font-monospace text-dark">{{ $sup->no_rekening }}</span>
                                                <button
                                                    type="button"
                                                    @click="copyRek({{ \Illuminate\Support\Js::from($sup->no_rekening) }})"
                                                    class="btn btn-link p-0 ms-1 text-decoration-none"
                                                    :class="copied ? 'text-success' : 'text-primary'"
                                                    style="font-size: 0.72rem;"
                                                    title="Salin nomor rekening"
                                                >
                                                    <i class="bi" :class="copied ? 'bi-check2' : 'bi-clipboard'"></i>
                                                </button>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if ($row['unpaid_count'] > 0)
                                        <div class="fw-semibold small text-dark">
                                            {{ $row['unpaid_count'] }} Faktur Belum Lunas
                                        </div>
                                        @if ($row['nearest_due_date'])
                                            <div class="d-flex align-items-center gap-1 mt-1">
                                                <span class="small text-muted" style="font-size: 0.74rem;">
                                                    TOP: {{ $row['nearest_due_date']->format('d/m/Y') }}
                                                </span>
                                                @if ($nearDiff !== null && $nearDiff < 0)
                                                    <span class="badge bg-danger" style="font-size: 0.66rem;">Telat {{ abs($nearDiff) }} hr</span>
                                                @elseif ($nearDiff === 0)
                                                    <span class="badge bg-warning text-dark" style="font-size: 0.66rem;">Hari Ini</span>
                                                @elseif ($nearDiff !== null && $nearDiff <= 7)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border" style="font-size: 0.66rem;">H-{{ $nearDiff }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Semua Lunas</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap small">
                                    <div class="font-monospace text-dark fw-semibold">
                                        Rp {{ number_format($row['total_tagihan'], 0, ',', '.') }}
                                    </div>
                                    <div class="text-success font-monospace" style="font-size: 0.74rem;">
                                        Dibayar: Rp {{ number_format($row['total_dibayar'], 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($row['total_sisa_hutang'] > 0)
                                        <span class="fw-bold text-danger font-monospace fs-6">
                                            Rp {{ number_format($row['total_sisa_hutang'], 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Rp 0</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @if ($row['unpaid_count'] > 0)
                                        <div class="btn-group btn-group-sm">
                                            @can('update_purchases')
                                                <button
                                                    type="button"
                                                    wire:click="openBatchPaymentModal({{ $sup->id }})"
                                                    class="btn btn-primary fw-semibold"
                                                    title="Catat transfer gabungan untuk 1 atau banyak faktur"
                                                >
                                                    <i class="bi bi-cash-coin me-1"></i>Bayar
                                                </button>
                                            @endcan
                                            <button
                                                type="button"
                                                wire:click="showSupplierInvoices({{ $sup->id }})"
                                                class="btn btn-outline-primary"
                                                title="Lihat rincian faktur belum lunas"
                                            >
                                                <i class="bi bi-list-ul"></i>
                                            </button>
                                            <a
                                                href="{{ route('hutang-supplier.print.supplier', $sup->id) }}"
                                                target="_blank"
                                                class="btn btn-outline-dark"
                                                title="Cetak rekap hutang supplier ini"
                                            >
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                                    Tidak ada data hutang supplier yang cocok dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($rows->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $rows->links() }}
            </div>
        @endif
    </div>

    <!-- Modal 1: Rincian Faktur Hutang per Supplier -->
    @if ($isDetailModalOpen && $selectedSupplier)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-dark text-white py-3">
                        <div class="min-w-0">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="bi bi-buildings me-2 text-warning"></i>Rincian Hutang: {{ $selectedSupplier->nama_supplier }}
                            </h6>
                            <small class="text-white-50">
                                {{ $selectedInvoices->count() }} Faktur Belum Lunas &bull; Total Sisa: Rp {{ number_format((float) $selectedInvoices->sum('sisa_hutang'), 0, ',', '.') }}
                            </small>
                        </div>
                        <button type="button" wire:click="closeDetailModal" class="btn-close btn-close-white"></button>
                    </div>

                    <div class="modal-body p-3">
                        <!-- Supplier Bank Strip + Quick Actions -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 bg-light border rounded-3 mb-3">
                            @if ($selectedSupplier->no_rekening)
                                <div
                                    class="d-flex align-items-center gap-2 small"
                                    x-data="{
                                        copied: false,
                                        copyRek(rek) {
                                            navigator.clipboard?.writeText(rek).then(() => {
                                                this.copied = true;
                                                setTimeout(() => { this.copied = false; }, 1600);
                                            }).catch(() => {});
                                        }
                                    }"
                                >
                                    <i class="bi bi-bank text-primary fs-5"></i>
                                    <div>
                                        <span class="fw-bold text-dark">{{ $selectedSupplier->nama_bank ?: 'Bank' }}</span>
                                        <span class="font-monospace fw-bold text-primary ms-1">{{ $selectedSupplier->no_rekening }}</span>
                                        @if ($selectedSupplier->atas_nama_rekening)
                                            <span class="text-muted ms-1">(a.n. {{ $selectedSupplier->atas_nama_rekening }})</span>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        @click="copyRek({{ \Illuminate\Support\Js::from($selectedSupplier->no_rekening) }})"
                                        class="btn btn-sm py-0 px-2"
                                        :class="copied ? 'btn-success' : 'btn-outline-primary'"
                                        style="font-size: 0.72rem;"
                                    >
                                        <i class="bi" :class="copied ? 'bi-check2' : 'bi-clipboard'"></i>
                                        <span class="ms-1" x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            @else
                                <span class="small text-muted"><i class="bi bi-info-circle me-1"></i>Belum ada data rekening bank di Master Supplier.</span>
                            @endif

                            <div class="d-flex gap-2">
                                @can('update_purchases')
                                    <button
                                        type="button"
                                        wire:click="openBatchPaymentModal({{ $selectedSupplier->id }})"
                                        class="btn btn-sm btn-primary fw-semibold"
                                    >
                                        <i class="bi bi-cash-coin me-1"></i>Bayar Gabungan (Multi-Faktur)
                                    </button>
                                @endcan
                                <a
                                    href="{{ route('hutang-supplier.print.supplier', $selectedSupplier->id) }}"
                                    target="_blank"
                                    class="btn btn-sm btn-outline-dark"
                                >
                                    <i class="bi bi-printer me-1"></i>Cetak Rekap
                                </a>
                            </div>
                        </div>

                        <!-- Unpaid Invoices List -->
                        <div class="d-flex flex-column gap-2">
                            @foreach ($selectedInvoices as $inv)
                                @php
                                    $isExpanded = in_array((int) $inv->id, $expandedInvoiceIds, true);
                                    $invDueDiff = $inv->tanggal_jatuh_tempo
                                        ? (int) now()->startOfDay()->diffInDays($inv->tanggal_jatuh_tempo->copy()->startOfDay(), false)
                                        : null;
                                @endphp
                                <div class="border rounded-3 bg-white overflow-hidden" wire:key="modal-inv-{{ $inv->id }}">
                                    <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <a href="{{ route('pembelian.show', $inv->id) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                                    {{ $inv->no_pembelian }}
                                                </a>
                                                @if ($inv->no_faktur_supplier)
                                                    <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">
                                                        Faktur: {{ $inv->no_faktur_supplier }}
                                                    </span>
                                                @endif
                                                <span class="badge {{ $inv->status?->badgeClass() ?? 'bg-secondary' }}" style="font-size: 0.68rem;">
                                                    {{ $inv->status?->label() }}
                                                </span>
                                                <span class="badge {{ $inv->status_pembayaran?->badgeClass() ?? 'bg-secondary' }}" style="font-size: 0.68rem;">
                                                    {{ $inv->status_pembayaran?->label() }}
                                                </span>
                                            </div>
                                            <div class="small text-muted mt-1 d-flex align-items-center gap-2 flex-wrap">
                                                <span><i class="bi bi-calendar3 me-1"></i>Tgl: {{ $inv->tanggal->format('d/m/Y') }}</span>
                                                @if ($inv->tanggal_jatuh_tempo)
                                                    <span>
                                                        <i class="bi bi-clock me-1"></i>TOP: <strong>{{ $inv->tanggal_jatuh_tempo->format('d/m/Y') }}</strong>
                                                        @if ($invDueDiff !== null && $invDueDiff < 0)
                                                            <span class="badge bg-danger ms-1" style="font-size: 0.66rem;">Telat {{ abs($invDueDiff) }} hr</span>
                                                        @elseif ($invDueDiff === 0)
                                                            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.66rem;">Hari Ini</span>
                                                        @elseif ($invDueDiff !== null && $invDueDiff <= 7)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border ms-1" style="font-size: 0.66rem;">H-{{ $invDueDiff }}</span>
                                                        @endif
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-3 flex-wrap ms-auto">
                                            <div class="text-end">
                                                <div class="small text-muted" style="font-size: 0.72rem;">
                                                    {{ $inv->isPartial() ? 'Barang Masuk' : 'Total' }} Rp {{ number_format($inv->tagihanAktif(), 0, ',', '.') }}
                                                    &bull; Dibayar Rp {{ number_format((float) $inv->nominal_bayar, 0, ',', '.') }}
                                                </div>
                                                <div class="fw-bold text-danger font-monospace">
                                                    Sisa: Rp {{ number_format((float) $inv->sisa_hutang, 0, ',', '.') }}
                                                </div>
                                            </div>

                                            <div class="btn-group btn-group-sm">
                                                @can('update_purchases')
                                                    <button
                                                        type="button"
                                                        wire:click="openBatchPaymentModal({{ $selectedSupplier->id }}, {{ $inv->id }})"
                                                        class="btn btn-success fw-semibold"
                                                    >
                                                        <i class="bi bi-cash-coin me-1"></i>Bayar
                                                    </button>
                                                @endcan
                                                <button
                                                    type="button"
                                                    wire:click="toggleInvoiceDetail({{ $inv->id }})"
                                                    class="btn btn-outline-secondary"
                                                    title="Lihat rincian item &amp; cicilan"
                                                >
                                                    <i class="bi {{ $isExpanded ? 'bi-chevron-up' : 'bi-chevron-down' }}"></i>
                                                </button>
                                                <a href="{{ route('pembelian.show', $inv->id) }}" class="btn btn-outline-primary" title="Buka halaman detail">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($isExpanded)
                                        <div class="px-3 pb-3 pt-2 bg-light border-top small">
                                            <div class="fw-semibold text-dark mb-1">Rincian Item ({{ $inv->details->count() }}):</div>
                                            <ul class="list-unstyled mb-2 ps-2">
                                                @foreach ($inv->details as $d)
                                                    <li class="d-flex justify-content-between gap-2 py-1 border-bottom border-light-subtle">
                                                        <span>{{ $d->produk->nama ?? '-' }} ({{ number_format((float) $d->jumlah, 2, ',', '.') }} {{ $d->produk->satuan?->value ?? '' }})</span>
                                                        <span class="font-monospace fw-semibold text-nowrap">Rp {{ number_format((float) $d->subtotal, 0, ',', '.') }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            @if ($inv->pembayaran->isNotEmpty())
                                                <div class="fw-semibold text-success mb-1">Riwayat Cicilan / DP:</div>
                                                <ul class="list-unstyled mb-0 ps-2">
                                                    @foreach ($inv->pembayaran as $p)
                                                        <li class="d-flex justify-content-between gap-2 py-1">
                                                            <span class="text-muted">{{ $p->no_pembayaran }} &bull; {{ $p->tanggal_bayar->format('d/m/Y') }} ({{ strtoupper($p->metode_pembayaran === 'cash' ? 'tunai' : $p->metode_pembayaran) }})</span>
                                                            <span class="font-monospace fw-bold text-success">Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2 px-3">
                        <button type="button" wire:click="closeDetailModal" class="btn btn-secondary btn-sm px-3">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 2: Bayar Gabungan Multi-Faktur ke Supplier (1x Transfer) -->
    @if ($isBatchModalOpen && $batchSupplier)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.6); z-index: 1075;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-primary text-white py-3">
                        <div class="min-w-0">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="bi bi-cash-coin me-2"></i>Bayar Hutang Supplier: {{ $batchSupplier->nama_supplier }}
                            </h6>
                            <small class="opacity-75">1x transfer dapat langsung dialokasikan otomatis (FIFO) atau manual ke beberapa faktur sekaligus.</small>
                        </div>
                        <button type="button" wire:click="closeBatchPaymentModal" class="btn-close btn-close-white"></button>
                    </div>

                    <form wire:submit.prevent="processBatchPayment" class="d-flex flex-column overflow-hidden">
                        <div class="modal-body p-3">
                            <!-- Rekening Bank Supplier + 1-Tap Copy -->
                            @if ($batchSupplier->no_rekening)
                                <div
                                    class="mb-3 p-2 bg-primary-subtle bg-opacity-25 border border-primary-subtle rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
                                    x-data="{
                                        copied: false,
                                        copyRek(rek) {
                                            navigator.clipboard?.writeText(rek).then(() => {
                                                this.copied = true;
                                                setTimeout(() => { this.copied = false; }, 1800);
                                            }).catch(() => {});
                                        }
                                    }"
                                >
                                    <div class="small">
                                        <span class="text-primary fw-semibold"><i class="bi bi-bank me-1"></i>Tujuan Transfer:</span>
                                        <strong class="text-dark ms-1">{{ $batchSupplier->nama_bank ?: 'Bank' }}</strong>
                                        <span class="font-monospace fw-bold text-primary ms-1">{{ $batchSupplier->no_rekening }}</span>
                                        @if ($batchSupplier->atas_nama_rekening)
                                            <span class="text-muted ms-1">(a.n. {{ $batchSupplier->atas_nama_rekening }})</span>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        @click="copyRek({{ \Illuminate\Support\Js::from($batchSupplier->no_rekening) }})"
                                        class="btn btn-sm py-1 px-2"
                                        :class="copied ? 'btn-success' : 'btn-primary'"
                                        style="font-size: 0.74rem;"
                                    >
                                        <i class="bi" :class="copied ? 'bi-check2' : 'bi-clipboard'"></i>
                                        <span class="ms-1" x-text="copied ? 'Tersalin!' : 'Salin No. Rek'">Salin No. Rek</span>
                                    </button>
                                </div>
                            @endif

                            <!-- Saldo Deposit Retur Supplier Tersedia (1-Klik Pakai Saldo) -->
                            @if ((float) ($batchSupplier->saldo_kredit ?? 0) > 0)
                                <div class="mb-3 p-2 bg-success-subtle border border-success-subtle rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="small">
                                        <span class="text-success fw-semibold"><i class="bi bi-wallet2 me-1"></i>Saldo Deposit Retur Tersedia:</span>
                                        <strong class="font-monospace text-success ms-1">Rp {{ number_format((float) $batchSupplier->saldo_kredit, 0, ',', '.') }}</strong>
                                    </div>
                                    <button type="button" wire:click="useBatchSaldoKredit" class="btn btn-sm btn-success py-1 px-2 fw-semibold" style="font-size: 0.74rem;">
                                        <i class="bi bi-lightning-charge me-1"></i>Pakai Saldo Deposit
                                    </button>
                                </div>
                            @endif

                            <!-- Top Controls: Nominal Transfer, Tanggal, Metode, Catatan -->
                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <div class="row g-2 g-md-3">
                                    <div class="col-12 col-md-5">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                            <label class="form-label small fw-bold mb-0">
                                                Total Nominal Transfer <span class="text-danger">*</span>
                                            </label>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" wire:click="setBatchFull" class="btn btn-outline-success py-0 px-2 fw-semibold" style="font-size: 0.7rem;" title="Lunasi semua faktur supplier ini">
                                                    Lunas Semua
                                                </button>
                                                @if ($this->batchHasOverdueInvoices)
                                                    <button type="button" wire:click="setBatchOverdueOnly" class="btn btn-outline-danger py-0 px-2 fw-semibold" style="font-size: 0.7rem;" title="Lunasi faktur yang sudah jatuh tempo saja">
                                                        Jatuh Tempo
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="clearBatchAllocations" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.7rem;" title="Reset semua alokasi">
                                                    Reset
                                                </button>
                                            </div>
                                        </div>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white fw-bold">Rp</span>
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                autocomplete="off"
                                                wire:ignore
                                                wire:key="batch-total-input-{{ $batchSupplier->id }}"
                                                x-data="moneyInput($wire, 'batchTotalNominal', {{ (float) ($batchTotalNominal ?: 0) }}, 450)"
                                                @focus="onFocus($el)"
                                                @input="onInput($el)"
                                                @blur="onBlur()"
                                                placeholder="Ketik nominal transfer (auto-alokasi FIFO)..."
                                                class="form-control fw-bold text-end font-monospace @error('batchTotalNominal') is-invalid @enderror"
                                            >
                                        </div>
                                        <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                            Total hutang supplier: <strong class="font-monospace text-danger">Rp {{ number_format($this->batchMaxDebtTotal, 0, ',', '.') }}</strong> (ketik nominal untuk auto-bagi dari faktur tertua).
                                        </div>
                                        @error('batchTotalNominal')
                                            <div class="small text-danger mt-1 fw-semibold">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label small fw-bold mb-1">Tanggal Bayar <span class="text-danger">*</span></label>
                                        <input type="date" wire:model="batchTanggalBayar" class="form-control form-control-sm @error('batchTanggalBayar') is-invalid @enderror" required>
                                        @error('batchTanggalBayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-6 col-md-4">
                                        <label class="form-label small fw-bold mb-1">Metode Bayar <span class="text-danger">*</span></label>
                                        <select wire:model="batchMetodePembayaran" class="form-select form-select-sm @error('batchMetodePembayaran') is-invalid @enderror">
                                            <option value="transfer">Transfer Bank</option>
                                            <option value="tunai">Tunai (Cash)</option>
                                            <option value="giro">Bilyet Giro / Cek</option>
                                            @if ((float) ($batchSupplier->saldo_kredit ?? 0) > 0)
                                                <option value="saldo_kredit">Saldo Deposit Retur</option>
                                            @endif
                                            <option value="lainnya">Lainnya</option>
                                        </select>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-bold mb-1">Catatan / No. Referensi Transfer</label>
                                        <input type="text" wire:model="batchKeterangan" class="form-control form-control-sm" placeholder="Contoh: Transfer BCA Ref #882910 — Pelunasan 3 faktur Vifon">
                                    </div>
                                </div>
                            </div>

                            <!-- Allocation Table per Invoice -->
                            <div class="table-responsive border rounded-3">
                                <table class="table table-bordered table-sm align-middle mb-0 table-mobile-cards">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Faktur / PO</th>
                                            <th class="text-nowrap">Jatuh Tempo</th>
                                            <th class="text-end text-nowrap">Sisa Hutang</th>
                                            <th style="width: 225px;" class="text-end text-nowrap">Nominal Dialokasikan</th>
                                            <th style="width: 90px;" class="text-center">Cepat</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($batchAllocations as $invId => $alloc)
                                            @php
                                                $allocNum = (float) ($alloc['nominal'] ?: 0);
                                                $sisaNum = (float) $alloc['sisa_hutang'];
                                                $isFullAlloc = $allocNum > 0 && abs($allocNum - $sisaNum) < 0.01;
                                                $dueDiff = $alloc['due_diff_days'];
                                            @endphp
                                            <tr class="{{ $allocNum > 0 ? 'table-success-subtle' : '' }}" wire:key="batch-alloc-row-{{ $invId }}">
                                                <td data-label="Faktur / PO">
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        <span class="fw-bold font-monospace text-primary small">{{ $alloc['no_pembelian'] }}</span>
                                                        @if (!empty($alloc['is_partial']))
                                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.62rem;">Parsial</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        Tgl {{ $alloc['tanggal'] }}
                                                        @if ($alloc['no_faktur_supplier'])
                                                            &bull; {{ $alloc['no_faktur_supplier'] }}
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-label="Jatuh Tempo" class="text-nowrap small">
                                                    @if ($alloc['jatuh_tempo'])
                                                        <div class="fw-semibold">{{ $alloc['jatuh_tempo'] }}</div>
                                                        @if ($dueDiff !== null && $dueDiff < 0)
                                                            <span class="badge bg-danger" style="font-size: 0.64rem;">Telat {{ abs($dueDiff) }} hr</span>
                                                        @elseif ($dueDiff === 0)
                                                            <span class="badge bg-warning text-dark" style="font-size: 0.64rem;">Hari Ini</span>
                                                        @elseif ($dueDiff !== null && $dueDiff <= 7)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border" style="font-size: 0.64rem;">H-{{ $dueDiff }}</span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td data-label="Sisa Hutang" class="text-md-end font-monospace fw-semibold text-danger text-nowrap">
                                                    Rp {{ number_format($sisaNum, 0, ',', '.') }}
                                                </td>
                                                <td data-label="Alokasi Bayar">
                                                    <div class="input-group input-group-sm ms-md-auto" style="max-width: 195px;">
                                                        <span class="input-group-text bg-light text-muted">Rp</span>
                                                        <input
                                                            type="text"
                                                            inputmode="numeric"
                                                            autocomplete="off"
                                                            wire:ignore
                                                            wire:key="batch-alloc-input-{{ $invId }}"
                                                            x-data="moneyInput($wire, 'batchAllocations.{{ $invId }}.nominal', {{ $allocNum }}, 450)"
                                                            @focus="onFocus($el)"
                                                            @input="onInput($el)"
                                                            @blur="onBlur()"
                                                            placeholder="0"
                                                            class="form-control text-end fw-bold font-monospace"
                                                        >
                                                    </div>
                                                    @if ($isFullAlloc)
                                                        <div class="text-md-end mt-1">
                                                            <span class="badge bg-success-subtle text-success" style="font-size: 0.64rem;">Akan Lunas</span>
                                                        </div>
                                                    @elseif ($allocNum > 0)
                                                        <div class="text-md-end mt-1 text-muted" style="font-size: 0.68rem;">
                                                            Sisa: Rp {{ number_format(max(0, $sisaNum - $allocNum), 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td data-label="Aksi Cepat" class="text-end text-md-center text-nowrap">
                                                    @if ($allocNum > 0)
                                                        <button type="button" wire:click="clearInvoiceAllocation({{ $invId }})" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.72rem;" title="Kosongkan alokasi faktur ini">
                                                            <i class="bi bi-x"></i> 0
                                                        </button>
                                                    @else
                                                        <button type="button" wire:click="setInvoiceFull({{ $invId }})" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;" title="Isi penuh sisa hutang faktur ini">
                                                            Penuh
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small">
                                <span class="badge bg-primary me-1">{{ $this->batchAllocatedCount }} Faktur</span>
                                <span class="text-muted">Total Dibayar:</span>
                                <strong class="text-success font-monospace fs-6 ms-1">
                                    Rp {{ number_format($this->batchAllocatedTotal, 0, ',', '.') }}
                                </strong>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" wire:click="closeBatchPaymentModal" class="btn btn-secondary btn-sm px-3">Batal</button>
                                <button
                                    type="submit"
                                    class="btn btn-primary btn-sm px-4 fw-bold"
                                    wire:loading.attr="disabled"
                                    @disabled($this->batchAllocatedTotal <= 0)
                                >
                                    <span wire:loading.remove wire:target="processBatchPayment">
                                        <i class="bi bi-check-circle me-1"></i>Konfirmasi Pembayaran
                                    </span>
                                    <span wire:loading wire:target="processBatchPayment">
                                        <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>

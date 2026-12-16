<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
    @endphp

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1">Retur dari Pelanggan</h4>
            <p class="text-muted small mb-0">Kelola retur multi-barang, inspeksi kondisi Layak Jual / Rusak (BS), potong piutang, refund, tukar barang, dan saldo kredit pelanggan.</p>
        </div>
        @can('create_customer_returns')
            <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
                <a href="{{ route('retur-pelanggan.create') }}" class="btn btn-primary w-100 w-md-auto text-nowrap">
                    <i class="bi bi-plus-circle me-1"></i>Catat Retur Baru
                </a>
            </div>
        @endcan
    </div>

    <!-- Flash Alerts -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small fw-semibold">Retur Aktif</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="bi bi-arrow-return-left"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark font-monospace">{{ number_format($totalReturAktif, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Dokumen sesuai filter</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small fw-semibold">Total Nilai Retur</span>
                        <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-cash-coin"></i></span>
                    </div>
                    <div class="fs-5 fw-bold text-danger font-monospace text-truncate">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Nilai bersih setelah potongan</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small fw-semibold">Kondisi Fisik</span>
                        <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-box-seam"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">
                            Layak: {{ $fmtQty($totalLayakQty) }}
                        </span>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace">
                            BS: {{ $fmtQty($totalRusakQty) }}
                        </span>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Hanya Layak Jual masuk stok</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small fw-semibold">Dibatalkan (Void)</span>
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill"><i class="bi bi-x-octagon"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-secondary font-monospace">{{ number_format($totalDibatalkan, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Riwayat retur dibatalkan</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Filter & Quick Pills Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <!-- Quick Filter Pills -->
            <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap pb-2 mb-3 border-bottom">
                @php
                    $activePill = $statusFilter === 'dibatalkan' ? 'dibatalkan' : ($metodeFilter ?: 'aktif');
                @endphp
                <button type="button" wire:click="setQuickFilter('aktif')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'aktif' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    Semua Aktif
                </button>
                <button type="button" wire:click="setQuickFilter('potong_piutang')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'potong_piutang' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-receipt-cutoff me-1"></i>Potong Piutang
                </button>
                <button type="button" wire:click="setQuickFilter('refund')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'refund' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-cash-coin me-1"></i>Refund
                </button>
                <button type="button" wire:click="setQuickFilter('tukar_barang')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'tukar_barang' ? 'btn-info text-white fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-arrow-left-right me-1"></i>Tukar Barang
                </button>
                <button type="button" wire:click="setQuickFilter('saldo_kredit')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'saldo_kredit' ? 'btn-success fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-wallet2 me-1"></i>Saldo Kredit
                </button>
                <button type="button" wire:click="setQuickFilter('dibatalkan')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'dibatalkan' ? 'btn-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-x-circle me-1"></i>Dibatalkan ({{ $totalDibatalkan }})
                </button>
            </div>

            <!-- Search, Warehouse & Date Range Filters -->
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-xl-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Pencarian</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control border-start-0"
                            placeholder="No. retur, faktur, pelanggan, barang...">
                        @if (filled($search))
                            <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-xl-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Gudang Penerima</label>
                    <select wire:model.live="gudangFilter" class="form-select form-select-sm">
                        <option value="">Semua Gudang</option>
                        @foreach ($gudangs as $g)
                            <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-5 col-xl-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Rentang Tanggal</label>
                    <x-date-range-picker
                        startModel="startDate"
                        endModel="endDate"
                        :startValue="$startDate"
                        :endValue="$endDate"
                        placeholder="Semua Tanggal"
                        size="sm"
                    />
                </div>
                <div class="col-12 col-xl-1 d-grid">
                    @if (filled($search) || filled($gudangFilter) || filled($metodeFilter) || filled($startDate) || filled($endDate) || $statusFilter !== 'aktif')
                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-outline-secondary text-nowrap" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i><span class="d-xl-none ms-1">Reset</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (6 Balanced Columns Desktop/Tablet + Clean Mobile Cards) -->
    <div class="card border-0 shadow-sm">
        @if ($returs->isEmpty())
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-arrow-return-left display-5 d-block mb-2 opacity-50"></i>
                <h6 class="fw-bold text-dark mb-1">Belum ada data retur pelanggan</h6>
                <p class="small mb-3">Tidak ada transaksi retur yang cocok dengan filter saat ini.</p>
                @can('create_customer_returns')
                    <a href="{{ route('retur-pelanggan.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i>Catat Retur Baru
                    </a>
                @endcan
            </div>
        @else
            <!-- Desktop & Tablet Table (>= 992px, 6 Balanced Columns — Zero Overflow with Sidebar Open) -->
            <div class="table-responsive-lg d-none d-lg-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">No. Retur &amp; Faktur</th>
                            <th class="py-3">Tanggal &amp; Pelanggan</th>
                            <th class="py-3">Barang &amp; Kondisi</th>
                            <th class="py-3 text-end">Penyelesaian &amp; Nilai</th>
                            <th class="pe-3 py-3 text-end" style="width: 112px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($returs as $index => $retur)
                            @php
                                $isVoid = $retur->isDibatalkan();
                                $metode = $retur->metode_penyelesaian ?? \App\Domains\Returns\Enums\MetodePenyelesaianRetur::Refund;
                                $detailCount = $retur->details->count();
                                $firstItem = $retur->details->first();
                                $primaryProdName = $firstItem?->produk?->nama ?? $retur->produk?->nama ?? '-';
                                $layakQty = $retur->layak_jual_qty;
                                $rusakQty = $retur->rusak_qty;
                                $nilaiRetur = (float) ($retur->total_nilai_retur ?: $retur->subtotal);
                            @endphp
                            <tr wire:key="ret-row-{{ $retur->id }}" class="{{ $isVoid ? 'table-light opacity-75' : '' }}">
                                <td class="ps-3 text-center text-muted small">
                                    {{ $returs->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="fw-bold text-decoration-none font-monospace small {{ $isVoid ? 'text-decoration-line-through text-muted' : 'text-primary' }}">
                                            {{ $retur->no_retur }}
                                        </a>
                                        @if ($isVoid)
                                            <span class="badge bg-secondary" style="font-size: 0.65rem;">DIBATALKAN</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1" style="font-size: 0.74rem;">
                                        @if ($retur->penjualan)
                                            <i class="bi bi-receipt me-1"></i><span class="font-monospace">{{ $retur->penjualan->no_penjualan }}</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;">Tanpa Faktur</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small text-truncate" style="max-width: 190px;" title="{{ $retur->pelanggan?->nama ?? '-' }}">
                                        {{ $retur->pelanggan?->nama ?? '-' }}
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $retur->tanggal?->format('d/m/Y') ?? '-' }}
                                        @if ($retur->gudang)
                                            &bull; {{ $retur->gudang->nama_gudang }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark small text-truncate" style="max-width: 210px;" title="{{ $primaryProdName }}">
                                        {{ $primaryProdName }}
                                        @if ($detailCount > 1)
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;">+{{ $detailCount - 1 }} item</span>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                        @if ($layakQty > 0)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.66rem;">
                                                Layak: {{ $fmtQty($layakQty) }}
                                            </span>
                                        @endif
                                        @if ($rusakQty > 0)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.66rem;">
                                                Rusak/BS: {{ $fmtQty($rusakQty) }}
                                            </span>
                                        @endif
                                        @if ($retur->tukarDetails->isNotEmpty())
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.66rem;">
                                                Tukar {{ $retur->tukarDetails->count() }} item
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="fw-bold font-monospace small {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-dark' }}">
                                        Rp {{ number_format($nilaiRetur, 0, ',', '.') }}
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge {{ $metode->badgeClass() }}" style="font-size: 0.68rem;">
                                            <i class="bi {{ $metode->icon() }} me-1"></i>{{ $metode->shortLabel() }}
                                        </span>
                                    </div>
                                </td>
                                <td class="pe-3 text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                            Detail
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Cetak Dokumen">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('retur-pelanggan.print.bukti', $retur->id) }}" target="_blank">
                                                        <i class="bi bi-printer me-2 text-primary"></i>Cetak Bukti Retur (A4)
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('retur-pelanggan.print.thermal', $retur->id) }}" target="_blank">
                                                        <i class="bi bi-receipt me-2 text-dark"></i>Cetak Struk Thermal
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile & Small Tablet Cards (< 992px) -->
            <div class="d-lg-none">
                @foreach ($returs as $retur)
                    @php
                        $isVoid = $retur->isDibatalkan();
                        $metode = $retur->metode_penyelesaian ?? \App\Domains\Returns\Enums\MetodePenyelesaianRetur::Refund;
                        $detailCount = $retur->details->count();
                        $firstItem = $retur->details->first();
                        $primaryProdName = $firstItem?->produk?->nama ?? $retur->produk?->nama ?? '-';
                        $layakQty = $retur->layak_jual_qty;
                        $rusakQty = $retur->rusak_qty;
                        $nilaiRetur = (float) ($retur->total_nilai_retur ?: $retur->subtotal);
                    @endphp
                    <div wire:key="ret-mob-{{ $retur->id }}" class="p-3 border-bottom {{ $isVoid ? 'bg-light opacity-75' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="fw-bold font-monospace text-decoration-none {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-primary' }}">
                                        {{ $retur->no_retur }}
                                    </a>
                                    @if ($isVoid)
                                        <span class="badge bg-secondary" style="font-size: 0.65rem;">DIBATALKAN</span>
                                    @endif
                                </div>
                                <div class="small text-muted mt-1">
                                    {{ $retur->tanggal?->format('d/m/Y') ?? '-' }} &bull;
                                    @if ($retur->penjualan)
                                        <span class="font-monospace">{{ $retur->penjualan->no_penjualan }}</span>
                                    @else
                                        <span>Tanpa Faktur</span>
                                    @endif
                                </div>
                            </div>
                            <span class="badge {{ $metode->badgeClass() }} flex-shrink-0">
                                <i class="bi {{ $metode->icon() }} me-1"></i>{{ $metode->shortLabel() }}
                            </span>
                        </div>

                        <div class="mb-2">
                            <div class="fw-semibold text-dark small">{{ $retur->pelanggan?->nama ?? '-' }}</div>
                            <div class="text-muted small">
                                {{ $primaryProdName }}
                                @if ($detailCount > 1)
                                    <span class="badge bg-light text-secondary border ms-1">+{{ $detailCount - 1 }} item</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                @if ($layakQty > 0)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">Layak: {{ $fmtQty($layakQty) }}</span>
                                @endif
                                @if ($rusakQty > 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.68rem;">BS: {{ $fmtQty($rusakQty) }}</span>
                                @endif
                            </div>
                            <div class="fw-bold font-monospace {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-dark' }}">
                                Rp {{ number_format($nilaiRetur, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-2 pt-2 border-top">
                            <a href="{{ route('retur-pelanggan.show', $retur->id) }}" class="btn btn-sm btn-outline-primary flex-fill">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                            <a href="{{ route('retur-pelanggan.print.bukti', $retur->id) }}" target="_blank" class="btn btn-sm btn-light border">
                                <i class="bi bi-printer"></i> A4
                            </a>
                            <a href="{{ route('retur-pelanggan.print.thermal', $retur->id) }}" target="_blank" class="btn btn-sm btn-light border">
                                <i class="bi bi-receipt"></i> Struk
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($returs->hasPages())
                <div class="card-footer bg-white border-top py-3">
                    {{ $returs->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
    @endphp

    <!-- Header (Top-Right Action Standard) -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1">Retur Barang ke Supplier</h4>
            <p class="text-muted small mb-0">Kelola retur multi-barang ke pabrik/supplier, pantau klaim pending, potong hutang, tukar pengganti, dan saldo deposit supplier.</p>
        </div>
        @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
            <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
                <a href="{{ route('retur-supplier.create') }}" class="btn btn-primary w-100 w-md-auto text-nowrap">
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
                        <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="bi bi-box-arrow-up-right"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark font-monospace">{{ number_format($totalReturAktif, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Dokumen sesuai filter</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 {{ $totalPending > 0 ? 'border-start border-4 border-warning' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small fw-semibold">Klaim Pending</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill"><i class="bi bi-hourglass-split"></i></span>
                    </div>
                    <div class="fs-4 fw-bold {{ $totalPending > 0 ? 'text-warning-emphasis' : 'text-dark' }} font-monospace">{{ number_format($totalPending, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Menunggu respons supplier</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    @if ($canViewPrices)
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-muted small fw-semibold">Total Nilai Klaim</span>
                            <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-cash-stack"></i></span>
                        </div>
                        <div class="fs-5 fw-bold text-primary font-monospace text-truncate">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Estimasi nilai barang diretur</div>
                    @else
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-muted small fw-semibold">Total Qty Retur</span>
                            <span class="badge bg-info-subtle text-info-emphasis rounded-pill"><i class="bi bi-boxes"></i></span>
                        </div>
                        <div class="fs-4 fw-bold text-dark font-monospace">{{ $fmtQty($totalQtyRetur) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Unit dikirim ke supplier</div>
                    @endif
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
            <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap pb-2 mb-3 border-bottom">
                @php
                    $activePill = $statusFilter === 'dibatalkan'
                        ? 'dibatalkan'
                        : ($statusFilter === 'menunggu_supplier' ? 'menunggu_supplier' : ($metodeFilter ?: 'aktif'));
                @endphp
                <button type="button" wire:click="setQuickFilter('aktif')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'aktif' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    Semua Aktif
                </button>
                <button type="button" wire:click="setQuickFilter('menunggu_supplier')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'menunggu_supplier' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-hourglass-split me-1"></i>Menunggu Supplier ({{ $totalPending }})
                </button>
                <button type="button" wire:click="setQuickFilter('potong_hutang')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'potong_hutang' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-journal-minus me-1"></i>Potong Hutang
                </button>
                <button type="button" wire:click="setQuickFilter('tukar_barang')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'tukar_barang' ? 'btn-info text-white fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-arrow-left-right me-1"></i>Tukar Pengganti
                </button>
                <button type="button" wire:click="setQuickFilter('refund')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'refund' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-cash-coin me-1"></i>Refund
                </button>
                <button type="button" wire:click="setQuickFilter('saldo_kredit')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'saldo_kredit' ? 'btn-success fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-wallet2 me-1"></i>Saldo Deposit
                </button>
                <button type="button" wire:click="setQuickFilter('dibatalkan')"
                    class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $activePill === 'dibatalkan' ? 'btn-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-x-circle me-1"></i>Dibatalkan ({{ $totalDibatalkan }})
                </button>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-xl-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Pencarian</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control border-start-0"
                            placeholder="No. retur, PO, supplier, barang...">
                        @if (filled($search))
                            <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        @endif
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Supplier</label>
                    <select wire:model.live="supplierFilter" class="form-select form-select-sm">
                        <option value="">Semua Supplier</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Gudang Asal</label>
                    <select wire:model.live="gudangFilter" class="form-select form-select-sm">
                        <option value="">Semua Gudang</option>
                        @foreach ($gudangs as $g)
                            <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-9 col-xl-3">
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
                <div class="col-12 col-md-3 col-xl-1 d-grid">
                    @if (filled($search) || filled($supplierFilter) || filled($gudangFilter) || filled($metodeFilter) || filled($startDate) || filled($endDate) || $statusFilter !== 'aktif')
                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-outline-secondary text-nowrap" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i><span class="d-xl-none ms-1">Reset</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (6 Balanced Columns Desktop/Tablet + Mobile Cards) -->
    <div class="card border-0 shadow-sm">
        @if ($returs->isEmpty())
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-box-arrow-up-right display-5 d-block mb-2 opacity-50"></i>
                <h6 class="fw-bold text-dark mb-1">Belum ada data retur ke supplier</h6>
                <p class="small mb-3">Tidak ada transaksi retur supplier yang cocok dengan filter saat ini.</p>
                @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
                    <a href="{{ route('retur-supplier.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i>Catat Retur Baru
                    </a>
                @endcan
            </div>
        @else
            <div class="table-responsive-lg d-none d-lg-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">No. Retur &amp; Ref PO</th>
                            <th class="py-3">Tanggal &amp; Supplier</th>
                            <th class="py-3">Barang &amp; Sumber</th>
                            <th class="py-3 text-end">Status &amp; {{ $canViewPrices ? 'Nilai' : 'Penyelesaian' }}</th>
                            <th class="pe-3 py-3 text-end" style="width: 112px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($returs as $index => $retur)
                            @php
                                $isVoid = $retur->isDibatalkan();
                                $isPending = $retur->isPending();
                                $metode = $retur->metode_penyelesaian;
                                $detailCount = $retur->details->count();
                                $firstItem = $retur->details->first();
                                $primaryProdName = $firstItem?->produk?->nama ?? $retur->produk?->nama ?? '-';
                                $stokGudangQty = $retur->stok_gudang_qty;
                                $barangBsQty = $retur->barang_bs_qty;
                            @endphp
                            <tr wire:key="rs-row-{{ $retur->id }}" class="{{ $isVoid ? 'table-light opacity-75' : '' }}">
                                <td class="ps-3 text-center text-muted small">{{ $returs->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <a href="{{ route('retur-supplier.show', $retur->id) }}" class="fw-bold text-decoration-none font-monospace small {{ $isVoid ? 'text-decoration-line-through text-muted' : 'text-primary' }}">
                                            {{ $retur->no_retur }}
                                        </a>
                                        @if ($isVoid)
                                            <span class="badge bg-secondary" style="font-size: 0.65rem;">VOID</span>
                                        @elseif ($isPending)
                                            <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">PENDING</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1" style="font-size: 0.74rem;">
                                        @if ($retur->pembelian)
                                            <i class="bi bi-file-earmark-text me-1"></i><span class="font-monospace">{{ $retur->pembelian->no_pembelian }}</span>
                                        @else
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.66rem;">Tanpa PO</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small text-truncate" style="max-width: 190px;" title="{{ $retur->supplier?->nama_supplier ?? '-' }}">
                                        {{ $retur->supplier?->nama_supplier ?? '-' }}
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
                                        @if ($stokGudangQty > 0)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.66rem;">
                                                Stok: {{ $fmtQty($stokGudangQty) }}
                                            </span>
                                        @endif
                                        @if ($barangBsQty > 0)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.66rem;">
                                                BS: {{ $fmtQty($barangBsQty) }}
                                            </span>
                                        @endif
                                        @if ($retur->tukarDetails->isNotEmpty())
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.66rem;">
                                                Ganti {{ $retur->tukarDetails->count() }} item
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($canViewPrices)
                                        <div class="fw-bold font-monospace small {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-dark' }}">
                                            Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}
                                        </div>
                                    @endif
                                    <div class="mt-1">
                                        @if ($isPending)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                                <i class="bi bi-hourglass-split me-1"></i>Menunggu Supplier
                                            </span>
                                        @elseif ($metode)
                                            <span class="badge {{ $metode->badgeClass() }}" style="font-size: 0.68rem;">
                                                <i class="bi {{ $metode->icon() }} me-1"></i>{{ $metode->shortLabel() }}
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border" style="font-size: 0.68rem;">Selesai</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="pe-3 text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('retur-supplier.show', $retur->id) }}" class="btn btn-sm {{ $isPending ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary' }} py-1 px-2">
                                            {{ $isPending ? 'Proses' : 'Detail' }}
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Cetak Dokumen">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('retur-supplier.print.bukti', $retur->id) }}" target="_blank">
                                                        <i class="bi bi-printer me-2 text-primary"></i>Surat Jalan / Nota Debet (A4)
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('retur-supplier.print.thermal', $retur->id) }}" target="_blank">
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
                        $isPending = $retur->isPending();
                        $metode = $retur->metode_penyelesaian;
                        $detailCount = $retur->details->count();
                        $firstItem = $retur->details->first();
                        $primaryProdName = $firstItem?->produk?->nama ?? $retur->produk?->nama ?? '-';
                    @endphp
                    <div wire:key="rs-mob-{{ $retur->id }}" class="p-3 border-bottom {{ $isVoid ? 'bg-light opacity-75' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <a href="{{ route('retur-supplier.show', $retur->id) }}" class="fw-bold font-monospace text-decoration-none {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-primary' }}">
                                        {{ $retur->no_retur }}
                                    </a>
                                    @if ($isVoid)
                                        <span class="badge bg-secondary" style="font-size: 0.65rem;">VOID</span>
                                    @endif
                                </div>
                                <div class="small text-muted mt-1">
                                    {{ $retur->tanggal?->format('d/m/Y') ?? '-' }} &bull;
                                    {{ $retur->pembelian?->no_pembelian ?? 'Tanpa PO' }}
                                </div>
                            </div>
                            @if ($isPending)
                                <span class="badge bg-warning text-dark flex-shrink-0">Menunggu Supplier</span>
                            @elseif ($metode)
                                <span class="badge {{ $metode->badgeClass() }} flex-shrink-0">{{ $metode->shortLabel() }}</span>
                            @endif
                        </div>

                        <div class="mb-2">
                            <div class="fw-semibold text-dark small">{{ $retur->supplier?->nama_supplier ?? '-' }}</div>
                            <div class="text-muted small">
                                {{ $primaryProdName }}
                                @if ($detailCount > 1)
                                    <span class="badge bg-light text-secondary border ms-1">+{{ $detailCount - 1 }} item</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            <span class="small text-muted">{{ $fmtQty((float) $retur->jumlah) }} unit</span>
                            @if ($canViewPrices)
                                <div class="fw-bold font-monospace {{ $isVoid ? 'text-muted text-decoration-line-through' : 'text-dark' }}">
                                    Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>

                        <div class="d-flex gap-2 mt-2 pt-2 border-top">
                            <a href="{{ route('retur-supplier.show', $retur->id) }}" class="btn btn-sm {{ $isPending ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary' }} flex-fill">
                                <i class="bi bi-eye me-1"></i>{{ $isPending ? 'Selesaikan / Detail' : 'Detail' }}
                            </a>
                            <a href="{{ route('retur-supplier.print.bukti', $retur->id) }}" target="_blank" class="btn btn-sm btn-light border">
                                <i class="bi bi-printer"></i> A4
                            </a>
                            <a href="{{ route('retur-supplier.print.thermal', $retur->id) }}" target="_blank" class="btn btn-sm btn-light border">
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

<div>
    @php
        $fmtQty = fn (float $n): string => floor($n) == $n ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
        $canViewHpp = auth()->user()?->can('view_purchase_prices') ?? false;
    @endphp

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1 text-dark">Catatan Produksi Barang Jadi</h4>
            <p class="text-muted small mb-0">Kelola hasil cetak/produksi workshop yang masuk ke stok gudang beserta pemakaian bahan baku.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap w-100 w-md-auto flex-shrink-0">
            @can('view_stock')
                <a href="{{ route('stok.mutasi.index') }}" class="btn btn-outline-secondary px-2 px-sm-3 d-inline-flex align-items-center justify-content-center gap-1 flex-fill flex-md-grow-0 text-nowrap">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>Mutasi Stok</span>
                </a>
            @endcan
            @can('create', \App\Domains\Production\Models\Produksi::class)
                <a href="{{ route('produksi.create') }}" class="btn btn-primary px-2 px-sm-3 shadow-sm d-inline-flex align-items-center justify-content-center gap-1 flex-fill flex-md-grow-0 text-nowrap">
                    <i class="bi bi-plus-lg"></i>
                    <span class="fw-semibold">Catat Produksi Baru</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Compact Uniform KPI Summary Cards -->
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-primary border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Total Batch</span>
                        <h5 class="fw-bold text-primary mb-0 text-truncate">{{ number_format($totalBatch) }} Batch</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Produksi selesai &amp; aktif</small>
                    </div>
                    <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-gear-wide-connected fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-info border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Output Barang Jadi</span>
                        <h5 class="fw-bold text-dark mb-0 font-monospace text-truncate">{{ $fmtQty((float) $totalOutputQty) }} Unit</h5>
                        <small class="text-info-emphasis d-block text-truncate" style="font-size: 0.72rem;">{{ number_format($totalJenisProduk) }} varian produk</small>
                    </div>
                    <div class="p-2 bg-info-subtle text-info-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-success border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Estimasi Nilai (HPP)</span>
                        @if ($canViewHpp)
                            <h5 class="fw-bold text-success mb-0 font-monospace text-truncate">Rp {{ number_format($estimasiNilaiOutput, 0, ',', '.') }}</h5>
                            <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Nilai aset barang jadi masuk</small>
                        @else
                            <h5 class="fw-bold text-muted fst-italic mb-0 text-truncate">Rp ***</h5>
                            <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Khusus akses harga modal</small>
                        @endif
                    </div>
                    <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-graph-up-arrow fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="$set('statusFilter', '{{ $statusFilter === 'dibatalkan' ? 'aktif' : 'dibatalkan' }}')"
                class="card shadow-sm h-100 border-start border-secondary border-4 {{ $statusFilter === 'dibatalkan' ? 'border border-danger bg-danger-subtle bg-opacity-10' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk melihat daftar batch yang dibatalkan"
            >
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Batch Dibatalkan</span>
                        <h5 class="fw-bold {{ $totalDibatalkan > 0 ? 'text-danger' : 'text-secondary' }} mb-0 text-truncate">{{ number_format($totalDibatalkan) }} Batch</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Produksi internal workshop</small>
                    </div>
                    <div class="p-2 bg-secondary-subtle text-secondary rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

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

    <!-- Unified Sleek Filter Card (Status Pills Header + 3-Control Filter Row) -->
    <div class="card border-0 shadow-sm mb-3 mb-md-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable flex-nowrap gap-1 pb-1 pb-md-0" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="$set('statusFilter', 'aktif')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'aktif' ? 'active bg-primary text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                        >
                            <i class="bi bi-check-circle me-1"></i>Aktif / Selesai
                            <span class="badge ms-1 {{ $statusFilter === 'aktif' ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $totalBatch }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="$set('statusFilter', 'dibatalkan')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'dibatalkan' ? 'active bg-danger text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                        >
                            <i class="bi bi-x-circle me-1"></i>Dibatalkan
                            <span class="badge ms-1 {{ $statusFilter === 'dibatalkan' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }}">
                                {{ $totalDibatalkan }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="$set('statusFilter', 'semua')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $statusFilter === 'semua' ? 'active bg-dark text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                        >
                            Semua Status
                        </button>
                    </li>
                </ul>

                @if ($search !== '' || $gudangFilter !== '' || $statusFilter !== 'aktif' || $startDate !== '' || $endDate !== '')
                    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <div class="card-body p-2 p-md-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5 col-lg-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            class="form-control border-start-0 ps-0"
                            placeholder="Cari no. produksi, produk, shift, atau catatan..."
                        >
                        @if (filled($search))
                            <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary border-start-0 border text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-building"></i></span>
                        <select wire:model.live="gudangFilter" class="form-select border-start-0 ps-0" aria-label="Gudang Penerima">
                            <option value="">Semua Gudang</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4 d-flex justify-content-md-end">
                    <div class="w-100" style="max-width: 290px;">
                        <x-date-range-picker placeholder="Semua Tanggal" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Desktop 6-Column Table) -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                @forelse ($produksis as $p)
                    @php
                        $isCancelled = $p->trashed();
                        $nilaiOutput = $p->estimasi_nilai_output;
                        $bahanCount = $p->bahanMutations->count();
                        $totalQtyBatch = (float) $p->details->sum('jumlah');
                    @endphp
                    <div class="p-3 border-bottom {{ $isCancelled ? 'bg-danger-subtle bg-opacity-25' : '' }}" wire:key="prod-mob-{{ $p->id }}">
                        <!-- Top Row: No. Produksi + Date & Gudang -->
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <a href="{{ route('produksi.show', $p->id) }}" class="fw-bold font-monospace text-decoration-none {{ $isCancelled ? 'text-danger text-decoration-line-through' : 'text-primary' }}">
                                        {{ $p->no_produksi }}
                                    </a>
                                    @if ($isCancelled)
                                        <span class="badge bg-danger" style="font-size: 0.66rem;">DIBATALKAN</span>
                                    @endif
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $p->tanggal->format('d/m/Y') }} &bull; {{ $p->created_at?->format('H:i') }}
                                </div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle flex-shrink-0 text-nowrap" style="font-size: 0.7rem;">
                                <i class="bi bi-building me-1"></i>{{ $p->gudang->nama_gudang ?? '-' }}
                            </span>
                        </div>

                        <!-- Finished Goods & Output Box -->
                        <div class="p-2 rounded-3 bg-light border mb-2">
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach ($p->details->take(3) as $detail)
                                    <span class="badge bg-white text-dark border fw-normal text-wrap text-start" style="font-size: 0.72rem;">
                                        <strong>{{ $detail->produk->nama ?? 'Produk' }}</strong>:
                                        <span class="text-success fw-bold">+{{ $fmtQty((float) $detail->jumlah) }} {{ $detail->produk?->satuan?->value ?? '' }}</span>
                                    </span>
                                @endforeach
                                @if ($p->details->count() > 3)
                                    <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.7rem;">
                                        +{{ $p->details->count() - 3 }} item
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top flex-wrap gap-2">
                                <div style="font-size: 0.73rem;" class="text-muted">
                                    <strong>{{ $p->details->count() }} jenis</strong> ({{ $fmtQty($totalQtyBatch) }} unit)
                                    @if ($bahanCount > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size: 0.66rem;">
                                            {{ $bahanCount }} bahan
                                        </span>
                                    @endif
                                </div>
                                @if ($canViewHpp)
                                    <div class="text-end ms-auto">
                                        <span class="text-muted" style="font-size: 0.68rem;">HPP:</span>
                                        <span class="fw-bold font-monospace {{ $isCancelled ? 'text-muted text-decoration-line-through' : 'text-success' }}">
                                            Rp {{ number_format($nilaiOutput, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Notes & Action Buttons -->
                        <div class="text-muted text-truncate mb-2" style="font-size: 0.73rem;">
                            <i class="bi bi-person me-1"></i>{{ $p->user->name ?? ($p->creator->name ?? '-') }}
                            @if (filled($p->catatan))
                                &bull; <span class="text-dark">{{ $p->catatan }}</span>
                            @endif
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('produksi.show', $p->id) }}" class="btn btn-sm btn-outline-primary py-1 flex-fill text-nowrap">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                            <a href="{{ route('produksi.print.bukti', $p->id) }}" target="_blank" class="btn btn-sm btn-outline-dark py-1 px-2 flex-shrink-0" title="Cetak Bukti Produksi A4">
                                <i class="bi bi-printer"></i>
                            </a>
                            @can('create', \App\Domains\Production\Models\Produksi::class)
                                <a href="{{ route('produksi.create', ['duplicate_id' => $p->id]) }}" class="btn btn-sm btn-light border py-1 px-2 flex-shrink-0 text-nowrap" title="Duplikat Batch Produksi">
                                    <i class="bi bi-copy text-info me-1"></i>Duplikat
                                </a>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <div>Belum ada catatan produksi yang ditemukan.</div>
                    </div>
                @endforelse
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 6 Balanced Columns (Zero Overflow at 1024px) -->
            <div class="table-responsive-lg d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.3px;">
                            <th class="ps-3 py-3" style="width: 38px;">No</th>
                            <th class="py-3 text-nowrap">No. Produksi &amp; Gudang</th>
                            <th class="py-3 text-nowrap">Tanggal &amp; Petugas</th>
                            <th class="py-3">Barang Jadi &amp; Bahan</th>
                            <th class="text-end py-3 text-nowrap">Estimasi HPP</th>
                            <th class="text-end pe-3 py-3 text-nowrap" style="width: 112px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($produksis as $index => $p)
                            @php
                                $isCancelled = $p->trashed();
                                $nilaiOutput = $p->estimasi_nilai_output;
                                $bahanCount = $p->bahanMutations->count();
                                $totalQtyBatch = (float) $p->details->sum('jumlah');
                                $petugasName = $p->user->name ?? ($p->creator->name ?? '-');
                            @endphp
                            <tr class="{{ $isCancelled ? 'table-danger-subtle bg-opacity-25' : '' }}">
                                <!-- No -->
                                <td class="ps-3 text-muted small">{{ $produksis->firstItem() + $index }}</td>

                                <!-- No. Produksi & Gudang -->
                                <td class="text-nowrap">
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="{{ route('produksi.show', $p->id) }}" class="fw-bold font-monospace text-decoration-none {{ $isCancelled ? 'text-danger text-decoration-line-through' : 'text-primary' }}">
                                            {{ $p->no_produksi }}
                                        </a>
                                        @if ($isCancelled)
                                            <span class="badge bg-danger" style="font-size: 0.65rem;">DIBATALKAN</span>
                                        @endif
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                                            <i class="bi bi-building me-1"></i>{{ $p->gudang->nama_gudang ?? '-' }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Tanggal & Petugas -->
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark small">
                                        {{ $p->tanggal->format('d/m/Y') }}
                                        <span class="text-muted fw-normal ms-1" style="font-size: 0.72rem;">{{ $p->created_at?->format('H:i') }}</span>
                                    </div>
                                    <div class="small text-muted text-truncate" style="max-width: 125px; font-size: 0.72rem;" title="Dicatat oleh: {{ $petugasName }}">
                                        <i class="bi bi-person me-1"></i>{{ $petugasName }}
                                    </div>
                                </td>

                                <!-- Barang Jadi, Bahan & Catatan -->
                                <td style="min-width: 210px;">
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        @foreach ($p->details->take(2) as $detail)
                                            <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.72rem;">
                                                <strong>{{ \Illuminate\Support\Str::limit($detail->produk->nama ?? 'Produk', 28) }}</strong>
                                                <span class="text-success fw-bold ms-1">+{{ $fmtQty((float) $detail->jumlah) }} {{ $detail->produk?->satuan?->value ?? '' }}</span>
                                            </span>
                                        @endforeach
                                        @if ($p->details->count() > 2)
                                            <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.7rem;">
                                                +{{ $p->details->count() - 2 }} item
                                            </span>
                                        @endif
                                    </div>
                                    <div class="small text-muted d-flex flex-wrap align-items-center gap-2" style="font-size: 0.72rem;">
                                        <span><strong>{{ $p->details->count() }} jenis</strong> ({{ $fmtQty($totalQtyBatch) }} unit)</span>
                                        @if ($bahanCount > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;">
                                                <i class="bi bi-layers me-1"></i>{{ $bahanCount }} bahan
                                            </span>
                                        @endif
                                        @if (filled($p->catatan))
                                            <span class="text-secondary text-truncate" style="max-width: 190px;" title="{{ $p->catatan }}">
                                                &bull; {{ $p->catatan }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Estimasi Nilai (HPP) — Protected -->
                                <td class="text-end text-nowrap">
                                    @if ($canViewHpp)
                                        <span class="fw-bold font-monospace {{ $isCancelled ? 'text-muted text-decoration-line-through' : 'text-success' }}">
                                            Rp {{ number_format($nilaiOutput, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-muted fst-italic small">Rp ***</span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="text-end pe-3 text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('produksi.show', $p->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap" title="Lihat Detail Produksi">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </a>
                                        <div class="dropdown">
                                            <button
                                                class="btn btn-sm btn-light border py-1 px-2 text-secondary shadow-sm"
                                                type="button"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                title="Menu Produksi Lainnya"
                                            >
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('produksi.show', $p->id) }}">
                                                        <i class="bi bi-eye text-primary me-2"></i>Lihat Detail Batch
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('produksi.print.bukti', $p->id) }}" target="_blank">
                                                        <i class="bi bi-printer text-dark me-2"></i>Cetak Bukti Produksi (A4)
                                                    </a>
                                                </li>
                                                @can('create', \App\Domains\Production\Models\Produksi::class)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-info-emphasis" href="{{ route('produksi.create', ['duplicate_id' => $p->id]) }}">
                                                            <i class="bi bi-copy text-info me-2"></i>Duplikat Batch Ini
                                                        </a>
                                                    </li>
                                                @endcan
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <div>Belum ada catatan produksi yang ditemukan.</div>
                                    @if ($search !== '' || $gudangFilter !== '' || $statusFilter !== 'aktif' || $startDate !== '' || $endDate !== '')
                                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($produksis->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $produksis->links() }}
            </div>
        @endif
    </div>
</div>

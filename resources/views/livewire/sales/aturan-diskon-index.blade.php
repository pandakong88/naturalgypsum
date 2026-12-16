<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                Aturan Diskon & Promosi
                @if ($showTrashed)
                    <span class="badge bg-danger ms-1 ms-sm-2"><i class="bi bi-trash3 me-1"></i>Data Terhapus</span>
                @endif
            </h4>
            <p class="text-muted small mb-0">Kelola skema potongan harga, harga khusus ecer vs per dus/kemasan, dan promo otomatis kasir.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button wire:click="toggleShowTrashed" class="btn btn-sm {{ $showTrashed ? 'btn-outline-danger' : 'btn-outline-secondary' }}" title="{{ $showTrashed ? 'Kembali ke Data Aktif' : 'Lihat Aturan Terhapus' }}">
                <i class="bi {{ $showTrashed ? 'bi-arrow-left me-1' : 'bi-trash3 me-1' }}"></i>
                {{ $showTrashed ? 'Kembali ke Aturan Aktif' : 'Data Terhapus' }}
                @if ($trashedCount > 0 && ! $showTrashed)
                    <span class="badge bg-danger ms-1">{{ $trashedCount }}</span>
                @endif
            </button>
            @if (! $showTrashed)
                <button wire:click="openCreateModal" class="btn btn-sm btn-primary shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Aturan Diskon
                </button>
            @endif
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 mb-md-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Trashed Notice Banner -->
    @if ($showTrashed)
        <div class="alert alert-warning border-0 shadow-sm mb-3 mb-md-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning flex-shrink-0"></i>
                <div>
                    <strong>Mode Data Terhapus (Tempat Sampah)</strong>
                    <div class="small text-muted">Menampilkan aturan diskon yang sebelumnya dihapus. Anda dapat memulihkan (*Restore*) atau menghapus permanen data ini.</div>
                </div>
            </div>
            <button wire:click="toggleShowTrashed" class="btn btn-sm btn-outline-dark ms-auto">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </button>
        </div>
    @endif

    @if (! $showTrashed)
        <!-- Summary KPI Cards -->
        <div class="row g-2 g-md-3 mb-3 mb-md-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">Total Aturan</div>
                            <h4 class="fw-bold mb-0 text-dark">{{ number_format($totalCount) }}</h4>
                        </div>
                        <div class="bg-primary-subtle text-primary rounded p-2 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-tags fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">Sedang Berjalan</div>
                            <h4 class="fw-bold mb-0 text-success">{{ number_format($activeCount) }}</h4>
                        </div>
                        <div class="bg-success-subtle text-success rounded p-2 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-lightning-charge fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">Akan Datang</div>
                            <h4 class="fw-bold mb-0 text-info">{{ number_format($upcomingCount) }}</h4>
                        </div>
                        <div class="bg-info-subtle text-info rounded p-2 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-calendar-event fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">Kedaluwarsa / Off</div>
                            <h4 class="fw-bold mb-0 text-secondary">{{ number_format($expiredOrInactiveCount) }}</h4>
                        </div>
                        <div class="bg-secondary-subtle text-secondary rounded p-2 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-pause-circle fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Filters & Search -->
    <div class="card mb-3 mb-md-4 border-0 shadow-sm">
        <div class="card-body p-3">
            <div class="row g-2 g-md-3">
                <div class="col-12 col-md-4 col-lg-{{ $showTrashed ? '4' : '3' }}">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            class="form-control"
                            placeholder="Cari nama promo / aturan..."
                        >
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-{{ $showTrashed ? '4' : '3' }}">
                    <select wire:model.live="filterTargetPelanggan" class="form-select">
                        <option value="">Semua Target Pelanggan</option>
                        <option value="semua">Semua Tipe Pelanggan</option>
                        <option value="umum">Khusus Umum</option>
                        <option value="pemborong">Khusus Aplikator</option>
                        <option value="langganan">Khusus Toko</option>
                        <option value="spesifik">Pelanggan Spesifik</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-{{ $showTrashed ? '4' : '3' }}">
                    <select wire:model.live="filterTargetProduk" class="form-select">
                        <option value="">Semua Target Produk</option>
                        <option value="semua">Semua Produk Katalog</option>
                        <option value="kategori">Berdasarkan Kategori</option>
                        <option value="merek">Berdasarkan Merek</option>
                        <option value="spesifik">Produk Spesifik</option>
                    </select>
                </div>
                @if (! $showTrashed)
                    <div class="col-12 col-md-12 col-lg-3">
                        <select wire:model.live="filterStatus" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="active">Sedang Aktif Berjalan</option>
                            <option value="inactive">Nonaktif</option>
                            <option value="expired">Sudah Berakhir</option>
                        </select>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Data Table (Desktop & Tablet) & Card List (Mobile) -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                <div class="list-group list-group-flush">
                    @forelse ($aturans as $index => $aturan)
                        @php
                            $today = \Carbon\Carbon::today();
                            $isExpired = $aturan->tanggal_selesai && $today->gt($aturan->tanggal_selesai);
                            $isNotStarted = $aturan->tanggal_mulai && $today->lt($aturan->tanggal_mulai);
                        @endphp
                        <div class="list-group-item p-3">
                            <!-- Top Row: Number, Status/Priority & Discount Value -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <span class="text-muted small">#{{ $aturans->firstItem() + $index }}</span>
                                    @if (! $showTrashed)
                                        @if (! $aturan->is_active)
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                <i class="bi bi-pause-circle me-1"></i>Nonaktif
                                            </span>
                                        @elseif ($isExpired)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                <i class="bi bi-x-circle me-1"></i>Kedaluwarsa
                                            </span>
                                        @elseif ($isNotStarted)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                <i class="bi bi-clock me-1"></i>Akan Datang
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-check-circle-fill me-1"></i>Aktif Berjalan
                                            </span>
                                        @endif
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            <i class="bi bi-trash3 me-1"></i>{{ $aturan->deleted_at->format('d/m/Y H:i') }}
                                        </span>
                                    @endif

                                    @if ($aturan->priority > 0)
                                        <span class="badge bg-light text-primary border">
                                            <i class="bi bi-arrow-up-circle me-1"></i>Prioritas: {{ $aturan->priority }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-end flex-shrink-0">
                                    @if ($aturan->jenis_diskon === 'persentase')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace fs-6">
                                            -{{ rtrim(rtrim(number_format($aturan->nilai_diskon, 2), '0'), '.') }}%
                                        </span>
                                    @elseif ($aturan->jenis_diskon === 'harga_khusus')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">
                                            Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}/unit
                                        </span>
                                    @elseif ($aturan->jenis_diskon === 'harga_kemasan')
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">
                                            Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}/dus
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace fs-6">
                                            -Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Rule Name & Notes -->
                            <div class="mb-2">
                                <div class="fw-bold text-dark">{{ $aturan->nama }}</div>
                                @if ($aturan->keterangan)
                                    <small class="text-muted d-block">{{ $aturan->keterangan }}</small>
                                @endif
                            </div>

                            <!-- Targets & Conditions Box -->
                            <div class="bg-light rounded-2 p-2 mb-2 border small">
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <!-- Target Pelanggan Badge -->
                                    @if ($aturan->target_pelanggan === 'umum')
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <i class="bi bi-person me-1"></i>Umum
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'pemborong')
                                        <span class="badge bg-info-subtle text-info border">
                                            <i class="bi bi-tools me-1"></i>Aplikator
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'langganan')
                                        <span class="badge bg-primary-subtle text-primary border">
                                            <i class="bi bi-shop me-1"></i>Toko
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'spesifik')
                                        <span class="badge bg-white text-dark border">
                                            <i class="bi bi-person-check me-1"></i>{{ $aturan->pelanggan?->nama ?? 'Pelanggan Terpilih' }}
                                        </span>
                                    @else
                                        <span class="badge bg-white text-muted border">
                                            Semua Tipe Pelanggan
                                        </span>
                                    @endif

                                    <!-- Target Produk Badge -->
                                    @if ($aturan->target_produk === 'kategori')
                                        @php
                                            $katCount = $aturan->kategoris->count();
                                            $katList = $katCount > 0 ? $aturan->kategoris->pluck('nama_kategori')->join(', ') : ($aturan->kategori?->nama_kategori ?? '-');
                                        @endphp
                                        <span class="badge bg-info-subtle text-info border border-info-subtle" title="{{ $katList }}">
                                            <i class="bi bi-folder2-open me-1"></i>{{ $katCount > 1 ? $katCount . ' Kategori' : $katList }}
                                        </span>
                                    @elseif ($aturan->target_produk === 'merek')
                                        @php
                                            $mrkCount = $aturan->mereks->count();
                                            $mrkList = $mrkCount > 0 ? $aturan->mereks->pluck('nama_merek')->join(', ') : ($aturan->merek?->nama_merek ?? '-');
                                        @endphp
                                        <span class="badge bg-secondary-subtle text-dark border" title="{{ $mrkList }}">
                                            <i class="bi bi-tag me-1"></i>{{ $mrkCount > 1 ? $mrkCount . ' Merek' : $mrkList }}
                                        </span>
                                    @elseif ($aturan->target_produk === 'spesifik')
                                        @php
                                            $prodCount = $aturan->produks->count();
                                            $prodList = $prodCount > 0 ? $aturan->produks->pluck('nama')->join(', ') : ($aturan->produk?->nama ?? '-');
                                        @endphp
                                        <span class="badge bg-white text-dark border" title="{{ $prodList }}">
                                            <i class="bi bi-box me-1"></i>
                                            @if ($prodCount > 1)
                                                {{ $prodCount }} Produk Spesifik
                                            @else
                                                SKU: {{ $aturan->produk?->kode_katalog ?? ($aturan->produks->first()?->kode_katalog ?? '-') }}
                                            @endif
                                        </span>
                                    @else
                                        <span class="badge bg-white text-secondary border">Semua Produk</span>
                                    @endif
                                </div>

                                @if (! $showTrashed)
                                    <div class="d-flex justify-content-between align-items-center text-muted pt-1 border-top mt-1" style="font-size: 0.75rem;">
                                        <span>
                                            <strong>Min. Beli:</strong>
                                            @if (($aturan->satuan_min_qty ?? 'satuan_dasar') === 'kemasan')
                                                &ge; {{ rtrim(rtrim(number_format(max(1, (float) $aturan->min_kuantiti), 2), '0'), '.') }} Dus/Kemasan
                                                @if ($aturan->hanya_kelipatan_kemasan)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size: 0.65rem;">Kelipatan Utuh</span>
                                                @endif
                                            @elseif ($aturan->min_kuantiti > 0)
                                                &ge; {{ rtrim(rtrim(number_format($aturan->min_kuantiti, 2), '0'), '.') }}
                                            @else
                                                Tanpa Min
                                            @endif
                                        </span>
                                        <span>
                                            <i class="bi bi-calendar3 me-1"></i>
                                            @if ($isExpired)
                                                Selesai {{ $aturan->tanggal_selesai->format('d M Y') }}
                                            @elseif ($isNotStarted)
                                                Mulai {{ $aturan->tanggal_mulai->format('d M Y') }}
                                            @elseif ($aturan->tanggal_selesai)
                                                Sampai {{ $aturan->tanggal_selesai->format('d M Y') }}
                                            @else
                                                Permanen
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <!-- Bottom Action Row -->
                            @if (! $showTrashed)
                                <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
                                    <div class="form-check form-switch mb-0">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            role="switch"
                                            wire:click="confirmToggleActive({{ $aturan->id }})"
                                            {{ $aturan->is_active ? 'checked' : '' }}
                                        >
                                        <label class="form-check-label small {{ $aturan->is_active ? 'text-success fw-semibold' : 'text-muted' }}">
                                            {{ $aturan->is_active ? 'Switch ON' : 'Switch OFF' }}
                                        </label>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button wire:click="openEditModal({{ $aturan->id }})" class="btn btn-sm btn-outline-primary px-3" title="Edit Aturan Diskon">
                                            <i class="bi bi-pencil me-1"></i>Edit
                                        </button>
                                        <button wire:click="confirmDelete({{ $aturan->id }})" class="btn btn-sm btn-outline-danger" title="Hapus ke Tempat Sampah">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div class="d-flex gap-2 pt-1">
                                    <button wire:click="confirmRestore({{ $aturan->id }})" class="btn btn-sm btn-outline-success flex-fill">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
                                    </button>
                                    <button wire:click="confirmForceDelete({{ $aturan->id }})" class="btn btn-sm btn-outline-danger flex-fill">
                                        <i class="bi bi-trash3 me-1"></i>Hapus Permanen
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 px-3">
                            <div class="text-muted">
                                <i class="bi {{ $showTrashed ? 'bi-trash3' : 'bi-tags' }} display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">
                                    {{ $showTrashed ? 'Tempat sampah kosong. Tidak ada aturan diskon yang terhapus.' : 'Belum ada aturan diskon yang sesuai filter.' }}
                                </p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 50px;">No</th>
                            <th>Nama Aturan Diskon</th>
                            <th>Target Pelanggan</th>
                            <th>Target Produk</th>
                            <th>Nilai Diskon</th>
                            @if (! $showTrashed)
                                <th>Min. Beli</th>
                                <th>Masa Berlaku</th>
                                <th>Status Promo</th>
                                <th class="text-end pe-4" style="width: 140px;">Aksi</th>
                            @else
                                <th>Tanggal Dihapus</th>
                                <th class="text-end pe-4" style="width: 170px;">Aksi Pemulihan</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($aturans as $index => $aturan)
                            @php
                                $today = \Carbon\Carbon::today();
                                $isExpired = $aturan->tanggal_selesai && $today->gt($aturan->tanggal_selesai);
                                $isNotStarted = $aturan->tanggal_mulai && $today->lt($aturan->tanggal_mulai);
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted">{{ $aturans->firstItem() + $index }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $aturan->nama }}</div>
                                    @if ($aturan->keterangan)
                                        <small class="text-muted d-block text-truncate" style="max-width: 250px;">{{ $aturan->keterangan }}</small>
                                    @endif
                                    @if ($aturan->priority > 0)
                                        <small class="badge bg-light text-primary border mt-1">
                                            <i class="bi bi-arrow-up-circle me-1"></i>Prioritas: {{ $aturan->priority }}
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    @if ($aturan->target_pelanggan === 'umum')
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <i class="bi bi-person me-1"></i>Umum
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'pemborong')
                                        <span class="badge bg-info-subtle text-info border">
                                            <i class="bi bi-tools me-1"></i>Aplikator
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'langganan')
                                        <span class="badge bg-primary-subtle text-primary border">
                                            <i class="bi bi-shop me-1"></i>Toko
                                        </span>
                                    @elseif ($aturan->target_pelanggan === 'spesifik')
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person-check me-1"></i>{{ $aturan->pelanggan?->nama ?? 'Pelanggan Terpilih' }}
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted border">
                                            Semua Tipe Pelanggan
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($aturan->target_produk === 'kategori')
                                        @php
                                            $katCount = $aturan->kategoris->count();
                                            $katList = $katCount > 0 ? $aturan->kategoris->pluck('nama_kategori')->join(', ') : ($aturan->kategori?->nama_kategori ?? '-');
                                        @endphp
                                        <span class="badge bg-info-subtle text-info border border-info-subtle" title="{{ $katList }}">
                                            <i class="bi bi-folder2-open me-1"></i>
                                            @if ($katCount > 1)
                                                {{ $katCount }} Kategori
                                            @else
                                                {{ $katList }}
                                            @endif
                                        </span>
                                    @elseif ($aturan->target_produk === 'merek')
                                        @php
                                            $mrkCount = $aturan->mereks->count();
                                            $mrkList = $mrkCount > 0 ? $aturan->mereks->pluck('nama_merek')->join(', ') : ($aturan->merek?->nama_merek ?? '-');
                                        @endphp
                                        <span class="badge bg-secondary-subtle text-dark border" title="{{ $mrkList }}">
                                            <i class="bi bi-tag me-1"></i>
                                            @if ($mrkCount > 1)
                                                {{ $mrkCount }} Merek
                                            @else
                                                {{ $mrkList }}
                                            @endif
                                        </span>
                                    @elseif ($aturan->target_produk === 'spesifik')
                                        @php
                                            $prodCount = $aturan->produks->count();
                                            $prodList = $prodCount > 0 ? $aturan->produks->pluck('nama')->join(', ') : ($aturan->produk?->nama ?? '-');
                                        @endphp
                                        <span class="badge bg-light text-dark border" title="{{ $prodList }}">
                                            <i class="bi bi-box me-1"></i>
                                            @if ($prodCount > 1)
                                                {{ $prodCount }} Produk Spesifik
                                            @else
                                                SKU: {{ $aturan->produk?->kode_katalog ?? ($aturan->produks->first()?->kode_katalog ?? '-') }}
                                            @endif
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary border">Semua Produk</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($aturan->jenis_diskon === 'persentase')
                                        <span class="fw-bold text-success font-monospace fs-6">
                                            -{{ rtrim(rtrim(number_format($aturan->nilai_diskon, 2), '0'), '.') }}%
                                        </span>
                                    @elseif ($aturan->jenis_diskon === 'harga_khusus')
                                        <span class="fw-bold text-primary font-monospace">
                                            Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}
                                        </span>
                                        <small class="d-block text-muted" style="font-size: 0.72rem;">Harga Khusus / satuan</small>
                                    @elseif ($aturan->jenis_diskon === 'harga_kemasan')
                                        <span class="fw-bold text-info-emphasis font-monospace">
                                            Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}
                                        </span>
                                        <small class="d-block text-muted" style="font-size: 0.72rem;">Harga Khusus / dus</small>
                                    @else
                                        <span class="fw-bold text-success font-monospace">
                                            -Rp {{ number_format($aturan->nilai_diskon, 0, ',', '.') }}
                                        </span>
                                        <small class="d-block text-muted" style="font-size: 0.72rem;">Potongan / satuan</small>
                                    @endif
                                </td>
                                @if (! $showTrashed)
                                    <td>
                                        @if (($aturan->satuan_min_qty ?? 'satuan_dasar') === 'kemasan')
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-box-seam me-1"></i>&ge; {{ rtrim(rtrim(number_format(max(1, (float) $aturan->min_kuantiti), 2), '0'), '.') }} Dus/Kemasan
                                            </span>
                                            @if ($aturan->hanya_kelipatan_kemasan)
                                                <small class="d-block text-warning-emphasis mt-1" style="font-size: 0.7rem;">
                                                    <i class="bi bi-layers me-1"></i>Kelipatan utuh saja
                                                </small>
                                            @else
                                                <small class="d-block text-muted mt-1" style="font-size: 0.7rem;">
                                                    Berlaku semua qty
                                                </small>
                                            @endif
                                        @elseif ($aturan->min_kuantiti > 0)
                                            <span class="badge bg-light text-dark border">
                                                &ge; {{ rtrim(rtrim(number_format($aturan->min_kuantiti, 2), '0'), '.') }} Satuan
                                            </span>
                                        @else
                                            <span class="text-muted small">Tanpa Min</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($isExpired)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Kadaluarsa</span>
                                            <small class="d-block text-muted" style="font-size: 0.72rem;">Selesai {{ $aturan->tanggal_selesai->format('d M Y') }}</small>
                                        @elseif ($isNotStarted)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Mulai Nanti</span>
                                            <small class="d-block text-muted" style="font-size: 0.72rem;">{{ $aturan->tanggal_mulai->format('d M Y') }}</small>
                                        @elseif ($aturan->tanggal_selesai)
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">Sampai {{ $aturan->tanggal_selesai->format('d M Y') }}</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Permanen</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            @if (! $aturan->is_active)
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle d-inline-flex align-items-center" style="width: fit-content;">
                                                    <i class="bi bi-pause-circle me-1"></i>Nonaktif
                                                </span>
                                            @elseif ($isExpired)
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center" style="width: fit-content;">
                                                    <i class="bi bi-x-circle me-1"></i>Kedaluwarsa
                                                </span>
                                            @elseif ($isNotStarted)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-inline-flex align-items-center" style="width: fit-content;">
                                                    <i class="bi bi-clock me-1"></i>Akan Datang
                                                </span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center" style="width: fit-content;">
                                                    <i class="bi bi-check-circle-fill me-1"></i>Aktif Berjalan
                                                </span>
                                            @endif
                                            <div class="form-check form-switch mb-0">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    role="switch"
                                                    wire:click="confirmToggleActive({{ $aturan->id }})"
                                                    {{ $aturan->is_active ? 'checked' : '' }}
                                                    title="Klik untuk mengubah status aktif / nonaktif aturan diskon ini"
                                                >
                                                <label class="form-check-label small {{ $aturan->is_active ? 'text-success fw-semibold' : 'text-muted' }}" style="font-size: 0.72rem;">
                                                    {{ $aturan->is_active ? 'Switch ON' : 'Switch OFF' }}
                                                </label>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <button wire:click="openEditModal({{ $aturan->id }})" class="btn btn-outline-primary" title="Edit Aturan Diskon">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button wire:click="confirmDelete({{ $aturan->id }})" class="btn btn-outline-danger" title="Hapus ke Tempat Sampah">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                @else
                                    <td>
                                        <div class="text-danger small fw-semibold">
                                            <i class="bi bi-trash3 me-1"></i>{{ $aturan->deleted_at->format('d/m/Y H:i') }}
                                        </div>
                                        <small class="text-muted">{{ $aturan->deleted_at->diffForHumans() }}</small>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <button wire:click="confirmRestore({{ $aturan->id }})" class="btn btn-outline-success" title="Pulihkan Aturan Diskon">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
                                            </button>
                                            <button wire:click="confirmForceDelete({{ $aturan->id }})" class="btn btn-outline-danger" title="Hapus Permanen">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showTrashed ? 7 : 9 }}" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi {{ $showTrashed ? 'bi-trash3' : 'bi-tags' }} display-4 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0">
                                            {{ $showTrashed ? 'Tempat sampah kosong. Tidak ada aturan diskon yang terhapus.' : 'Belum ada aturan diskon yang sesuai filter.' }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($aturans->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $aturans->links() }}
            </div>
        @endif
    </div>

    <!-- Create / Edit Modal -->
    @if ($isFormOpen)
        @php
            $hasAdvancedValues = filled($tanggal_mulai) || filled($tanggal_selesai) || ((int) $priority > 0) || filled($keterangan);
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable my-0 my-sm-3 my-md-4">
                <form wire:submit="save" class="modal-content border-0 shadow-lg rounded-3" x-data="{ showAdvanced: {{ $hasAdvancedValues ? 'true' : 'false' }} }">
                    <div class="modal-header bg-primary text-white border-0 py-2 py-sm-3 px-3 px-sm-4 flex-shrink-0">
                        <div class="d-flex align-items-center gap-2 min-w-0 pe-2">
                            <i class="bi bi-tags-fill fs-5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <h5 class="modal-title fw-bold mb-0 text-truncate">
                                    {{ $aturanId ? 'Edit Aturan Diskon' : 'Tambah Aturan Diskon Baru' }}
                                </h5>
                                <small class="text-white-50 d-none d-sm-inline">Atur potongan harga promo atau harga khusus ecer vs per dus/kemasan.</small>
                            </div>
                        </div>
                        <button type="button" wire:click="closeFormModal" class="btn-close btn-close-white flex-shrink-0" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-3 p-sm-4 bg-light">
                        <div class="d-flex flex-column gap-3">
                            <!-- Preset Cepat 1 Klik (Mode Tambah Baru) -->
                            @if (! $aturanId)
                                <div class="bg-white border rounded-3 p-3 shadow-sm">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="small fw-bold text-dark">
                                            <i class="bi bi-lightning-charge-fill text-warning me-1"></i>Template Cepat (1 Klik)
                                        </span>
                                        <span class="text-muted" style="font-size: 0.72rem;">Pilih untuk isi pengaturan awal otomatis</span>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6 col-sm-3">
                                            <button
                                                type="button"
                                                wire:click="applyPreset('harga_dus')"
                                                class="btn btn-sm w-100 text-start py-2 px-2 {{ $activePreset === 'harga_dus' ? 'btn-primary shadow-sm' : 'btn-outline-secondary bg-light text-dark' }}"
                                            >
                                                <div class="fw-semibold" style="font-size: 0.78rem;"><i class="bi bi-box-seam me-1"></i>Harga Per Dus</div>
                                                <div class="{{ $activePreset === 'harga_dus' ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.68rem;">Min 1 dus, harga/dus</div>
                                            </button>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <button
                                                type="button"
                                                wire:click="applyPreset('harga_satuan_dus')"
                                                class="btn btn-sm w-100 text-start py-2 px-2 {{ $activePreset === 'harga_satuan_dus' ? 'btn-primary shadow-sm' : 'btn-outline-secondary bg-light text-dark' }}"
                                            >
                                                <div class="fw-semibold" style="font-size: 0.78rem;"><i class="bi bi-tag me-1"></i>Grosir Satuan</div>
                                                <div class="{{ $activePreset === 'harga_satuan_dus' ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.68rem;">Min 1 dus, harga/unit</div>
                                            </button>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <button
                                                type="button"
                                                wire:click="applyPreset('diskon_persen')"
                                                class="btn btn-sm w-100 text-start py-2 px-2 {{ $activePreset === 'diskon_persen' ? 'btn-primary shadow-sm' : 'btn-outline-secondary bg-light text-dark' }}"
                                            >
                                                <div class="fw-semibold" style="font-size: 0.78rem;"><i class="bi bi-percent me-1"></i>Diskon Persen</div>
                                                <div class="{{ $activePreset === 'diskon_persen' ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.68rem;">Potongan % otomatis</div>
                                            </button>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <button
                                                type="button"
                                                wire:click="applyPreset('potongan_nominal')"
                                                class="btn btn-sm w-100 text-start py-2 px-2 {{ $activePreset === 'potongan_nominal' ? 'btn-primary shadow-sm' : 'btn-outline-secondary bg-light text-dark' }}"
                                            >
                                                <div class="fw-semibold" style="font-size: 0.78rem;"><i class="bi bi-cash-coin me-1"></i>Potongan Rp</div>
                                                <div class="{{ $activePreset === 'potongan_nominal' ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.68rem;">Potongan rupiah/unit</div>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Bagian 1: Target Pelanggan & Produk -->
                            <div class="bg-white border rounded-3 p-3 shadow-sm">
                                <div class="fw-bold text-dark small mb-3 pb-2 border-bottom">
                                    <span class="badge bg-primary rounded-pill me-1">1</span> Target Pelanggan &amp; Produk
                                </div>

                                <!-- Target Pelanggan Pills -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small mb-1 d-block">
                                        Berlaku untuk Pelanggan <span class="text-danger">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @php
                                            $pelangganOptions = [
                                                'semua' => ['label' => 'Semua Tipe', 'icon' => 'bi-people'],
                                                'umum' => ['label' => 'Umum', 'icon' => 'bi-person'],
                                                'pemborong' => ['label' => 'Aplikator', 'icon' => 'bi-tools'],
                                                'langganan' => ['label' => 'Toko', 'icon' => 'bi-shop'],
                                                'spesifik' => ['label' => '1 Pelanggan Spesifik', 'icon' => 'bi-person-check'],
                                            ];
                                        @endphp
                                        @foreach ($pelangganOptions as $val => $opt)
                                            <button
                                                type="button"
                                                wire:click="$set('target_pelanggan', '{{ $val }}')"
                                                class="btn btn-sm rounded-pill px-3 py-1 {{ $target_pelanggan === $val ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}"
                                                style="font-size: 0.78rem;"
                                            >
                                                <i class="bi {{ $opt['icon'] }} me-1"></i>{{ $opt['label'] }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <!-- Searchable Pelanggan Spesifik -->
                                    @if ($target_pelanggan === 'spesifik')
                                        <div class="mt-2 p-2 bg-light border rounded-2">
                                            @if ($selectedPelangganModel)
                                                <div class="d-flex justify-content-between align-items-center bg-white border border-primary-subtle rounded-2 px-3 py-2">
                                                    <div>
                                                        <div class="fw-bold text-dark small">{{ $selectedPelangganModel->nama }}</div>
                                                        <div class="text-muted" style="font-size: 0.72rem;">
                                                            <span class="badge bg-primary-subtle text-primary me-1">{{ $selectedPelangganModel->tipe->label() }}</span>
                                                            {{ $selectedPelangganModel->no_hp ?: 'Tanpa No. HP' }}
                                                        </div>
                                                    </div>
                                                    <button type="button" wire:click="clearSelectedPelanggan" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.74rem;">
                                                        <i class="bi bi-arrow-repeat me-1"></i>Ganti
                                                    </button>
                                                </div>
                                            @else
                                                <div class="input-group input-group-sm mb-2">
                                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                                    <input
                                                        type="text"
                                                        wire:model.live.debounce.250ms="searchPelangganQuery"
                                                        class="form-control border-start-0"
                                                        placeholder="Cari nama pelanggan atau nomor HP..."
                                                    >
                                                    @if (filled($searchPelangganQuery))
                                                        <button type="button" wire:click="$set('searchPelangganQuery', '')" class="btn btn-outline-secondary">
                                                            <i class="bi bi-x"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                                <div class="list-group list-group-flush border rounded-2 bg-white" style="max-height: 150px; overflow-y: auto;">
                                                    @forelse ($filteredPelanggans as $pel)
                                                        <button
                                                            type="button"
                                                            wire:click="selectPelanggan({{ $pel->id }})"
                                                            class="list-group-item list-group-item-action py-1 px-3 d-flex justify-content-between align-items-center small"
                                                        >
                                                            <div>
                                                                <span class="fw-semibold text-dark">{{ $pel->nama }}</span>
                                                                @if ($pel->no_hp)
                                                                    <span class="text-muted ms-1" style="font-size: 0.72rem;">({{ $pel->no_hp }})</span>
                                                                @endif
                                                            </div>
                                                            <span class="badge bg-light text-secondary border">{{ $pel->tipe->label() }}</span>
                                                        </button>
                                                    @empty
                                                        <div class="list-group-item text-muted small text-center py-2">
                                                            Pelanggan tidak ditemukan.
                                                        </div>
                                                    @endforelse
                                                </div>
                                            @endif
                                            @error('pelanggan_id')
                                                <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @endif
                                </div>

                                <!-- Target Produk Pills -->
                                <div>
                                    <label class="form-label fw-semibold small mb-1 d-block">
                                        Berlaku untuk Produk <span class="text-danger">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @php
                                            $produkOptions = [
                                                'semua' => ['label' => 'Semua Produk', 'icon' => 'bi-grid'],
                                                'kategori' => ['label' => 'Per Kategori', 'icon' => 'bi-folder2-open'],
                                                'merek' => ['label' => 'Per Merek', 'icon' => 'bi-tag'],
                                                'spesifik' => ['label' => 'Produk Spesifik', 'icon' => 'bi-box-seam'],
                                            ];
                                        @endphp
                                        @foreach ($produkOptions as $val => $opt)
                                            <button
                                                type="button"
                                                wire:click="$set('target_produk', '{{ $val }}')"
                                                class="btn btn-sm rounded-pill px-3 py-1 {{ $target_produk === $val ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}"
                                                style="font-size: 0.78rem;"
                                            >
                                                <i class="bi {{ $opt['icon'] }} me-1"></i>{{ $opt['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Picker: Kategori -->
                                @if ($target_produk === 'kategori')
                                    <div class="mt-3 p-3 border border-primary-subtle bg-light rounded-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <label class="form-label fw-bold text-dark small mb-0">
                                                <i class="bi bi-folder2-open text-primary me-1"></i>Pilih Kategori Produk <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" wire:click="selectAllKategoris" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                    <i class="bi bi-check-all me-1"></i>Pilih Semua ({{ count($availableKategoris) }})
                                                </button>
                                                @if (count($selected_kategori_ids) > 0)
                                                    <button type="button" wire:click="clearSelectedKategoris" class="btn btn-sm btn-outline-danger py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                        <i class="bi bi-trash3 me-1"></i>Reset ({{ count($selected_kategori_ids) }})
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="input-group input-group-sm mb-2">
                                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                            <input type="text" wire:model.live.debounce.200ms="searchKategoriQuery" class="form-control border-start-0" placeholder="Saring nama kategori...">
                                            @if (filled($searchKategoriQuery))
                                                <button type="button" wire:click="$set('searchKategoriQuery', '')" class="btn btn-outline-secondary"><i class="bi bi-x"></i></button>
                                            @endif
                                        </div>

                                        <div class="p-2 border rounded bg-white d-flex flex-wrap gap-1 align-items-center" style="max-height: 170px; overflow-y: auto;">
                                            @forelse ($availableKategoris as $kat)
                                                @php $isSelected = in_array($kat->id, $selected_kategori_ids, true); @endphp
                                                <button
                                                    type="button"
                                                    wire:click="toggleSelectedKategori({{ $kat->id }})"
                                                    class="btn btn-sm d-inline-flex align-items-center py-1 px-2 rounded-pill {{ $isSelected ? 'btn-primary fw-semibold' : ($kat->parent_id ? 'btn-outline-secondary bg-white text-dark' : 'btn-outline-dark bg-light fw-semibold') }}"
                                                    style="font-size: 0.78rem;"
                                                >
                                                    <i class="bi {{ $isSelected ? 'bi-check-circle-fill text-white' : 'bi-plus-circle text-muted' }} me-1"></i>
                                                    @if ($kat->parent_id)
                                                        <span class="text-muted me-1">↳</span>{{ $kat->nama_kategori }}
                                                    @else
                                                        {{ $kat->nama_kategori }}
                                                    @endif
                                                    @if (isset($kat->produks_count) && $kat->produks_count > 0)
                                                        <span class="badge {{ $isSelected ? 'bg-white text-primary' : 'bg-light text-secondary border' }} ms-1 rounded-pill" style="font-size: 0.66rem;">{{ $kat->produks_count }}</span>
                                                    @endif
                                                </button>
                                            @empty
                                                <div class="text-muted small py-2 px-1">Tidak ada kategori yang cocok.</div>
                                            @endforelse
                                        </div>

                                        <div class="mt-2 small" style="font-size: 0.74rem;">
                                            @if (count($selected_kategori_ids) > 0)
                                                <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>{{ count($selected_kategori_ids) }} kategori terpilih:</span>
                                                <span class="text-muted">{{ $selectedKategoris->pluck('nama_kategori')->join(', ') }}</span>
                                            @else
                                                <span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>Pilih minimal satu kategori produk.</span>
                                            @endif
                                        </div>
                                        @error('selected_kategori_ids') <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div> @enderror
                                    </div>
                                @elseif ($target_produk === 'merek')
                                    <div class="mt-3 p-3 border border-secondary-subtle bg-light rounded-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <label class="form-label fw-bold text-dark small mb-0">
                                                <i class="bi bi-tag text-secondary me-1"></i>Pilih Merek Produk <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" wire:click="selectAllMereks" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                    <i class="bi bi-check-all me-1"></i>Pilih Semua ({{ count($availableMereks) }})
                                                </button>
                                                @if (count($selected_merek_ids) > 0)
                                                    <button type="button" wire:click="clearSelectedMereks" class="btn btn-sm btn-outline-danger py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                        <i class="bi bi-trash3 me-1"></i>Reset ({{ count($selected_merek_ids) }})
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="input-group input-group-sm mb-2">
                                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                            <input type="text" wire:model.live.debounce.200ms="searchMerekQuery" class="form-control border-start-0" placeholder="Saring nama merek...">
                                            @if (filled($searchMerekQuery))
                                                <button type="button" wire:click="$set('searchMerekQuery', '')" class="btn btn-outline-secondary"><i class="bi bi-x"></i></button>
                                            @endif
                                        </div>

                                        <div class="p-2 border rounded bg-white d-flex flex-wrap gap-1 align-items-center" style="max-height: 170px; overflow-y: auto;">
                                            @forelse ($availableMereks as $mrk)
                                                @php $isSelected = in_array($mrk->id, $selected_merek_ids, true); @endphp
                                                <button
                                                    type="button"
                                                    wire:click="toggleSelectedMerek({{ $mrk->id }})"
                                                    class="btn btn-sm d-inline-flex align-items-center py-1 px-2 rounded-pill {{ $isSelected ? 'btn-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}"
                                                    style="font-size: 0.78rem;"
                                                >
                                                    <i class="bi {{ $isSelected ? 'bi-check-circle-fill text-white' : 'bi-plus-circle text-muted' }} me-1"></i>
                                                    {{ $mrk->nama_merek }}
                                                    @if (isset($mrk->produks_count) && $mrk->produks_count > 0)
                                                        <span class="badge {{ $isSelected ? 'bg-white text-dark' : 'bg-light text-secondary border' }} ms-1 rounded-pill" style="font-size: 0.66rem;">{{ $mrk->produks_count }}</span>
                                                    @endif
                                                </button>
                                            @empty
                                                <div class="text-muted small py-2 px-1">Tidak ada merek yang cocok.</div>
                                            @endforelse
                                        </div>

                                        <div class="mt-2 small" style="font-size: 0.74rem;">
                                            @if (count($selected_merek_ids) > 0)
                                                <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>{{ count($selected_merek_ids) }} merek terpilih:</span>
                                                <span class="text-muted">{{ $selectedMereks->pluck('nama_merek')->join(', ') }}</span>
                                            @else
                                                <span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>Pilih minimal satu merek produk.</span>
                                            @endif
                                        </div>
                                        @error('selected_merek_ids') <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div> @enderror
                                    </div>
                                @elseif ($target_produk === 'spesifik')
                                    <div class="mt-3 p-3 border border-info-subtle bg-light rounded-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <label class="form-label fw-bold text-dark small mb-0">
                                                <i class="bi bi-box-seam text-primary me-1"></i>Pilih Produk Spesifik <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex align-items-center gap-1">
                                                @if (count($searchProdukResults) > 0)
                                                    <button type="button" wire:click="selectAllFoundProduks" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                        <i class="bi bi-check-all me-1"></i>Pilih Semua Hasil ({{ count($searchProdukResults) }})
                                                    </button>
                                                @endif
                                                @if (count($selected_produk_ids) > 0)
                                                    <button type="button" wire:click="clearSelectedProduks" class="btn btn-sm btn-outline-danger py-0 px-2 fw-semibold" style="font-size: 0.73rem;">
                                                        <i class="bi bi-trash3 me-1"></i>Reset ({{ count($selected_produk_ids) }})
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Baris Filter Lengkap: Search + Kategori + Merek -->
                                        <div class="row g-2 mb-2">
                                            <div class="col-12 col-sm-5">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                                    <input
                                                        type="text"
                                                        wire:model.live.debounce.250ms="searchProdukQuery"
                                                        class="form-control border-start-0"
                                                        placeholder="Cari nama atau SKU..."
                                                    >
                                                    @if (filled($searchProdukQuery))
                                                        <button type="button" wire:click="$set('searchProdukQuery', '')" class="btn btn-outline-secondary"><i class="bi bi-x"></i></button>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-6 col-sm-4">
                                                <select wire:model.live="pickerKategoriId" class="form-select form-select-sm">
                                                    <option value="">Semua Kategori</option>
                                                    @foreach ($rootKategoris as $root)
                                                        @if ($root->children->isNotEmpty())
                                                            <optgroup label="{{ $root->nama_kategori }}">
                                                                <option value="{{ $root->id }}">Semua {{ $root->nama_kategori }}</option>
                                                                @foreach ($root->children as $child)
                                                                    <option value="{{ $child->id }}">↳ {{ $child->nama_kategori }}</option>
                                                                @endforeach
                                                            </optgroup>
                                                        @else
                                                            <option value="{{ $root->id }}">{{ $root->nama_kategori }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6 col-sm-3">
                                                <select wire:model.live="pickerMerekId" class="form-select form-select-sm">
                                                    <option value="">Semua Merek</option>
                                                    @foreach ($pickerMereks as $mrk)
                                                        <option value="{{ $mrk->id }}">{{ $mrk->nama_merek }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Hasil Produk dengan Thumbnail Foto + Info Kemasan -->
                                        <div class="border rounded bg-white mb-2" style="max-height: 220px; overflow-y: auto;">
                                            <div class="bg-light py-1 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted" style="font-size: 0.72rem;">
                                                    @if (filled($searchProdukQuery) || filled($pickerKategoriId) || filled($pickerMerekId))
                                                        <i class="bi bi-funnel me-1"></i>Menampilkan {{ count($searchProdukResults) }} produk cocok
                                                    @else
                                                        <i class="bi bi-clock-history me-1"></i>Menampilkan {{ count($searchProdukResults) }} produk terbaru (gunakan filter di atas)
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="list-group list-group-flush">
                                                @forelse ($searchProdukResults as $p)
                                                    @php
                                                        $isSelected = in_array($p->id, $selected_produk_ids, true);
                                                        $kapasitasP = $p->getBaseQtyPerKemasan();
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        wire:click="toggleSelectedProduk({{ $p->id }})"
                                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2 py-2 px-3 small {{ $isSelected ? 'bg-primary-subtle' : '' }}"
                                                    >
                                                        <div class="d-flex align-items-center gap-2 min-w-0 text-start">
                                                            @if ($p->foto_url)
                                                                <img src="{{ $p->foto_url }}" alt="{{ $p->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;" loading="lazy">
                                                            @else
                                                                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                                    <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                                                </div>
                                                            @endif
                                                            <div class="min-w-0">
                                                                <div class="fw-bold text-dark text-truncate">{{ $p->nama }}</div>
                                                                <div class="text-muted text-truncate" style="font-size: 0.71rem;">
                                                                    <span class="font-monospace text-dark">{{ $p->kode_katalog ?? '-' }}</span>
                                                                    &bull; Rp {{ number_format($p->harga_jual, 0, ',', '.') }}/{{ $p->satuan?->label() ?? 'Unit' }}
                                                                    @if ($kapasitasP)
                                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">
                                                                            1 {{ $p->getKemasanLabel() }} = {{ rtrim(rtrim(number_format($kapasitasP, 2, ',', '.'), '0'), ',') }} {{ $p->satuan?->label() ?? 'Unit' }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                        @if ($isSelected)
                                                            <span class="badge bg-success rounded-pill px-2 py-1 flex-shrink-0"><i class="bi bi-check-lg me-1"></i>Terpilih</span>
                                                        @else
                                                            <span class="badge bg-light text-primary border rounded-pill px-2 py-1 flex-shrink-0"><i class="bi bi-plus-lg me-1"></i>Pilih</span>
                                                        @endif
                                                    </button>
                                                @empty
                                                    <div class="list-group-item text-muted small py-3 text-center">
                                                        <i class="bi bi-info-circle me-1"></i>Tidak ada produk yang cocok dengan filter di atas.
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>

                                        <!-- Selected Produk Chips -->
                                        <div class="p-2 border rounded bg-white d-flex flex-wrap gap-1 align-items-center" style="max-height: 110px; overflow-y: auto;">
                                            @forelse ($selectedProduks as $item)
                                                <span class="badge bg-light text-dark border d-inline-flex align-items-center py-1 px-2">
                                                    <span class="text-primary font-monospace me-1">[{{ $item->kode_katalog }}]</span>
                                                    {{ Str::limit($item->nama, 32) }}
                                                    <button type="button" wire:click="removeSelectedProduk({{ $item->id }})" class="btn-close ms-2" style="font-size: 0.55rem;" aria-label="Hapus"></button>
                                                </span>
                                            @empty
                                                <span class="text-muted small ps-1" style="font-size: 0.74rem;">
                                                    <i class="bi bi-info-circle me-1"></i>Belum ada produk dipilih. Klik produk di daftar atas untuk memilih.
                                                </span>
                                            @endforelse
                                        </div>
                                        @error('selected_produk_ids') <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div> @enderror
                                    </div>
                                @endif
                            </div>

                            <!-- Bagian 2: Skema Diskon, Harga Khusus & Syarat Minimal -->
                            <div class="bg-white border border-primary-subtle rounded-3 p-3 shadow-sm">
                                <div class="fw-bold text-dark small mb-3 pb-2 border-bottom">
                                    <span class="badge bg-primary rounded-pill me-1">2</span> Skema Harga &amp; Syarat Minimal
                                </div>

                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label for="jenis_diskon" class="form-label fw-semibold small mb-1">Jenis Skema <span class="text-danger">*</span></label>
                                        <select id="jenis_diskon" wire:model.live="jenis_diskon" class="form-select form-select-sm" required>
                                            <option value="persentase">Persentase (%)</option>
                                            <option value="nominal">Potongan Nominal per Satuan (Rp)</option>
                                            <option value="harga_khusus">Harga Khusus per Satuan (Rp)</option>
                                            <option value="harga_kemasan">Harga Khusus per Dus / Kemasan (Rp)</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6">
                                        <label for="nilai_diskon" class="form-label fw-semibold small mb-1">
                                            @if ($jenis_diskon === 'persentase')
                                                Persentase Diskon <span class="text-danger">*</span>
                                            @elseif ($jenis_diskon === 'harga_khusus')
                                                Harga Jadi per Satuan Dasar <span class="text-danger">*</span>
                                            @elseif ($jenis_diskon === 'harga_kemasan')
                                                Harga Jadi per 1 Dus / Kemasan <span class="text-danger">*</span>
                                            @else
                                                Potongan Nominal per Satuan <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">{{ $jenis_diskon === 'persentase' ? '%' : 'Rp' }}</span>
                                            <input
                                                type="number"
                                                @if ($jenis_diskon === 'persentase')
                                                    step="0.01"
                                                    min="0.01"
                                                    max="100"
                                                    placeholder="Contoh: 5"
                                                @else
                                                    step="1"
                                                    min="1"
                                                    placeholder="{{ $jenis_diskon === 'harga_kemasan' ? 'Contoh: 960000' : 'Contoh: 22000' }}"
                                                @endif
                                                id="nilai_diskon"
                                                wire:model.live.debounce.250ms="nilai_diskon"
                                                class="form-control @error('nilai_diskon') is-invalid @enderror"
                                                required
                                            >
                                        </div>
                                        @error('nilai_diskon')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-6">
                                        <label for="satuan_min_qty" class="form-label fw-semibold small mb-1">
                                            Basis Syarat Minimal <span class="text-danger">*</span>
                                        </label>
                                        <select id="satuan_min_qty" wire:model.live="satuan_min_qty" class="form-select form-select-sm">
                                            <option value="satuan_dasar">Satuan Dasar (Batang / Lembar / Meter / Pcs)</option>
                                            <option value="kemasan">Per Dus / Kemasan / Ikat / Roll</option>
                                        </select>
                                    </div>

                                    <div class="col-6">
                                        <label for="min_kuantiti" class="form-label fw-semibold small mb-1">
                                            {{ $satuan_min_qty === 'kemasan' ? 'Minimal Beli (Dus / Kemasan)' : 'Minimal Pembelian (Qty)' }}
                                            @if ($satuan_min_qty === 'kemasan')
                                                <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input
                                                type="number"
                                                step="1"
                                                min="{{ $satuan_min_qty === 'kemasan' ? '1' : '0' }}"
                                                id="min_kuantiti"
                                                wire:model.live.debounce.250ms="min_kuantiti"
                                                class="form-control @error('min_kuantiti') is-invalid @enderror"
                                                placeholder="{{ $satuan_min_qty === 'kemasan' ? 'Contoh: 1' : '0 = tanpa syarat' }}"
                                            >
                                            <span class="input-group-text bg-light text-muted">
                                                {{ $satuan_min_qty === 'kemasan' ? 'Dus/Kemasan' : 'Satuan' }}
                                            </span>
                                        </div>
                                        @error('min_kuantiti')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @if ($satuan_min_qty === 'kemasan')
                                        <div class="col-12 mt-2">
                                            <div class="p-2 px-3 rounded-2 bg-light border">
                                                <div class="form-check mb-0">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="hanya_kelipatan_kemasan"
                                                        wire:model.live="hanya_kelipatan_kemasan"
                                                    >
                                                    <label class="form-check-label small fw-semibold text-dark" for="hanya_kelipatan_kemasan">
                                                        Hanya berlaku untuk kelipatan dus / kemasan utuh
                                                    </label>
                                                </div>
                                                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                                    @if ($hanya_kelipatan_kemasan)
                                                        <strong>Mode Kelipatan Utuh:</strong> Misal 1 dus isi 10 batang dan pelanggan beli 13 batang &rarr; <strong>10 batang</strong> kena harga dus, sisa <strong>3 batang</strong> tetap harga ecer normal.
                                                    @else
                                                        <strong>Mode Semua Qty:</strong> Misal 1 dus isi 10 batang dan pelanggan beli 13 batang &rarr; <strong>seluruh 13 batang</strong> otomatis kena harga dus.
                                                    @endif
                                                </small>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Live Preview Simulasi Harga Produk Terpilih -->
                                    @if ($target_produk === 'spesifik' && $selectedProduks->isNotEmpty() && (float) $nilai_diskon > 0)
                                        @php
                                            $previewProd = $selectedProduks->first();
                                            $previewKap = $previewProd->getBaseQtyPerKemasan();
                                            $previewBase = match ($target_pelanggan) {
                                                'pemborong' => (float) ($previewProd->harga_aplikator ?? $previewProd->harga_jual),
                                                'langganan' => (float) ($previewProd->harga_grosir ?? $previewProd->harga_jual),
                                                default => (float) $previewProd->harga_jual,
                                            };
                                            $previewUnitLabel = $previewProd->satuan?->label() ?? 'Unit';
                                            $previewKemLabel = $previewProd->getKemasanLabel();
                                            $needsKemasan = $satuan_min_qty === 'kemasan' || $jenis_diskon === 'harga_kemasan';
                                        @endphp
                                        <div class="col-12 mt-2">
                                            @if ($needsKemasan && ! $previewKap)
                                                <div class="alert alert-warning py-2 px-3 mb-0 small">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                    Produk <strong>{{ $previewProd->nama }}</strong> belum memiliki data <em>Isi per Kemasan</em> di Master Produk, sehingga aturan berbasis dus/kemasan belum bisa aktif untuk produk ini.
                                                </div>
                                            @else
                                                @php
                                                    $previewQty = $satuan_min_qty === 'kemasan'
                                                        ? max(1.0, (float) $min_kuantiti) * ($previewKap ?: 1.0)
                                                        : max(1.0, (float) $min_kuantiti);
                                                    $previewNormalTotal = $previewBase * $previewQty;
                                                    $previewDiscountTotal = 0.0;
                                                    if ($jenis_diskon === 'persentase') {
                                                        $previewDiscountTotal = round(($previewBase * (float) $nilai_diskon / 100) * $previewQty, 2);
                                                    } elseif ($jenis_diskon === 'harga_khusus') {
                                                        $previewDiscountTotal = (float) $nilai_diskon < $previewBase ? round(($previewBase - (float) $nilai_diskon) * $previewQty, 2) : 0.0;
                                                    } elseif ($jenis_diskon === 'harga_kemasan' && $previewKap) {
                                                        $hargaKhususTotal = ($previewQty / $previewKap) * (float) $nilai_diskon;
                                                        $previewDiscountTotal = $hargaKhususTotal < $previewNormalTotal ? round($previewNormalTotal - $hargaKhususTotal, 2) : 0.0;
                                                    } else {
                                                        $previewDiscountTotal = round(min((float) $nilai_diskon, $previewBase) * $previewQty, 2);
                                                    }
                                                    $previewFinalTotal = max(0.0, $previewNormalTotal - $previewDiscountTotal);
                                                    $previewFinalUnit = $previewQty > 0 ? round($previewFinalTotal / $previewQty, 0) : $previewBase;
                                                @endphp
                                                <div class="alert alert-info py-2 px-3 mb-0 small">
                                                    <div class="fw-semibold text-dark mb-1">
                                                        <i class="bi bi-eye me-1 text-primary"></i>Simulasi pada "{{ Str::limit($previewProd->nama, 42) }}":
                                                    </div>
                                                    <div>
                                                        Beli
                                                        <strong>
                                                            @if ($satuan_min_qty === 'kemasan' && $previewKap)
                                                                {{ rtrim(rtrim(number_format(max(1, (float) $min_kuantiti), 2, ',', '.'), '0'), ',') }} {{ $previewKemLabel }} ({{ rtrim(rtrim(number_format($previewQty, 2, ',', '.'), '0'), ',') }} {{ $previewUnitLabel }})
                                                            @else
                                                                {{ rtrim(rtrim(number_format($previewQty, 2, ',', '.'), '0'), ',') }} {{ $previewUnitLabel }}
                                                            @endif
                                                        </strong>
                                                        &rarr; Harga Ecer <span class="text-decoration-line-through text-muted">Rp {{ number_format($previewNormalTotal, 0, ',', '.') }}</span>
                                                        menjadi <strong class="text-success">Rp {{ number_format($previewFinalTotal, 0, ',', '.') }}</strong>
                                                        <span class="text-muted">(setara Rp {{ number_format($previewFinalUnit, 0, ',', '.') }}/{{ $previewUnitLabel }}, hemat Rp {{ number_format($previewDiscountTotal, 0, ',', '.') }})</span>.
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Bagian 3: Nama Aturan & Status Aktif -->
                            <div class="bg-white border rounded-3 p-3 shadow-sm">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="nama_aturan" class="form-label fw-semibold small mb-0">
                                        Nama Aturan Diskon / Promo <span class="text-danger">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        wire:click="generateAutoName"
                                        class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                        style="font-size: 0.74rem;"
                                        title="Otomatis buat nama dari produk, harga, dan target yang dipilih"
                                    >
                                        <i class="bi bi-magic me-1"></i>Isi Nama Otomatis
                                    </button>
                                </div>
                                <input
                                    type="text"
                                    id="nama_aturan"
                                    wire:model="nama"
                                    class="form-control form-control-sm @error('nama') is-invalid @enderror"
                                    placeholder="Contoh: Harga Dus Boardpanel Vifon Rp 960.000 (Umum)"
                                    required
                                >
                                @error('nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                                        <label class="form-check-label small fw-semibold text-dark" for="is_active">
                                            Aktifkan aturan diskon ini sekarang
                                        </label>
                                    </div>

                                    <button
                                        type="button"
                                        @click="showAdvanced = !showAdvanced"
                                        class="btn btn-outline-secondary btn-sm py-0 px-2"
                                        style="font-size: 0.75rem;"
                                    >
                                        <i class="bi bi-sliders me-1"></i>
                                        <span x-text="showAdvanced ? 'Sembunyikan Opsi Lanjutan' : 'Jadwal, Prioritas & Catatan (Opsional)'"></span>
                                    </button>
                                </div>

                                <!-- Bagian 4: Pengaturan Lanjutan (Collapsible) -->
                                <div x-show="showAdvanced" x-cloak class="row g-2 mt-2 pt-3 border-top">
                                    <div class="col-6 col-sm-4">
                                        <label for="tanggal_mulai" class="form-label fw-semibold small mb-1">Tanggal Mulai</label>
                                        <input type="date" id="tanggal_mulai" wire:model="tanggal_mulai" class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror">
                                        <small class="text-muted" style="font-size: 0.7rem;">Kosong = langsung aktif</small>
                                    </div>
                                    <div class="col-6 col-sm-4">
                                        <label for="tanggal_selesai" class="form-label fw-semibold small mb-1">Tanggal Berakhir</label>
                                        <input type="date" id="tanggal_selesai" wire:model="tanggal_selesai" class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror">
                                        <small class="text-muted" style="font-size: 0.7rem;">Kosong = aktif permanen</small>
                                        @error('tanggal_selesai') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label for="priority" class="form-label fw-semibold small mb-1">Prioritas <span class="text-danger">*</span></label>
                                        <input type="number" step="1" min="0" max="999" id="priority" wire:model="priority" class="form-control form-control-sm @error('priority') is-invalid @enderror" placeholder="0" required>
                                        <small class="text-muted" style="font-size: 0.7rem;">Angka lebih besar didahulukan</small>
                                        @error('priority') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-12 mt-1">
                                        <label for="keterangan" class="form-label fw-semibold small mb-1">Catatan / Keterangan</label>
                                        <input type="text" id="keterangan" wire:model="keterangan" class="form-control form-control-sm" placeholder="Contoh: Kesepakatan harga proyek atau promo bulanan (opsional)...">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-white border-top py-2 px-3 px-sm-4 flex-shrink-0 d-flex justify-content-between gap-2">
                        <button type="button" wire:click="closeFormModal" class="btn btn-outline-secondary btn-sm px-3">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 fw-semibold shadow-sm" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">
                                <i class="bi bi-check-lg me-1"></i>Simpan Aturan Diskon
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Delete Confirmation Modal -->
    @if ($isDeleteModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>Hapus Aturan Diskon
                        </h5>
                        <button type="button" wire:click="$set('isDeleteModalOpen', false)" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-0">
                            Apakah Anda yakin ingin menghapus aturan diskon <strong>{{ $aturanToDeleteName }}</strong> ke tempat sampah?
                        </p>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="$set('isDeleteModalOpen', false)" class="btn btn-secondary">Batal</button>
                        <button type="button" wire:click="delete" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i>Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Restore Confirmation Modal -->
    @if ($isRestoreModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-success">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Pulihkan Aturan Diskon
                        </h5>
                        <button type="button" wire:click="$set('isRestoreModalOpen', false)" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-0">
                            Apakah Anda yakin ingin memulihkan aturan diskon <strong>{{ $aturanToRestoreName }}</strong> dari tempat sampah?
                        </p>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="$set('isRestoreModalOpen', false)" class="btn btn-secondary">Batal</button>
                        <button type="button" wire:click="restore" class="btn btn-success">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Ya, Pulihkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Force Delete Confirmation Modal -->
    @if ($isForceDeleteModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-danger">
                            <i class="bi bi-exclamation-octagon me-2"></i>Hapus Permanen Aturan Diskon
                        </h5>
                        <button type="button" wire:click="$set('isForceDeleteModalOpen', false)" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-danger py-2 small mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Tindakan ini tidak dapat dibatalkan!</strong> Data akan dihapus selamanya dari database.
                        </div>
                        <p class="mb-0">
                            Apakah Anda yakin ingin menghapus permanen aturan diskon <strong>{{ $aturanToForceDeleteName }}</strong>?
                        </p>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="$set('isForceDeleteModalOpen', false)" class="btn btn-secondary">Batal</button>
                        <button type="button" wire:click="forceDelete" class="btn btn-danger">
                            <i class="bi bi-trash3 me-1"></i>Ya, Hapus Permanen
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Toggle Active Confirmation Modal -->
    @if ($isToggleModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        @if ($aturanToToggleTargetActive)
                            <h5 class="modal-title fw-bold text-success">
                                <i class="bi bi-lightning-charge me-2"></i>Aktifkan Aturan Diskon
                            </h5>
                        @else
                            <h5 class="modal-title fw-bold text-warning-emphasis">
                                <i class="bi bi-pause-circle me-2"></i>Nonaktifkan Aturan Diskon
                            </h5>
                        @endif
                        <button type="button" wire:click="$set('isToggleModalOpen', false)" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        @if ($aturanToToggleTargetActive)
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-success-subtle p-2 rounded-circle me-3">
                                    <i class="bi bi-check-circle fs-3 text-success"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Mengaktifkan Promo</div>
                                    <small class="text-muted">Transaksi penjualan kasir akan mulai mendapatkan potongan otomatis dari aturan ini.</small>
                                </div>
                            </div>
                            <p class="mb-0">
                                Apakah Anda yakin ingin <strong>mengaktifkan</strong> aturan diskon <strong>{{ $aturanToToggleName }}</strong>?
                            </p>
                        @else
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-warning-subtle p-2 rounded-circle me-3">
                                    <i class="bi bi-exclamation-triangle fs-3 text-warning"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Menonaktifkan Promo</div>
                                    <small class="text-muted">Penjualan kasir tidak akan lagi mendapatkan potongan harga otomatis dari aturan ini.</small>
                                </div>
                            </div>
                            <p class="mb-0">
                                Apakah Anda yakin ingin <strong>menonaktifkan</strong> aturan diskon <strong>{{ $aturanToToggleName }}</strong>?
                            </p>
                        @endif
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="$set('isToggleModalOpen', false)" class="btn btn-secondary">Batal</button>
                        @if ($aturanToToggleTargetActive)
                            <button type="button" wire:click="toggleActive" class="btn btn-success">
                                <i class="bi bi-lightning-charge me-1"></i>Ya, Aktifkan
                            </button>
                        @else
                            <button type="button" wire:click="toggleActive" class="btn btn-warning text-dark">
                                <i class="bi bi-pause-circle me-1"></i>Ya, Nonaktifkan
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

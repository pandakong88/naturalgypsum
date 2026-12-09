<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 mb-md-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-clock-history text-primary me-2"></i>Riwayat Perubahan Harga Produk
            </h4>
            <p class="text-muted small mb-0">
                Pantau kenaikan &amp; penurunan harga dari faktur pembelian supplier, edit katalog, serta sesuaikan margin jual dengan cepat.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 w-100 w-sm-auto">
            <button wire:click="exportCsv" class="btn btn-outline-success btn-sm shadow-sm flex-fill flex-sm-grow-0 d-inline-flex align-items-center justify-content-center gap-1" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="exportCsv">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV
                </span>
                <span wire:loading wire:target="exportCsv">
                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Mengekspor...
                </span>
            </button>
            <a href="{{ route('master.produk.index') }}" class="btn btn-outline-secondary btn-sm flex-fill flex-sm-grow-0 d-inline-flex align-items-center justify-content-center gap-1">
                <i class="bi bi-boxes"></i>
                <span>Katalog Produk</span>
            </a>
        </div>
    </div>

    @can('view_purchase_prices')
        @if ($needReviewInfo['product_count'] > 0)
            <div class="alert border-0 shadow-sm mb-3 mb-md-4 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 rounded-3"
                 style="background-color: #fffbeb; border-left: 4px solid #d97706 !important;">
                <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                         style="width: 38px; height: 38px; background-color: #fef3c7; color: #b45309;">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.92rem;">
                            Ada {{ $needReviewInfo['product_count'] }} produk dengan kenaikan Harga Beli (HPP) yang harga jualnya belum disesuaikan
                        </div>
                        <div class="text-muted small mt-1">
                            Periksa produk yang modal belinya naik dalam 60 hari terakhir agar margin penjualan tetap aman.
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 w-100 w-md-auto">
                    <button
                        type="button"
                        wire:click="toggleNeedReviewFilter"
                        class="btn btn-sm fw-semibold flex-fill flex-md-grow-0 d-inline-flex align-items-center justify-content-center gap-2 {{ $onlyNeedReview ? 'btn-dark' : 'btn-warning text-dark' }}"
                    >
                        <i class="bi {{ $onlyNeedReview ? 'bi-x-circle' : 'bi-funnel-fill' }}"></i>
                        <span>{{ $onlyNeedReview ? 'Tampilkan Semua Riwayat' : 'Lihat Produk Perlu Penyesuaian' }}</span>
                    </button>
                </div>
            </div>
        @endif
    @endcan

    <!-- KPI Summary Cards (Klik sebagai Shortcut Filter) -->
    @php
        $isMonthPresetActive = $startDate === now()->startOfMonth()->toDateString() && $endDate === now()->endOfMonth()->toDateString();
    @endphp
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        <div class="col-6 col-xl-3">
            <div
                wire:click="applyKpiFilter('all')"
                role="button"
                class="card border-0 shadow-sm h-100 border-start border-primary border-4 {{ $filterArah === '' && ! $isMonthPresetActive && ! $onlyNeedReview ? 'ring-active-kpi' : '' }}"
                style="cursor: pointer;"
                title="Klik untuk tampilkan seluruh perubahan"
            >
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Total Perubahan</span>
                            <h3 class="fw-bold mb-0 text-primary fs-4 fs-sm-3">{{ number_format($kpis['totalPerubahan'], 0, ',', '.') }}</h3>
                        </div>
                        <div class="rounded-circle bg-primary-subtle text-primary d-none d-sm-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div
                wire:click="applyKpiFilter('naik')"
                role="button"
                class="card border-0 shadow-sm h-100 border-start border-danger border-4 {{ $filterArah === 'naik' ? 'bg-danger-subtle bg-opacity-25' : '' }}"
                style="cursor: pointer;"
                title="Klik untuk filter hanya Harga Naik"
            >
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">
                                Harga Naik
                                @if ($filterArah === 'naik')
                                    <span class="badge bg-danger ms-1" style="font-size: 0.6rem;">Aktif</span>
                                @endif
                            </span>
                            <h3 class="fw-bold mb-0 text-danger fs-4 fs-sm-3">{{ number_format($kpis['totalNaik'], 0, ',', '.') }}</h3>
                        </div>
                        <div class="rounded-circle bg-danger-subtle text-danger d-none d-sm-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-graph-up-arrow fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div
                wire:click="applyKpiFilter('turun')"
                role="button"
                class="card border-0 shadow-sm h-100 border-start border-success border-4 {{ $filterArah === 'turun' ? 'bg-success-subtle bg-opacity-25' : '' }}"
                style="cursor: pointer;"
                title="Klik untuk filter hanya Harga Turun"
            >
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">
                                Harga Turun
                                @if ($filterArah === 'turun')
                                    <span class="badge bg-success ms-1" style="font-size: 0.6rem;">Aktif</span>
                                @endif
                            </span>
                            <h3 class="fw-bold mb-0 text-success fs-4 fs-sm-3">{{ number_format($kpis['totalTurun'], 0, ',', '.') }}</h3>
                        </div>
                        <div class="rounded-circle bg-success-subtle text-success d-none d-sm-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-graph-down-arrow fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div
                wire:click="applyKpiFilter('bulan_ini')"
                role="button"
                class="card border-0 shadow-sm h-100 border-start border-info border-4 {{ $isMonthPresetActive ? 'bg-info-subtle bg-opacity-25' : '' }}"
                style="cursor: pointer;"
                title="Klik untuk filter perubahan Bulan Ini"
            >
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">
                                Bulan Ini
                                @if ($isMonthPresetActive)
                                    <span class="badge bg-info text-dark ms-1" style="font-size: 0.6rem;">Aktif</span>
                                @endif
                            </span>
                            <h3 class="fw-bold mb-0 text-info fs-4 fs-sm-3">{{ number_format($kpis['bulanIni'], 0, ',', '.') }}</h3>
                        </div>
                        <div class="rounded-circle bg-info-subtle text-info d-none d-sm-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-calendar-check fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card border-0 shadow-sm mb-3 mb-md-4 overflow-hidden">
        <!-- Quick Price Type Filter Pills (3 Tab Utama + Aplikator/Grosir otomatis jika ada data) -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable flex-nowrap gap-2 pb-1 pb-md-0" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setJenisHargaFilter('')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenisHarga === '' ? 'active bg-primary text-white fw-bold' : 'text-secondary bg-light border' }}"
                        >
                            Semua Harga
                        </button>
                    </li>
                    @can('view_purchase_prices')
                        <li class="nav-item">
                            <button
                                type="button"
                                wire:click="setJenisHargaFilter('harga_beli')"
                                class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenisHarga === 'harga_beli' ? 'active bg-warning text-dark fw-bold' : 'text-secondary bg-light border' }}"
                            >
                                <i class="bi bi-box-arrow-in-down me-1"></i>Harga Beli (HPP)
                            </button>
                        </li>
                    @endcan
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setJenisHargaFilter('harga_jual')"
                            class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenisHarga === 'harga_jual' ? 'active bg-success text-white fw-bold' : 'text-secondary bg-light border' }}"
                        >
                            <i class="bi bi-tag me-1"></i>Harga Jual Umum
                        </button>
                    </li>
                    @if ($hasAplikatorHistory)
                        <li class="nav-item">
                            <button
                                type="button"
                                wire:click="setJenisHargaFilter('harga_aplikator')"
                                class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenisHarga === 'harga_aplikator' ? 'active bg-info text-white fw-bold' : 'text-secondary bg-light border' }}"
                            >
                                <i class="bi bi-tools me-1"></i>Harga Aplikator
                            </button>
                        </li>
                    @endif
                    @if ($hasGrosirHistory)
                        <li class="nav-item">
                            <button
                                type="button"
                                wire:click="setJenisHargaFilter('harga_grosir')"
                                class="nav-link py-1 px-3 small rounded-pill text-nowrap {{ $filterJenisHarga === 'harga_grosir' ? 'active bg-primary text-white fw-bold' : 'text-secondary bg-light border' }}"
                            >
                                <i class="bi bi-shop me-1"></i>Harga Grosir
                            </button>
                        </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <div wire:loading wire:target="search, filterJenisHarga, filterSumber, filterArah, filterKategori, filterMerek, startDate, endDate, onlyNeedReview, applyKpiFilter, applyDatePreset, setJenisHargaFilter, toggleNeedReviewFilter" class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    @if ($search || $filterJenisHarga || $filterSumber || $filterArah || $filterKategori || $filterMerek || $startDate || $endDate || $onlyNeedReview)
                        <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-0 px-2 small fw-semibold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-body p-3" x-data="{ showFilters: false }">
            <!-- Baris 1: Pencarian + Tombol Periode Cepat + Date Range -->
            <div class="row g-2 align-items-center mb-2">
                <div class="col-12 col-md-5 col-lg-5">
                    <div class="d-flex gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input
                                type="text"
                                wire:model.live.debounce.350ms="search"
                                class="form-control border-start-0"
                                placeholder="Cari nama produk, SKU, no. faktur, supplier..."
                            >
                            @if ($search)
                                <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                        @php
                            $hasActiveSubFilters = filled($filterKategori) || filled($filterMerek) || filled($filterSumber) || filled($filterArah) || filled($startDate) || filled($endDate);
                        @endphp
                        <button
                            type="button"
                            @click="showFilters = !showFilters"
                            class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $hasActiveSubFilters ? 'btn-primary' : 'btn-outline-secondary' }}"
                        >
                            <i class="bi bi-sliders"></i>
                            <span>Filter</span>
                        </button>
                    </div>
                </div>

                <!-- Quick Period Presets + Date Picker (Desktop & Tablet) -->
                <div class="col-12 col-md-7 col-lg-7 d-md-flex align-items-center justify-content-md-end gap-2 flex-wrap" :class="showFilters ? 'd-flex' : 'd-none'">
                    <div class="btn-group btn-group-sm flex-shrink-0" role="group">
                        <button type="button" wire:click="applyDatePreset('hari_ini')" class="btn {{ $startDate === now()->toDateString() && $endDate === now()->toDateString() ? 'btn-dark' : 'btn-outline-secondary' }}">Hari Ini</button>
                        <button type="button" wire:click="applyDatePreset('7_hari')" class="btn {{ $startDate === now()->subDays(6)->toDateString() && $endDate === now()->toDateString() ? 'btn-dark' : 'btn-outline-secondary' }}">7 Hari</button>
                        <button type="button" wire:click="applyDatePreset('bulan_ini')" class="btn {{ $isMonthPresetActive ? 'btn-dark' : 'btn-outline-secondary' }}">Bulan Ini</button>
                    </div>
                    <div style="min-width: 195px;">
                        <x-date-range-picker placeholder="Semua Tanggal" />
                    </div>
                </div>
            </div>

            <!-- Baris 2: Dropdown Filter Lega (Tidak Terpotong) -->
            <div class="row g-2 d-md-flex" :class="showFilters ? 'd-flex' : 'd-none'">
                <div class="col-6 col-md-3">
                    <select wire:model.live="filterKategori" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($rootKategoris as $root)
                            @if ($root->children->isNotEmpty())
                                <optgroup label="{{ $root->nama_kategori }}">
                                    <option value="{{ $root->id }}">Semua {{ $root->nama_kategori }}</option>
                                    @foreach ($root->children as $child)
                                        <option value="{{ $child->id }}">&nbsp;&nbsp;{{ $child->nama_kategori }}</option>
                                    @endforeach
                                </optgroup>
                            @else
                                <option value="{{ $root->id }}">{{ $root->nama_kategori }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <select wire:model.live="filterMerek" class="form-select form-select-sm">
                        <option value="">Semua Merek</option>
                        @foreach ($mereks as $mrk)
                            <option value="{{ $mrk->id }}">{{ $mrk->nama_merek }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <select wire:model.live="filterSumber" class="form-select form-select-sm">
                        <option value="">Semua Sumber Perubahan</option>
                        <option value="pembelian">Faktur Pembelian / PO</option>
                        <option value="master_update">Edit Manual Katalog</option>
                        <option value="import_excel">Import Excel / CSV</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <select wire:model.live="filterArah" class="form-select form-select-sm">
                        <option value="">Semua Arah (Naik &amp; Turun)</option>
                        <option value="naik">Harga Naik</option>
                        <option value="turun">Harga Turun</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Desktop Table) -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                @forelse ($riwayats as $item)
                    @php
                        $diff = (float) $item->selisih_nominal;
                        $isUp = $diff > 0;
                        $pct = $item->selisih_persen !== null ? (float) $item->selisih_persen : null;
                        $needsAdjust = isset($needReviewIdSet[$item->id]);
                        $produk = $item->produk;
                        $hppAktif = (float) ($produk?->harga_beli ?? 0);
                        $jualAktif = (float) ($produk?->harga_jual ?? 0);
                        $marginPct = ($hppAktif > 0) ? round((($jualAktif - $hppAktif) / $hppAktif) * 100, 1) : null;
                    @endphp
                    <div class="p-3 border-bottom {{ $needsAdjust ? 'bg-warning-subtle bg-opacity-10' : '' }}" wire:key="riwayat-harga-mob-{{ $item->id }}">
                        <!-- Top Row: Thumb + Product Name + Type Badge -->
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-start gap-2 min-w-0">
                                @if ($produk?->foto_url)
                                    <img
                                        src="{{ $produk->foto_url }}"
                                        alt="{{ $produk->nama }}"
                                        class="rounded-2 border object-fit-cover flex-shrink-0"
                                        style="width: 38px; height: 38px; cursor: zoom-in;"
                                        loading="lazy"
                                        decoding="async"
                                        @click="$dispatch('open-image-lightbox', { url: @js($produk->foto_url), nama: @js($produk->nama), kode: @js($produk->kode_katalog ?? ''), kategori: @js($produk->kategori?->nama_kategori ?? ''), ukuran: @js($produk->ukuran ?? ''), harga: 'Rp {{ number_format($jualAktif, 0, ',', '.') }}', satuan: @js($produk->satuan?->label() ?? ''), detailUrl: @js(route('master.produk.show', $produk->id)) })"
                                    >
                                @else
                                    <div class="rounded-2 bg-light border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 38px; height: 38px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    @if ($produk)
                                        <a href="{{ route('master.produk.show', $item->produk_id) }}" class="fw-bold text-dark text-decoration-none d-block" style="font-size: 0.9rem; line-height: 1.3;">
                                            {{ $produk->nama }}
                                        </a>
                                    @else
                                        <span class="fw-bold text-muted">Produk Terhapus</span>
                                    @endif
                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                        <span class="badge bg-light text-secondary border font-monospace">{{ $produk?->kode_katalog ?? '-' }}</span>
                                        @if ($produk?->merek)
                                            <span class="badge bg-secondary-subtle text-secondary">{{ $produk->merek->nama_merek }}</span>
                                        @endif
                                        @if ($needsAdjust)
                                            <span class="badge bg-warning text-dark">Belum Disesuaikan</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="badge {{ $item->jenisHargaBadgeClass() }} flex-shrink-0" style="font-size: 0.7rem;">
                                {{ $item->jenisHargaLabel() }}
                            </span>
                        </div>

                        <!-- Price Comparison Box -->
                        <div class="p-2 rounded-3 bg-light border my-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="text-muted" style="font-size: 0.7rem;">Harga Lama &rarr; Harga Baru</div>
                                <div class="d-flex align-items-center gap-2 font-monospace mt-1">
                                    <span class="text-muted text-decoration-line-through small">
                                        Rp {{ number_format((float) ($item->harga_lama ?? 0), 0, ',', '.') }}
                                    </span>
                                    <i class="bi bi-arrow-right text-secondary small"></i>
                                    <span class="fw-bold text-dark fs-6">
                                        Rp {{ number_format((float) ($item->harga_baru ?? 0), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-end ms-auto">
                                <span class="badge {{ $isUp ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace px-2 py-1">
                                    <i class="bi {{ $isUp ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }} me-1"></i>
                                    {{ $isUp ? '+' : '-' }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                                    @if ($pct !== null)
                                        ({{ $isUp ? '+' : '' }}{{ number_format($pct, 1, ',', '.') }}%)
                                    @endif
                                </span>
                            </div>
                        </div>

                        <!-- Footer Metadata + Quick Actions -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 text-muted" style="font-size: 0.73rem;">
                            <div class="d-flex align-items-center flex-wrap gap-1">
                                <span class="badge {{ $item->sumberBadgeClass() }}" style="font-size: 0.68rem;">
                                    {{ $item->sumberLabel() }}
                                </span>
                                @if ($item->referensi_type === 'pembelian' && $item->referensi_id)
                                    <a href="{{ route('pembelian.show', $item->referensi_id) }}" class="badge bg-white text-primary border font-monospace text-decoration-none">
                                        <i class="bi bi-receipt me-1"></i>{{ $item->referensi }}
                                    </a>
                                @elseif ($item->referensi)
                                    <span class="font-monospace">{{ $item->referensi }}</span>
                                @endif
                                @if ($item->supplier)
                                    <span class="text-dark fw-semibold">&bull; {{ $item->supplier->nama_supplier }}</span>
                                @endif
                            </div>
                            <div class="ms-auto">
                                {{ $item->user?->name ?? 'Sistem' }} &bull; {{ $item->created_at?->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        @if ($produk)
                            <div class="d-flex gap-2 mt-2 pt-2 border-top">
                                <button type="button" wire:click="openProductTimeline({{ $produk->id }})" class="btn btn-outline-secondary btn-sm flex-fill">
                                    <i class="bi bi-clock-history me-1"></i>Riwayat Produk
                                </button>
                                @can('update_products')
                                    @if (! $produk->trashed())
                                        <button type="button" wire:click="openAdjustPriceModal({{ $produk->id }}, {{ $item->id }})" class="btn btn-sm flex-fill {{ $needsAdjust ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary' }}">
                                            <i class="bi bi-sliders me-1"></i>Sesuaikan Harga
                                        </button>
                                    @endif
                                @endcan
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="bi bi-clock-history display-6 d-block mb-2 text-secondary opacity-50"></i>
                        <div class="fw-semibold text-dark">Belum ada riwayat perubahan harga</div>
                        <small>Setiap perubahan harga dari Edit Produk, Pembelian/PO Supplier, atau Import Excel akan otomatis tercatat di sini.</small>
                    </div>
                @endforelse
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-3 py-3">Waktu</th>
                            <th class="py-3">Produk &amp; SKU</th>
                            <th class="py-3">Jenis Harga</th>
                            <th class="py-3 text-end">Perubahan Harga</th>
                            <th class="py-3 text-end">Selisih (&Delta;)</th>
                            <th class="py-3">Sumber &amp; Petugas</th>
                            <th class="pe-3 py-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayats as $item)
                            @php
                                $diff = (float) $item->selisih_nominal;
                                $isUp = $diff > 0;
                                $pct = $item->selisih_persen !== null ? (float) $item->selisih_persen : null;
                                $needsAdjust = isset($needReviewIdSet[$item->id]);
                                $produk = $item->produk;
                                $hppAktif = (float) ($produk?->harga_beli ?? 0);
                                $jualAktif = (float) ($produk?->harga_jual ?? 0);
                                $marginPct = ($hppAktif > 0) ? round((($jualAktif - $hppAktif) / $hppAktif) * 100, 1) : null;
                            @endphp
                            <tr wire:key="riwayat-harga-desk-{{ $item->id }}" class="{{ $needsAdjust ? 'table-warning bg-opacity-10' : '' }}">
                                <td class="ps-3 text-nowrap">
                                    <div class="fw-semibold text-dark small">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                                    <small class="text-muted" style="font-size: 0.72rem;">{{ $item->created_at?->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($produk?->foto_url)
                                            <img
                                                src="{{ $produk->foto_url }}"
                                                alt="{{ $produk->nama }}"
                                                class="rounded-2 border object-fit-cover flex-shrink-0"
                                                style="width: 36px; height: 36px; cursor: zoom-in;"
                                                loading="lazy"
                                                decoding="async"
                                                title="Klik untuk perbesar foto"
                                                @click="$dispatch('open-image-lightbox', { url: @js($produk->foto_url), nama: @js($produk->nama), kode: @js($produk->kode_katalog ?? ''), kategori: @js($produk->kategori?->nama_kategori ?? ''), ukuran: @js($produk->ukuran ?? ''), harga: 'Rp {{ number_format($jualAktif, 0, ',', '.') }}', satuan: @js($produk->satuan?->label() ?? ''), detailUrl: @js(route('master.produk.show', $produk->id)) })"
                                            >
                                        @else
                                            <div class="rounded-2 bg-light border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 36px; height: 36px;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            @if ($produk)
                                                <a href="{{ route('master.produk.show', $item->produk_id) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate" style="max-width: 260px;" title="{{ $produk->nama }}">
                                                    {{ $produk->nama }}
                                                </a>
                                            @else
                                                <span class="fw-bold text-muted">Produk Terhapus</span>
                                            @endif
                                            <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                                <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">
                                                    {{ $produk?->kode_katalog ?? '-' }}
                                                </span>
                                                @if ($produk?->kategori)
                                                    <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                                        {{ $produk->kategori->nama_kategori }}
                                                    </span>
                                                @endif
                                                @if ($produk?->merek)
                                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">
                                                        {{ $produk->merek->nama_merek }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge {{ $item->jenisHargaBadgeClass() }} px-2 py-1 d-inline-block">
                                        {{ $item->jenisHargaLabel() }}
                                    </span>
                                    @if ($item->isPurchasePrice() && $produk && ! $produk->trashed())
                                        @can('view_purchase_prices')
                                            <div class="mt-1">
                                                @if ($jualAktif <= $hppAktif && $hppAktif > 0)
                                                    <span class="badge bg-danger text-white" style="font-size: 0.66rem;" title="Harga jual saat ini lebih rendah atau sama dengan HPP">
                                                        <i class="bi bi-exclamation-octagon me-1"></i>Di Bawah HPP
                                                    </span>
                                                @elseif ($needsAdjust)
                                                    <span class="badge bg-warning text-dark" style="font-size: 0.66rem;" title="HPP naik, harga jual belum disesuaikan">
                                                        <i class="bi bi-bell-fill me-1"></i>Perlu Sesuaikan
                                                    </span>
                                                @elseif ($marginPct !== null && $marginPct < 10)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;">
                                                        Margin {{ number_format($marginPct, 1, ',', '.') }}%
                                                    </span>
                                                @endif
                                            </div>
                                        @endcan
                                    @endif
                                </td>
                                <td class="text-end font-monospace text-nowrap">
                                    <div class="small text-muted text-decoration-line-through" style="font-size: 0.76rem;">
                                        Rp {{ number_format((float) ($item->harga_lama ?? 0), 0, ',', '.') }}
                                    </div>
                                    <div class="fw-bold text-dark">
                                        Rp {{ number_format((float) ($item->harga_baru ?? 0), 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <span class="badge {{ $isUp ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace px-2 py-1">
                                        <i class="bi {{ $isUp ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }} me-1"></i>
                                        {{ $isUp ? '+' : '-' }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                                        @if ($pct !== null)
                                            ({{ $isUp ? '+' : '' }}{{ number_format($pct, 1, ',', '.') }}%)
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="badge {{ $item->sumberBadgeClass() }}">
                                            {{ $item->sumberLabel() }}
                                        </span>
                                        @if ($item->referensi_type === 'pembelian' && $item->referensi_id)
                                            <a href="{{ route('pembelian.show', $item->referensi_id) }}" class="badge bg-light text-primary border font-monospace text-decoration-none">
                                                <i class="bi bi-receipt me-1"></i>{{ $item->referensi }}
                                            </a>
                                        @elseif ($item->referensi)
                                            <span class="small text-muted font-monospace">{{ $item->referensi }}</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1" style="font-size: 0.73rem;">
                                        @if ($item->supplier)
                                            <span class="text-dark fw-semibold"><i class="bi bi-truck me-1 text-primary"></i>{{ $item->supplier->nama_supplier }}</span>
                                            &bull;
                                        @endif
                                        <i class="bi bi-person me-1"></i>{{ $item->user?->name ?? 'Sistem' }}
                                    </div>
                                </td>
                                <td class="pe-3 text-end text-nowrap">
                                    @if ($produk)
                                        <div class="btn-group btn-group-sm">
                                            <button
                                                type="button"
                                                wire:click="openProductTimeline({{ $produk->id }})"
                                                class="btn btn-outline-secondary"
                                                title="Lihat seluruh riwayat harga produk ini"
                                            >
                                                <i class="bi bi-clock-history"></i>
                                            </button>
                                            @can('update_products')
                                                @if (! $produk->trashed())
                                                    <button
                                                        type="button"
                                                        wire:click="openAdjustPriceModal({{ $produk->id }}, {{ $item->id }})"
                                                        class="btn {{ $needsAdjust ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary' }}"
                                                        title="Sesuaikan harga jual produk ini"
                                                    >
                                                        <i class="bi bi-sliders me-1"></i>Sesuaikan
                                                    </button>
                                                @endif
                                            @endcan
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history display-6 d-block mb-2 text-secondary opacity-50"></i>
                                    <div class="fw-semibold text-dark">Belum ada riwayat perubahan harga</div>
                                    <small>Setiap perubahan harga dari Edit Produk, Pembelian/PO Supplier, atau Import Excel akan otomatis tercatat di sini.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($riwayats->hasPages())
            <div class="card-footer bg-white border-top py-3">
                {{ $riwayats->links() }}
            </div>
        @endif
    </div>

    <!-- Modal 1: Quick Timeline Riwayat Khusus 1 Produk -->
    @if ($isTimelineModalOpen && $this->timelineProduk)
        @php
            $tp = $this->timelineProduk;
            $tpHpp = (float) $tp->harga_beli;
            $tpJual = (float) $tp->harga_jual;
            $tpMargin = $tpHpp > 0 ? round((($tpJual - $tpHpp) / $tpHpp) * 100, 1) : null;
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-white py-3 px-4 border-bottom">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            @if ($tp->foto_url)
                                <img src="{{ $tp->foto_url }}" alt="{{ $tp->nama }}" class="rounded-3 border object-fit-cover flex-shrink-0" style="width: 44px; height: 44px;">
                            @else
                                <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="bi bi-box-seam fs-5"></i>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h6 class="modal-title fw-bold text-dark mb-0 text-truncate">{{ $tp->nama }}</h6>
                                <div class="small text-muted font-monospace mt-1">
                                    {{ $tp->kode_katalog ?? '-' }} &bull; {{ $tp->kategori?->nama_kategori ?? '-' }} &bull; {{ $tp->merek?->nama_merek ?? '-' }}
                                </div>
                            </div>
                        </div>
                        <button type="button" wire:click="closeProductTimeline" class="btn-close"></button>
                    </div>

                    <div class="modal-body p-4 bg-white">
                        <!-- Snapshot Harga Aktif Sekarang -->
                        <div class="row g-2 mb-3">
                            @can('view_purchase_prices')
                                <div class="col-6 col-md-4">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <span class="text-muted small d-block">Harga Beli (HPP) Aktif</span>
                                        <span class="fw-bold font-monospace fs-6 text-dark">Rp {{ number_format($tpHpp, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endcan
                            <div class="col-6 col-md-4">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <span class="text-muted small d-block">Harga Jual Umum Aktif</span>
                                    <span class="fw-bold font-monospace fs-6 text-primary">Rp {{ number_format($tpJual, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            @can('view_purchase_prices')
                                <div class="col-12 col-md-4">
                                    <div class="p-3 rounded-3 border h-100 {{ $tpMargin !== null && $tpMargin <= 0 ? 'bg-danger-subtle border-danger' : 'bg-light' }}">
                                        <span class="text-muted small d-block">Estimasi Margin Saat Ini</span>
                                        <span class="fw-bold font-monospace fs-6 {{ $tpMargin !== null && $tpMargin <= 0 ? 'text-danger' : 'text-success' }}">
                                            @if ($tpMargin !== null)
                                                Rp {{ number_format($tpJual - $tpHpp, 0, ',', '.') }} ({{ number_format($tpMargin, 1, ',', '.') }}%)
                                            @else
                                                -
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            @endcan
                        </div>

                        <!-- Chronological Table -->
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light small text-muted text-uppercase">
                                    <tr>
                                        <th class="ps-3 py-2">Waktu</th>
                                        <th class="py-2">Jenis</th>
                                        <th class="py-2 text-end">Lama &rarr; Baru</th>
                                        <th class="py-2 text-end">Selisih</th>
                                        <th class="pe-3 py-2">Sumber</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($this->timelineRecords as $rec)
                                        @php
                                            $rDiff = (float) $rec->selisih_nominal;
                                            $rUp = $rDiff > 0;
                                        @endphp
                                        <tr>
                                            <td class="ps-3 small text-nowrap">{{ $rec->created_at?->format('d/m/Y H:i') }}</td>
                                            <td class="text-nowrap">
                                                <span class="badge {{ $rec->jenisHargaBadgeClass() }}">{{ $rec->jenisHargaLabel() }}</span>
                                            </td>
                                            <td class="text-end font-monospace small text-nowrap">
                                                <span class="text-muted text-decoration-line-through">Rp {{ number_format((float) ($rec->harga_lama ?? 0), 0, ',', '.') }}</span>
                                                &rarr;
                                                <strong class="text-dark">Rp {{ number_format((float) ($rec->harga_baru ?? 0), 0, ',', '.') }}</strong>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <span class="badge {{ $rUp ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace">
                                                    {{ $rUp ? '+' : '-' }}Rp {{ number_format(abs($rDiff), 0, ',', '.') }}
                                                </span>
                                            </td>
                                            <td class="pe-3 small text-muted">
                                                {{ $rec->sumberLabel() }}
                                                @if ($rec->referensi)
                                                    <span class="font-monospace text-dark">({{ $rec->referensi }})</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted small">Belum ada catatan perubahan untuk produk ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-3 px-4 border-top d-flex justify-content-between align-items-center gap-2">
                        <a href="{{ route('master.produk.show', $tp->id) }}" class="btn btn-outline-secondary btn-sm px-3">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Buka Detail Produk
                        </a>
                        <div class="d-flex gap-2">
                            @can('update_products')
                                @if (! $tp->trashed())
                                    <button type="button" wire:click="openAdjustPriceModal({{ $tp->id }})" class="btn btn-primary btn-sm px-3 fw-semibold">
                                        <i class="bi bi-sliders me-1"></i>Sesuaikan Harga Jual
                                    </button>
                                @endif
                            @endcan
                            <button type="button" wire:click="closeProductTimeline" class="btn btn-secondary btn-sm px-3">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 2: Sesuaikan Harga Jual Cepat (Landscape 2-Kolom) -->
    @if ($isAdjustModalOpen && $this->adjustProduk)
        @php
            $ap = $this->adjustProduk;
            $previewJual = is_numeric($adjustHargaJual) ? (float) $adjustHargaJual : 0.0;
            $previewMarginRp = $previewJual - $adjustHppBaru;
            $previewMarginPct = $adjustHppBaru > 0 ? round(($previewMarginRp / $adjustHppBaru) * 100, 1) : null;
            $oldMarginPct = ($adjustHppLama > 0 && $adjustCurrentHargaJual > $adjustHppLama)
                ? round((($adjustCurrentHargaJual - $adjustHppLama) / $adjustHppLama) * 100, 1)
                : null;
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.58); z-index: 1065;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 760px;">
                <form wire:submit="saveAdjustedPrice" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-white py-3 px-4 border-bottom">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background-color: #eff6ff; color: #1d4ed8;">
                                <i class="bi bi-sliders fs-5"></i>
                            </div>
                            <div class="min-w-0">
                                <h6 class="modal-title fw-bold text-dark mb-0">Sesuaikan Harga Jual Produk</h6>
                                <div class="small text-muted text-truncate">{{ $ap->nama }} ({{ $ap->kode_katalog ?? '-' }})</div>
                            </div>
                        </div>
                        <button type="button" wire:click="closeAdjustPriceModal" class="btn-close"></button>
                    </div>

                    <div class="modal-body p-0 bg-white">
                        <div class="row g-0">
                            <!-- Kolom Kiri: Info HPP & Estimasi Margin -->
                            <div class="col-md-5 p-4 border-bottom border-md-bottom-0 border-md-end" style="background-color: #f8fafc;">
                                <div class="text-uppercase fw-bold text-muted mb-3" style="font-size: 0.7rem; letter-spacing: 0.06em;">
                                    Referensi Modal &amp; Margin
                                </div>

                                @can('view_purchase_prices')
                                    <div class="bg-white border rounded-3 p-3 mb-3">
                                        <span class="text-muted small d-block">Harga Beli (HPP) Aktif</span>
                                        <div class="fw-bold font-monospace fs-5 text-dark">
                                            Rp {{ number_format($adjustHppBaru, 0, ',', '.') }}
                                        </div>
                                        @if ($adjustHppDiff != 0)
                                            <div class="mt-1">
                                                <span class="badge {{ $adjustHppDiff > 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace" style="font-size: 0.72rem;">
                                                    {{ $adjustHppDiff > 0 ? 'Naik +' : 'Turun -' }}Rp {{ number_format(abs($adjustHppDiff), 0, ',', '.') }}
                                                    (dari Rp {{ number_format($adjustHppLama, 0, ',', '.') }})
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                @endcan

                                <div class="bg-white border rounded-3 p-3 mb-3">
                                    <span class="text-muted small d-block">Harga Jual Saat Ini</span>
                                    <div class="fw-bold font-monospace fs-5 text-secondary">
                                        Rp {{ number_format($adjustCurrentHargaJual, 0, ',', '.') }}
                                    </div>
                                </div>

                                @can('view_purchase_prices')
                                    <div class="rounded-3 p-3 border {{ $previewMarginRp <= 0 ? 'bg-danger-subtle border-danger' : 'bg-success-subtle border-success-subtle' }}">
                                        <span class="small fw-semibold d-block {{ $previewMarginRp <= 0 ? 'text-danger' : 'text-success' }}">
                                            Proyeksi Margin Baru
                                        </span>
                                        <div class="fw-bolder font-monospace fs-5 {{ $previewMarginRp <= 0 ? 'text-danger' : 'text-success' }}">
                                            Rp {{ number_format($previewMarginRp, 0, ',', '.') }}
                                            @if ($previewMarginPct !== null)
                                                <span class="small">({{ number_format($previewMarginPct, 1, ',', '.') }}%)</span>
                                            @endif
                                        </div>
                                    </div>
                                @endcan
                            </div>

                            <!-- Kolom Kanan: Input Harga Baru & Tombol Pintas -->
                            <div class="col-md-7 p-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-dark small mb-1">
                                        Harga Jual Umum Baru <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                                        <input
                                            type="number"
                                            step="1"
                                            min="0"
                                            wire:model.live.debounce.250ms="adjustHargaJual"
                                            class="form-control fw-bold font-monospace text-end @error('adjustHargaJual') is-invalid @enderror"
                                            placeholder="0"
                                        >
                                    </div>
                                    @error('adjustHargaJual')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                @can('view_purchase_prices')
                                    @if ($adjustHppDiff > 0)
                                        <div class="mb-3">
                                            <span class="text-muted small fw-semibold d-block mb-2">Rekomendasi Penyesuaian Cepat:</span>
                                            <div class="d-grid gap-2">
                                                <button type="button" wire:click="applyFollowHppIncrease" class="btn btn-outline-primary btn-sm text-start d-flex justify-content-between align-items-center py-2 px-3">
                                                    <span><i class="bi bi-arrow-up-circle me-2"></i>Ikuti Kenaikan HPP (+Rp {{ number_format($adjustHppDiff, 0, ',', '.') }})</span>
                                                    <strong class="font-monospace">Rp {{ number_format(round($adjustCurrentHargaJual + $adjustHppDiff), 0, ',', '.') }}</strong>
                                                </button>
                                                @if ($oldMarginPct !== null)
                                                    @php
                                                        $suggestedKeep = ceil(($adjustHppBaru * (1 + (($adjustCurrentHargaJual - $adjustHppLama) / $adjustHppLama))) / 500) * 500;
                                                    @endphp
                                                    <button type="button" wire:click="applyKeepOldMargin" class="btn btn-outline-success btn-sm text-start d-flex justify-content-between align-items-center py-2 px-3">
                                                        <span><i class="bi bi-percent me-2"></i>Pertahankan Margin Lama ({{ number_format($oldMarginPct, 1, ',', '.') }}%)</span>
                                                        <strong class="font-monospace">Rp {{ number_format($suggestedKeep, 0, ',', '.') }}</strong>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endcan

                                <!-- Opsional: Harga Aplikator & Grosir (Terlipat agar Ringkas) -->
                                <div class="pt-2 border-top">
                                    <button
                                        type="button"
                                        wire:click="$toggle('adjustShowTierPrices')"
                                        class="btn btn-link btn-sm text-decoration-none px-0 text-secondary fw-semibold"
                                    >
                                        <i class="bi {{ $adjustShowTierPrices ? 'bi-chevron-up' : 'bi-chevron-down' }} me-1"></i>
                                        {{ $adjustShowTierPrices ? 'Sembunyikan Harga Aplikator & Grosir' : 'Ubah Harga Aplikator / Grosir (Opsional)' }}
                                    </button>

                                    @if ($adjustShowTierPrices)
                                        <div class="row g-2 mt-1">
                                            <div class="col-6">
                                                <label class="form-label small text-muted mb-1">Harga Aplikator</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" min="0" wire:model="adjustHargaAplikator" class="form-control font-monospace text-end" placeholder="Opsional">
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small text-muted mb-1">Harga Grosir</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" min="0" wire:model="adjustHargaGrosir" class="form-control font-monospace text-end" placeholder="Opsional">
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-3 px-4 border-top d-flex justify-content-between align-items-center">
                        <button type="button" wire:click="closeAdjustPriceModal" class="btn btn-outline-secondary btn-sm px-3">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 fw-bold d-inline-flex align-items-center gap-2" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveAdjustedPrice">
                                <i class="bi bi-check-lg me-1"></i>Simpan Harga Baru
                            </span>
                            <span wire:loading wire:target="saveAdjustedPrice">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

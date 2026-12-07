<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div class="min-w-0">
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h4 class="fw-bold mb-0 text-dark">Daftar Piutang Pelanggan</h4>
                <span class="badge bg-dark-subtle text-dark border text-nowrap" style="font-size: 0.72rem;">
                    <i class="bi bi-calendar-check me-1 text-warning"></i>Standar Tempo: {{ $tempoStandarHari }} Hari
                </span>
            </div>
            <p class="text-muted small mb-0">Pantau piutang aktif, umur jatuh tempo, histori cicilan, dan cetak surat tagihan.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap w-100 w-md-auto flex-shrink-0">
            @can('view_receivable_reports')
                <a href="{{ route('laporan.piutang') }}" class="btn btn-outline-secondary px-2 px-sm-3 d-inline-flex align-items-center justify-content-center gap-1 flex-fill flex-md-grow-0 text-nowrap">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span class="d-none d-sm-inline">Laporan Piutang</span>
                    <span class="d-sm-none">Laporan</span>
                </a>
            @endcan
            @can('record_payments')
                <a href="{{ route('pembayaran.create') }}" class="btn btn-primary px-2 px-sm-3 shadow-sm d-inline-flex align-items-center justify-content-center gap-1 flex-fill flex-md-grow-0 text-nowrap">
                    <i class="bi bi-cash-stack"></i>
                    <span class="fw-semibold">Catat Pembayaran</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Compact Uniform KPI Summary Cards -->
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-danger border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Total Piutang Aktif</span>
                        <h5 class="fw-bold mb-0 text-danger font-monospace text-truncate">Rp {{ number_format($totalPiutangAktif, 0, ',', '.') }}</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">{{ number_format($totalFakturBelumLunas) }} faktur belum lunas</small>
                    </div>
                    <div class="p-2 bg-danger-subtle text-danger rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div
                role="button"
                wire:click="setAgingBucket('lewat_tempo')"
                class="card shadow-sm h-100 border-start border-warning border-4 {{ $agingFilter === 'lewat_tempo' ? 'border border-warning bg-warning-subtle bg-opacity-25' : 'border-0' }}"
                style="cursor: pointer;"
                title="Klik untuk menyaring piutang yang sudah melewati tempo {{ $tempoStandarHari }} hari"
            >
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Lewat Tempo (&gt;{{ $tempoStandarHari }} Hr)</span>
                        <h5 class="fw-bold mb-0 text-warning-emphasis font-monospace text-truncate">Rp {{ number_format($totalPiutangLewatTempo, 0, ',', '.') }}</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">{{ number_format($totalFakturLewatTempo) }} faktur perlu ditagih</small>
                    </div>
                    <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-exclamation-octagon fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-info border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Pelanggan Berpiutang</span>
                        <h5 class="fw-bold mb-0 text-info text-truncate">{{ number_format($totalPelangganBerpiutang) }} Orang</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Pemborong / Toko / Proyek</small>
                    </div>
                    <div class="p-2 bg-info-subtle text-info rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-success border-4">
                <div class="card-body p-2 p-sm-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="text-muted text-uppercase fw-semibold d-block text-truncate" style="font-size: 0.7rem;">Penerimaan Bulan Ini</span>
                        <h5 class="fw-bold mb-0 text-success font-monospace text-truncate">Rp {{ number_format($totalBayarBulanIni, 0, ',', '.') }}</h5>
                        <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Cicilan &amp; pelunasan masuk</small>
                    </div>
                    <div class="p-2 bg-success-subtle text-success rounded-3 d-none d-sm-flex flex-shrink-0">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Sleek Filter Card (Aging Bucket Strip + Search/Tipe/Status) -->
    <div class="card mb-3 mb-md-4 border-0 shadow-sm overflow-hidden">
        <!-- Top Interactive 14-Day Aging Bucket Pills -->
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <ul class="nav nav-pills nav-pills-scrollable flex-nowrap flex-md-wrap gap-1 pb-1 pb-md-0" role="tablist">
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="$set('agingFilter', '')"
                            class="nav-link py-1 px-2 small rounded-pill text-nowrap {{ $agingFilter === '' ? 'active bg-primary text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                            style="font-size: 0.78rem;"
                        >
                            Semua
                            <span class="badge ms-1 {{ $agingFilter === '' ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $totalFakturBelumLunas }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setAgingBucket('lancar')"
                            class="nav-link py-1 px-2 small rounded-pill text-nowrap {{ $agingFilter === 'lancar' ? 'active bg-success text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                            style="font-size: 0.78rem;"
                            title="Dalam masa tempo standar {{ $tempoStandarHari }} hari"
                        >
                            <i class="bi bi-check-circle me-1"></i>Lancar 0–14
                            <span class="badge ms-1 font-monospace {{ $agingFilter === 'lancar' ? 'bg-white text-success' : 'bg-success-subtle text-success' }}">
                                {{ $agingBuckets['lancar']['count'] }} &bull; Rp {{ number_format($agingBuckets['lancar']['nominal'], 0, ',', '.') }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setAgingBucket('jatuh_tempo')"
                            class="nav-link py-1 px-2 small rounded-pill text-nowrap {{ $agingFilter === 'jatuh_tempo' ? 'active bg-warning text-dark fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                            style="font-size: 0.78rem;"
                            title="Lewat tempo 14 hari (waktunya follow-up)"
                        >
                            <i class="bi bi-clock-history me-1"></i>Tempo 15–30
                            <span class="badge ms-1 font-monospace {{ $agingFilter === 'jatuh_tempo' ? 'bg-dark text-warning' : 'bg-warning-subtle text-warning-emphasis' }}">
                                {{ $agingBuckets['jatuh_tempo']['count'] }} &bull; Rp {{ number_format($agingBuckets['jatuh_tempo']['nominal'], 0, ',', '.') }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setAgingBucket('menunggak')"
                            class="nav-link py-1 px-2 small rounded-pill text-nowrap {{ $agingFilter === 'menunggak' ? 'active bg-danger text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                            style="font-size: 0.78rem;"
                            title="Tunggakan lebih dari 1 bulan"
                        >
                            <i class="bi bi-exclamation-triangle me-1"></i>Tunggak 31–60
                            <span class="badge ms-1 font-monospace {{ $agingFilter === 'menunggak' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }}">
                                {{ $agingBuckets['menunggak']['count'] }} &bull; Rp {{ number_format($agingBuckets['menunggak']['nominal'], 0, ',', '.') }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="setAgingBucket('macet')"
                            class="nav-link py-1 px-2 small rounded-pill text-nowrap {{ $agingFilter === 'macet' ? 'active bg-dark text-white fw-semibold shadow-sm' : 'text-secondary bg-light border' }}"
                            style="font-size: 0.78rem;"
                            title="Prioritas penagihan khusus (> 60 hari)"
                        >
                            <i class="bi bi-fire me-1"></i>Macet &gt;60
                            <span class="badge ms-1 font-monospace {{ $agingFilter === 'macet' ? 'bg-danger text-white' : 'bg-dark-subtle text-dark' }}">
                                {{ $agingBuckets['macet']['count'] }} &bull; Rp {{ number_format($agingBuckets['macet']['nominal'], 0, ',', '.') }}
                            </span>
                        </button>
                    </li>
                </ul>

                @if ($search || $tipeFilter || $piutangFilter !== 'berpiutang' || $agingFilter)
                    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-link text-danger text-decoration-none py-1 px-2 small text-nowrap">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <!-- Clean 3-Control Filter Bar -->
        <div class="card-body p-2 p-md-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5 col-lg-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            class="form-control border-start-0 ps-0"
                            placeholder="Cari nama pelanggan, pemborong, atau nomor WA..."
                        >
                        @if ($search)
                            <button type="button" wire:click="$set('search', '')" class="btn btn-outline-secondary border-start-0 border text-muted" title="Hapus pencarian">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-tag"></i></span>
                        <select wire:model.live="tipeFilter" class="form-select border-start-0 ps-0" aria-label="Filter Tipe Pelanggan">
                            <option value="">Semua Tipe</option>
                            @foreach ($tipeOptions as $tipe)
                                <option value="{{ $tipe->value }}">{{ $tipe->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted px-2"><i class="bi bi-funnel"></i></span>
                        <select wire:model.live="piutangFilter" class="form-select border-start-0 ps-0" aria-label="Filter Status Kredit">
                            <option value="berpiutang">Pelanggan Berpiutang</option>
                            <option value="overlimit">Melebihi Limit</option>
                            <option value="semua">Semua Pelanggan</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Card (Mobile Card List + Desktop Table) -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                @forelse ($pelanggans as $pelanggan)
                    @php
                        $sisaPiutang = (float) ($pelanggan->total_sisa_piutang ?? 0);
                        $limit = (float) ($pelanggan->limit_piutang ?? 0);
                        $isOverLimit = $limit > 0 && $sisaPiutang > $limit;
                        $percentUsed = $limit > 0 ? min(100, round(($sisaPiutang / $limit) * 100)) : 0;
                        $barColor = $isOverLimit ? 'bg-danger' : ($percentUsed >= 80 ? 'bg-warning' : 'bg-success');

                        $unpaidCount = (int) ($pelanggan->unpaid_penjualan_count ?? 0);
                        $unpaidDibayar = (float) ($pelanggan->unpaid_dibayar_nominal ?? 0);

                        $oldestDate = $pelanggan->oldest_unpaid_date ? \Carbon\Carbon::parse($pelanggan->oldest_unpaid_date) : null;
                        $oldestDays = $oldestDate ? (int) $oldestDate->diffInDays(now()) : 0;

                        if (! $oldestDate || $sisaPiutang <= 0) {
                            $ageBadgeClass = 'bg-success-subtle text-success border-success-subtle';
                            $ageStatusText = 'Lunas';
                        } elseif ($oldestDays > 60) {
                            $ageBadgeClass = 'bg-danger text-white';
                            $ageStatusText = $oldestDays . ' Hr • Macet';
                        } elseif ($oldestDays > 30) {
                            $ageBadgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
                            $ageStatusText = $oldestDays . ' Hr • Tunggak';
                        } elseif ($oldestDays > $tempoStandarHari) {
                            $ageBadgeClass = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                            $ageStatusText = $oldestDays . ' Hr • Tempo';
                        } else {
                            $ageBadgeClass = 'bg-success-subtle text-success border-success-subtle';
                            $ageStatusText = $oldestDays . ' Hr • Lancar';
                        }

                        $lastPayDate = $pelanggan->last_payment_date ? \Carbon\Carbon::parse($pelanggan->last_payment_date) : null;
                    @endphp
                    <div class="p-3 border-bottom" wire:key="piutang-mob-{{ $pelanggan->id }}">
                        <!-- Top Row: Customer Name & Aging Status -->
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold text-dark" style="font-size: 0.95rem;">{{ $pelanggan->nama }}</span>
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                        {{ $pelanggan->tipe->label() ?? 'Umum' }}
                                    </span>
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                    <i class="bi bi-telephone me-1"></i>{{ $pelanggan->kontak ?: 'Tanpa kontak' }}
                                    @if ($lastPayDate)
                                        <span class="text-success ms-1">&bull; Bayar: {{ $lastPayDate->format('d/m/y') }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="badge {{ $ageBadgeClass }} border flex-shrink-0 text-nowrap" style="font-size: 0.7rem;">
                                <i class="bi bi-clock me-1"></i>{{ $ageStatusText }}
                            </span>
                        </div>

                        <!-- Debt Summary Box -->
                        <div class="p-2 rounded-3 bg-light border mb-2">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.7rem;">
                                        {{ number_format($unpaidCount) }} Faktur Belum Lunas
                                    </span>
                                    @if ($unpaidDibayar > 0)
                                        <div class="text-success mt-1" style="font-size: 0.72rem;">
                                            Sudah dicicil: Rp {{ number_format($unpaidDibayar, 0, ',', '.') }}
                                        </div>
                                    @elseif ($oldestDate)
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            Nota tertua: {{ $oldestDate->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </div>
                                <div class="text-end ms-auto">
                                    <div class="text-muted" style="font-size: 0.7rem;">Total Sisa Piutang</div>
                                    <div class="fw-bold fs-6 font-monospace {{ $sisaPiutang > 0 ? 'text-danger' : 'text-success' }}">
                                        Rp {{ number_format($sisaPiutang, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            @if ($limit > 0)
                                <div class="mt-2 pt-2 border-top">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.72rem;">
                                        <span class="text-muted">Limit: Rp {{ number_format($limit, 0, ',', '.') }}</span>
                                        <span class="fw-semibold {{ $isOverLimit ? 'text-danger' : 'text-secondary' }}">
                                            {{ $isOverLimit ? 'Over +Rp ' . number_format($sisaPiutang - $limit, 0, ',', '.') : $percentUsed . '% terpakai' }}
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $percentUsed }}%"></div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex align-items-center gap-2 pt-1">
                            <button
                                type="button"
                                wire:click="showCustomerInvoices({{ $pelanggan->id }})"
                                class="btn btn-sm btn-outline-secondary py-2 flex-fill text-nowrap"
                            >
                                <i class="bi bi-receipt me-1"></i>Rincian ({{ $unpaidCount }})
                            </button>
                            @if ($sisaPiutang > 0)
                                <a
                                    href="{{ route('piutang.print.tagihan', $pelanggan->id) }}"
                                    target="_blank"
                                    class="btn btn-sm btn-outline-dark py-2 px-3 flex-shrink-0"
                                    title="Cetak Surat Tagihan Resmi"
                                >
                                    <i class="bi bi-printer"></i>
                                </a>
                                @can('record_payments')
                                    <a
                                        href="{{ route('pembayaran.create', ['pelanggan_id' => $pelanggan->id]) }}"
                                        class="btn btn-sm btn-primary py-2 px-3 fw-semibold flex-shrink-0 text-nowrap"
                                    >
                                        <i class="bi bi-cash-coin me-1"></i>Bayar
                                    </a>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <div>Tidak ada data piutang pelanggan yang ditemukan.</div>
                    </div>
                @endforelse
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 6 Balanced Columns (Zero Overflow at 1024px) -->
            <div class="table-responsive-lg d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.3px;">
                            <th class="ps-3 py-3" style="width: 36px;">No</th>
                            <th role="button" wire:click="sortByColumn('nama')" class="py-3 user-select-none text-nowrap">
                                Pelanggan
                                @if ($sortBy === 'nama')
                                    <i class="bi bi-sort-alpha-{{ $sortDirection === 'asc' ? 'down' : 'up-alt' }} text-primary ms-1"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortByColumn('oldest_unpaid_date')" class="text-center py-3 user-select-none text-nowrap">
                                Faktur &amp; Tempo
                                @if ($sortBy === 'oldest_unpaid_date')
                                    <i class="bi bi-sort-numeric-{{ $sortDirection === 'asc' ? 'down' : 'up-alt' }} text-primary ms-1"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortByColumn('total_sisa_piutang')" class="text-end py-3 user-select-none text-nowrap">
                                Sisa Piutang
                                @if ($sortBy === 'total_sisa_piutang')
                                    <i class="bi bi-sort-numeric-{{ $sortDirection === 'asc' ? 'down' : 'up-alt' }} text-primary ms-1"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                                @endif
                            </th>
                            <th role="button" wire:click="sortByColumn('limit_piutang')" class="text-end py-3 user-select-none text-nowrap" style="width: 112px;">
                                Limit Kredit
                                @if ($sortBy === 'limit_piutang')
                                    <i class="bi bi-sort-numeric-{{ $sortDirection === 'asc' ? 'down' : 'up-alt' }} text-primary ms-1"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                                @endif
                            </th>
                            <th class="text-end pe-3 py-3 text-nowrap" style="width: 116px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pelanggans as $index => $pelanggan)
                            @php
                                $sisaPiutang = (float) ($pelanggan->total_sisa_piutang ?? 0);
                                $limit = (float) ($pelanggan->limit_piutang ?? 0);
                                $isOverLimit = $limit > 0 && $sisaPiutang > $limit;
                                $percentUsed = $limit > 0 ? min(100, round(($sisaPiutang / $limit) * 100)) : 0;
                                $barColor = $isOverLimit ? 'bg-danger' : ($percentUsed >= 80 ? 'bg-warning' : 'bg-success');

                                $unpaidCount = (int) ($pelanggan->unpaid_penjualan_count ?? 0);
                                $unpaidNominal = (float) ($pelanggan->unpaid_penjualan_nominal ?? 0);
                                $unpaidDibayar = (float) ($pelanggan->unpaid_dibayar_nominal ?? 0);

                                $oldestDate = $pelanggan->oldest_unpaid_date ? \Carbon\Carbon::parse($pelanggan->oldest_unpaid_date) : null;
                                $oldestDays = $oldestDate ? (int) $oldestDate->diffInDays(now()) : 0;
                                $dueDate = $oldestDate ? $oldestDate->copy()->addDays($tempoStandarHari) : null;

                                if (! $oldestDate || $sisaPiutang <= 0) {
                                    $ageBadgeClass = 'bg-success-subtle text-success border-success-subtle';
                                    $ageStatusText = 'Lunas';
                                } elseif ($oldestDays > 60) {
                                    $ageBadgeClass = 'bg-danger text-white';
                                    $ageStatusText = $oldestDays . ' Hr • Macet';
                                } elseif ($oldestDays > 30) {
                                    $ageBadgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
                                    $ageStatusText = $oldestDays . ' Hr • Tunggak';
                                } elseif ($oldestDays > $tempoStandarHari) {
                                    $ageBadgeClass = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                    $ageStatusText = $oldestDays . ' Hr • Tempo';
                                } else {
                                    $ageBadgeClass = 'bg-success-subtle text-success border-success-subtle';
                                    $ageStatusText = $oldestDays . ' Hr • Lancar';
                                }

                                $lastPayDate = $pelanggan->last_payment_date ? \Carbon\Carbon::parse($pelanggan->last_payment_date) : null;
                            @endphp
                            <tr>
                                <!-- No -->
                                <td class="ps-3 text-muted small">{{ $pelanggans->firstItem() + $index }}</td>

                                <!-- Pelanggan & Kontak -->
                                <td style="min-width: 145px;">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <button
                                            type="button"
                                            wire:click="showCustomerInvoices({{ $pelanggan->id }})"
                                            class="btn btn-link p-0 fw-bold text-dark text-decoration-none text-start"
                                            title="Klik untuk melihat rincian faktur tertunggak"
                                        >
                                            {{ $pelanggan->nama }}
                                        </button>
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.66rem;">
                                            {{ $pelanggan->tipe->label() ?? 'Umum' }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mt-1 d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.73rem;">
                                        <span class="text-nowrap"><i class="bi bi-telephone me-1 text-secondary"></i>{{ $pelanggan->kontak ?: 'Tanpa kontak' }}</span>
                                        @if ($lastPayDate)
                                            <span class="text-success text-nowrap" title="Tanggal pembayaran terakhir">
                                                &bull; Bayar {{ $lastPayDate->format('d/m/y') }}
                                            </span>
                                        @elseif ($sisaPiutang > 0)
                                            <span class="text-secondary text-nowrap">&bull; Belum cicil</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Faktur & Umur Tempo -->
                                <td class="text-center text-nowrap">
                                    @if ($oldestDate && $sisaPiutang > 0)
                                        <div>
                                            <span class="badge {{ $ageBadgeClass }} border px-2 py-1" style="font-size: 0.7rem;">
                                                <i class="bi bi-clock me-1"></i>{{ $ageStatusText }}
                                            </span>
                                        </div>
                                        <div class="small text-muted mt-1" style="font-size: 0.71rem;">
                                            <button
                                                type="button"
                                                wire:click="showCustomerInvoices({{ $pelanggan->id }})"
                                                class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-primary align-baseline"
                                                style="font-size: 0.71rem;"
                                                title="Lihat rincian faktur tertunggak"
                                            >
                                                {{ number_format($unpaidCount) }} Faktur
                                            </button>
                                            @if ($dueDate)
                                                &bull; {{ $dueDate->format('d/m/y') }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.7rem;">Lunas</span>
                                        <div class="small text-muted mt-1" style="font-size: 0.71rem;">0 tertunggak</div>
                                    @endif
                                </td>

                                <!-- Sisa Piutang & Ringkasan Nota/Cicilan -->
                                <td class="text-end text-nowrap" title="Total Nota: Rp {{ number_format($unpaidNominal > 0 ? $unpaidNominal : (float) ($pelanggan->total_penjualan_nominal ?? 0), 0, ',', '.') }} | Dicicil: Rp {{ number_format($unpaidDibayar, 0, ',', '.') }}">
                                    <div class="fw-bold font-monospace {{ $sisaPiutang > 0 ? 'text-danger' : 'text-success' }}">
                                        Rp {{ number_format($sisaPiutang, 0, ',', '.') }}
                                    </div>
                                    @if ($unpaidDibayar > 0)
                                        <div class="small text-success" style="font-size: 0.71rem;">
                                            Cicil Rp {{ number_format($unpaidDibayar, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <div class="small text-muted" style="font-size: 0.71rem;">
                                            Nota Rp {{ number_format($unpaidNominal > 0 ? $unpaidNominal : (float) ($pelanggan->total_penjualan_nominal ?? 0), 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Limit Kredit -->
                                <td class="text-end text-nowrap">
                                    @if ($limit > 0)
                                        <div class="small fw-semibold font-monospace {{ $isOverLimit ? 'text-danger' : 'text-dark' }}" style="font-size: 0.74rem;">
                                            Rp {{ number_format($limit, 0, ',', '.') }}
                                        </div>
                                        <div class="progress my-1" style="height: 4px;" title="Terpakai {{ $percentUsed }}%">
                                            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $percentUsed }}%"></div>
                                        </div>
                                        @if ($isOverLimit)
                                            <span class="badge bg-danger text-white" style="font-size: 0.65rem;">
                                                Over +{{ number_format($sisaPiutang - $limit, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-muted" style="font-size: 0.69rem;">{{ $percentUsed }}% terpakai</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">Tanpa Limit</span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="text-end pe-3 text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if ($sisaPiutang > 0)
                                            @can('record_payments')
                                                <a
                                                    href="{{ route('pembayaran.create', ['pelanggan_id' => $pelanggan->id]) }}"
                                                    class="btn btn-sm btn-primary py-1 px-2 text-nowrap"
                                                    title="Catat Pembayaran Piutang"
                                                >
                                                    <i class="bi bi-cash-coin me-1"></i>Bayar
                                                </a>
                                            @else
                                                <button
                                                    type="button"
                                                    wire:click="showCustomerInvoices({{ $pelanggan->id }})"
                                                    class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap"
                                                >
                                                    <i class="bi bi-receipt me-1"></i>Faktur
                                                </button>
                                            @endcan
                                        @else
                                            <button
                                                type="button"
                                                wire:click="showCustomerInvoices({{ $pelanggan->id }})"
                                                class="btn btn-sm btn-outline-secondary py-1 px-2 text-nowrap"
                                            >
                                                <i class="bi bi-receipt me-1"></i>Faktur
                                            </button>
                                        @endif

                                        <div class="dropdown">
                                            <button
                                                class="btn btn-sm btn-light border py-1 px-2 text-secondary shadow-sm"
                                                type="button"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                title="Menu Penagihan Lainnya"
                                            >
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li>
                                                    <button type="button" wire:click="showCustomerInvoices({{ $pelanggan->id }})" class="dropdown-item">
                                                        <i class="bi bi-receipt text-primary me-2"></i>Rincian Faktur &amp; Barang
                                                    </button>
                                                </li>
                                                @if ($sisaPiutang > 0)
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('piutang.print.tagihan', $pelanggan->id) }}" target="_blank">
                                                            <i class="bi bi-printer text-dark me-2"></i>Cetak Tagihan (A4)
                                                        </a>
                                                    </li>
                                                    @can('record_payments')
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a class="dropdown-item text-primary fw-semibold" href="{{ route('pembayaran.create', ['pelanggan_id' => $pelanggan->id]) }}">
                                                                <i class="bi bi-cash-coin me-2"></i>Catat Pembayaran
                                                            </a>
                                                        </li>
                                                    @endcan
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <div>Tidak ada data piutang pelanggan yang ditemukan.</div>
                                    @if ($search || $tipeFilter || $piutangFilter !== 'berpiutang' || $agingFilter)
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
        @if ($pelanggans->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $pelanggans->links() }}
            </div>
        @endif
    </div>

    <!-- Customer Unpaid Invoices, Project Items & Installment History Modal -->
    @if ($isDetailModalOpen && $selectedCustomer)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.55);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                    <!-- Clean Modal Header (Zero button crowding / zero duplicate print button) -->
                    <div class="modal-header bg-white border-bottom py-3 ps-3 pe-4 px-sm-4 gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <div class="p-2 bg-primary-subtle text-primary rounded-3 d-none d-sm-inline-flex flex-shrink-0">
                                <i class="bi bi-receipt-cutoff fs-5"></i>
                            </div>
                            <div class="min-w-0">
                                <h6 class="modal-title fw-bold text-dark mb-0 text-truncate">Rincian Faktur Tertunggak &amp; Cicilan</h6>
                                <div class="text-muted small d-none d-sm-block text-truncate">
                                    Daftar nota belum lunas, material proyek, dan histori cicilan (Tempo {{ $tempoStandarHari }} Hari).
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                            @if ($whatsAppUrl)
                                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success text-white px-2 px-sm-3 shadow-sm text-nowrap" title="Kirim Pengingat Tagihan + Nomor Rekening via WhatsApp">
                                    <i class="bi bi-whatsapp me-1"></i><span class="d-none d-sm-inline">Kirim WA</span><span class="d-sm-none">WA</span>
                                </a>
                            @endif
                            <button type="button" class="btn-close m-0" wire:click="closeDetailModal" aria-label="Close"></button>
                        </div>
                    </div>

                    <!-- Customer Info Strip + Quick Expand Toggle -->
                    <div class="bg-light px-3 px-sm-4 py-3 border-bottom">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-7">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <h6 class="fw-bold text-dark mb-0">{{ $selectedCustomer->nama }}</h6>
                                    <span class="badge bg-secondary-subtle text-secondary border px-2 py-1" style="font-size: 0.7rem;">
                                        {{ $selectedCustomer->tipe->label() ?? 'Umum' }}
                                    </span>
                                </div>
                                <div class="text-muted small d-flex align-items-center flex-wrap gap-2 gap-sm-3" style="font-size: 0.75rem;">
                                    <span><i class="bi bi-telephone text-secondary me-1"></i>{{ $selectedCustomer->kontak ?? 'Tidak ada kontak' }}</span>
                                    <span><i class="bi bi-wallet text-secondary me-1"></i>Plafon: {{ (float) $selectedCustomer->limit_piutang > 0 ? 'Rp ' . number_format((float) $selectedCustomer->limit_piutang, 0, ',', '.') : 'Tanpa Limit' }}</span>
                                    @if ($selectedCustomer->last_payment_date)
                                        <span class="text-success fw-semibold">
                                            <i class="bi bi-check2-circle me-1"></i>Terakhir Bayar: {{ \Carbon\Carbon::parse($selectedCustomer->last_payment_date)->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-2 flex-wrap">
                                    @if ($selectedInvoices->isNotEmpty())
                                        <button
                                            type="button"
                                            wire:click="toggleAllInvoiceDetails"
                                            class="btn btn-sm btn-outline-primary px-2 text-nowrap"
                                            title="Buka atau tutup seluruh rincian barang dan histori cicilan"
                                        >
                                            <i class="bi bi-layers me-1"></i>{{ count($expandedInvoiceIds) === $selectedInvoices->count() ? 'Tutup Rincian' : 'Lihat Semua Barang' }}
                                        </button>
                                    @endif
                                    <div class="bg-white border border-danger-subtle rounded-3 py-1 px-3 shadow-sm text-end">
                                        <span class="text-muted d-block fw-semibold text-uppercase" style="font-size: 0.66rem;">Sisa Piutang ({{ $selectedInvoices->count() }} Faktur)</span>
                                        <span class="fw-bold text-danger font-monospace">Rp {{ number_format($selectedTotalSisa, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Body / Mobile Cards + Desktop 6-Column Table -->
                    <div class="modal-body p-0">
                        <!-- Mobile Invoice Card List (< 768px) -->
                        <div class="d-md-none">
                            @forelse ($selectedInvoices as $inv)
                                @php
                                    $tglNota = \Carbon\Carbon::parse($inv->tanggal);
                                    $tglJatuhTempo = $tglNota->copy()->addDays($tempoStandarHari);
                                    $daysOverdue = (int) $tglNota->diffInDays(now());
                                    $isExpanded = in_array($inv->id, $expandedInvoiceIds, true);

                                    if ($daysOverdue > 60) {
                                        $agingBadge = 'bg-danger text-white';
                                        $agingLabel = $daysOverdue . ' Hr • Macet';
                                    } elseif ($daysOverdue > 30) {
                                        $agingBadge = 'bg-danger-subtle text-danger border-danger-subtle';
                                        $agingLabel = $daysOverdue . ' Hr • Tunggak';
                                    } elseif ($daysOverdue > $tempoStandarHari) {
                                        $agingBadge = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                        $agingLabel = $daysOverdue . ' Hr • Tempo';
                                    } else {
                                        $agingBadge = 'bg-success-subtle text-success border-success-subtle';
                                        $agingLabel = $daysOverdue . ' Hr • Lancar';
                                    }
                                @endphp
                                <div class="p-3 border-bottom {{ $isExpanded ? 'bg-light' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="min-w-0">
                                            <a href="{{ route('penjualan.show', $inv->id) }}" class="fw-bold text-primary text-decoration-none font-monospace">
                                                {{ $inv->no_penjualan }}
                                            </a>
                                            <div class="text-muted" style="font-size: 0.73rem;">
                                                Nota: {{ $tglNota->format('d/m/Y') }} &bull;
                                                <span class="{{ $daysOverdue > $tempoStandarHari ? 'text-danger fw-semibold' : '' }}">Tempo: {{ $tglJatuhTempo->format('d/m/Y') }}</span>
                                            </div>
                                        </div>
                                        <span class="badge {{ $agingBadge }} border flex-shrink-0 text-nowrap" style="font-size: 0.68rem;">
                                            <i class="bi bi-clock me-1"></i>{{ $agingLabel }}
                                        </span>
                                    </div>

                                    <!-- Financial Box -->
                                    <div class="p-2 rounded-3 bg-white border mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div style="font-size: 0.73rem;">
                                            <div class="text-muted">Total Nota: <span class="text-dark fw-semibold font-monospace">Rp {{ number_format((float) $inv->total_akhir, 0, ',', '.') }}</span></div>
                                            <div class="text-muted">Dicicil: <span class="text-success fw-semibold font-monospace">Rp {{ number_format((float) $inv->total_dibayar, 0, ',', '.') }}</span></div>
                                        </div>
                                        <div class="text-end ms-auto">
                                            <div class="text-muted" style="font-size: 0.68rem;">Sisa Tagihan</div>
                                            <div class="fw-bold text-danger font-monospace fs-6">
                                                Rp {{ number_format((float) $inv->sisa_piutang, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Action Buttons & Expand Drawer Trigger -->
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="toggleInvoiceDetail({{ $inv->id }})"
                                            class="btn btn-sm {{ $isExpanded ? 'btn-secondary' : 'btn-outline-secondary' }} py-1 px-2 text-nowrap"
                                            style="font-size: 0.74rem;"
                                        >
                                            <i class="bi bi-{{ $isExpanded ? 'chevron-up' : 'chevron-down' }} me-1"></i>
                                            {{ $isExpanded ? 'Tutup Rincian' : 'Barang & Cicilan (' . $inv->alokasiPembayarans->count() . 'x)' }}
                                        </button>
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <a href="{{ route('penjualan.show', $inv->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail Nota">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            @can('record_payments')
                                                <a href="{{ route('pembayaran.create', ['penjualan_id' => $inv->id]) }}" class="btn btn-sm btn-primary text-nowrap">
                                                    <i class="bi bi-cash-stack me-1"></i>Bayar
                                                </a>
                                            @endcan
                                        </div>
                                    </div>

                                    @if ($isExpanded)
                                        <div class="mt-3 pt-2 border-top">
                                            <div class="bg-white border rounded-3 p-2 mb-2 overflow-hidden">
                                                <div class="fw-bold small text-primary mb-2" style="font-size: 0.74rem;">
                                                    <i class="bi bi-box-seam me-1"></i>Rincian Barang yang Diambil ({{ $inv->details->count() }} Item)
                                                </div>
                                                @foreach ($inv->details as $det)
                                                    <div class="d-flex justify-content-between align-items-start gap-2 py-1 border-bottom border-light small" style="font-size: 0.74rem;">
                                                        <div class="flex-grow-1 min-w-0">
                                                            <div class="fw-semibold text-dark text-break">{{ $det->produk->nama ?? '-' }}</div>
                                                            <span class="text-muted font-monospace">{{ number_format((float) $det->jumlah, 0, ',', '.') }} &times; Rp {{ number_format((float) $det->harga_satuan, 0, ',', '.') }}</span>
                                                        </div>
                                                        <span class="fw-bold font-monospace text-dark flex-shrink-0 text-nowrap">
                                                            Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>

                                            <div class="bg-white border rounded-3 p-2 overflow-hidden">
                                                <div class="fw-bold small text-success mb-2" style="font-size: 0.74rem;">
                                                    <i class="bi bi-clock-history me-1"></i>Riwayat Cicilan / Pembayaran Masuk ({{ $inv->alokasiPembayarans->count() }}x)
                                                </div>
                                                @forelse ($inv->alokasiPembayarans as $alok)
                                                    <div class="d-flex justify-content-between align-items-center gap-2 py-1 border-bottom border-light small" style="font-size: 0.74rem;">
                                                        <div class="min-w-0 text-truncate">
                                                            @if ($alok->pembayaran)
                                                                <a href="{{ route('pembayaran.show', $alok->pembayaran->id) }}" class="fw-bold font-monospace text-decoration-none">
                                                                    {{ $alok->pembayaran->no_pembayaran }}
                                                                </a>
                                                            @endif
                                                            <span class="text-muted ms-1">({{ $alok->pembayaran?->tanggal?->format('d/m/y') ?? '-' }})</span>
                                                        </div>
                                                        <span class="fw-bold text-success font-monospace flex-shrink-0 text-nowrap">
                                                            Rp {{ number_format((float) $alok->jumlah_dialokasikan, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @empty
                                                    <div class="text-muted small" style="font-size: 0.74rem;">Belum ada pembayaran masuk.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center py-5 px-3 text-muted">
                                    Tidak ada faktur tertunggak untuk pelanggan ini.
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop & Tablet Table View (>= 768px) — Streamlined 6 Balanced Columns (Zero Overflow at 1024px) -->
                        <div class="table-responsive d-none d-md-block">
                            <table class="table align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase fw-semibold border-bottom" style="font-size: 0.72rem;">
                                    <tr>
                                        <th class="ps-3 py-3 text-nowrap">No. Faktur &amp; Proyek</th>
                                        <th class="py-3 text-nowrap">Umur Piutang</th>
                                        <th class="py-3">Ringkasan Material</th>
                                        <th class="text-end py-3 text-nowrap">Tagihan &amp; Cicilan</th>
                                        <th class="text-end py-3 text-nowrap">Sisa &amp; Status</th>
                                        <th class="text-end pe-3 py-3 text-nowrap" style="width: 126px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($selectedInvoices as $inv)
                                        @php
                                            $tglNota = \Carbon\Carbon::parse($inv->tanggal);
                                            $tglJatuhTempo = $tglNota->copy()->addDays($tempoStandarHari);
                                            $daysOverdue = (int) $tglNota->diffInDays(now());
                                            $isExpanded = in_array($inv->id, $expandedInvoiceIds, true);

                                            if ($daysOverdue > 60) {
                                                $agingBadge = 'bg-danger text-white';
                                                $agingLabel = $daysOverdue . ' Hr • Macet';
                                            } elseif ($daysOverdue > 30) {
                                                $agingBadge = 'bg-danger-subtle text-danger border-danger-subtle';
                                                $agingLabel = $daysOverdue . ' Hr • Tunggak';
                                            } elseif ($daysOverdue > $tempoStandarHari) {
                                                $agingBadge = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                                $agingLabel = $daysOverdue . ' Hr • Tempo';
                                            } else {
                                                $agingBadge = 'bg-success-subtle text-success border-success-subtle';
                                                $agingLabel = $daysOverdue . ' Hr • Lancar';
                                            }

                                            $itemPreview = $inv->details->take(2)->map(function ($d) {
                                                $nama = $d->produk->nama ?? 'Item';
                                                $qty = number_format((float) $d->jumlah, 0, ',', '.');
                                                return "{$nama} ({$qty})";
                                            })->implode(', ');
                                            $moreItemsCount = max(0, $inv->details->count() - 2);
                                        @endphp
                                        <tr class="{{ $isExpanded ? 'table-active' : '' }}">
                                            <!-- No. Faktur & Proyek -->
                                            <td class="ps-3">
                                                <a href="{{ route('penjualan.show', $inv->id) }}" class="fw-bold text-primary text-decoration-none font-monospace text-nowrap">
                                                    {{ $inv->no_penjualan }}
                                                </a>
                                                @if ($inv->alamat_pengiriman)
                                                    <div class="small text-muted text-truncate" style="max-width: 145px; font-size: 0.72rem;" title="Lokasi Kirim: {{ $inv->alamat_pengiriman }}">
                                                        <i class="bi bi-geo-alt text-secondary me-1"></i>{{ $inv->alamat_pengiriman }}
                                                    </div>
                                                @else
                                                    <div class="small text-muted text-nowrap" style="font-size: 0.72rem;">
                                                        <i class="bi bi-building text-secondary me-1"></i>{{ $inv->gudang->nama_gudang ?? 'Ambil di Toko' }}
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- Tgl & Umur Piutang -->
                                            <td class="text-nowrap">
                                                <div>
                                                    <span class="badge {{ $agingBadge }} border" style="font-size: 0.68rem;">
                                                        {{ $agingLabel }}
                                                    </span>
                                                </div>
                                                <div class="{{ $daysOverdue > $tempoStandarHari ? 'text-danger fw-semibold' : 'text-muted' }} mt-1" style="font-size: 0.71rem;" title="Tgl Nota: {{ $tglNota->format('d/m/Y') }} | Jatuh Tempo: {{ $tglJatuhTempo->format('d/m/Y') }}">
                                                    {{ $tglNota->format('d/m/y') }} &rarr; {{ $tglJatuhTempo->format('d/m/y') }}
                                                </div>
                                            </td>

                                            <!-- Ringkasan Material -->
                                            <td style="min-width: 125px;">
                                                <div class="small text-dark" style="font-size: 0.76rem; line-height: 1.35;">
                                                    {{ \Illuminate\Support\Str::limit($itemPreview ?: '-', 65) }}
                                                    @if ($moreItemsCount > 0)
                                                        <span class="text-primary fw-semibold">+{{ $moreItemsCount }} item</span>
                                                    @endif
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="toggleInvoiceDetail({{ $inv->id }})"
                                                    class="btn btn-link btn-sm p-0 text-decoration-none small mt-1"
                                                    style="font-size: 0.72rem;"
                                                >
                                                    <i class="bi bi-{{ $isExpanded ? 'chevron-up' : 'chevron-down' }} me-1"></i>
                                                    {{ $isExpanded ? 'Tutup Detail' : 'Barang & Cicilan (' . $inv->alokasiPembayarans->count() . 'x)' }}
                                                </button>
                                            </td>

                                            <!-- Tagihan & Cicilan -->
                                            <td class="text-end text-nowrap">
                                                <div class="fw-semibold font-monospace text-dark small">
                                                    Rp {{ number_format((float) $inv->total_akhir, 0, ',', '.') }}
                                                </div>
                                                <div class="small font-monospace {{ (float) $inv->total_dibayar > 0 ? 'text-success' : 'text-muted' }}" style="font-size: 0.72rem;">
                                                    Cicil: Rp {{ number_format((float) $inv->total_dibayar, 0, ',', '.') }}
                                                </div>
                                            </td>

                                            <!-- Sisa Piutang & Status -->
                                            <td class="text-end text-nowrap">
                                                <div class="fw-bold font-monospace text-danger">
                                                    Rp {{ number_format((float) $inv->sisa_piutang, 0, ',', '.') }}
                                                </div>
                                                <span class="badge {{ $inv->status_pembayaran->badgeClass() }}" style="font-size: 0.66rem;">
                                                    {{ $inv->status_pembayaran->label() }}
                                                </span>
                                            </td>

                                            <!-- Aksi -->
                                            <td class="text-end pe-3 text-nowrap">
                                                <div class="btn-group btn-group-sm">
                                                    <button
                                                        type="button"
                                                        wire:click="toggleInvoiceDetail({{ $inv->id }})"
                                                        class="btn {{ $isExpanded ? 'btn-secondary' : 'btn-outline-secondary' }}"
                                                        title="Buka Rincian Barang &amp; Cicilan"
                                                    >
                                                        <i class="bi bi-list-ul"></i>
                                                    </button>
                                                    <a href="{{ route('penjualan.show', $inv->id) }}" class="btn btn-outline-secondary" title="Lihat Detail Nota">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    @can('record_payments')
                                                        <a href="{{ route('pembayaran.create', ['penjualan_id' => $inv->id]) }}" class="btn btn-primary" title="Bayar Faktur Ini">
                                                            <i class="bi bi-cash-stack me-1"></i>Bayar
                                                        </a>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Expandable Drawer: Project Items & Payment Installments History -->
                                        @if ($isExpanded)
                                            <tr class="bg-light">
                                                <td colspan="6" class="px-3 py-3 border-bottom">
                                                    <div class="row g-3">
                                                        <!-- Left: Material / Items Taken in This Invoice -->
                                                        <div class="col-xl-7">
                                                            <div class="bg-white border rounded-3 p-3 h-100 shadow-sm">
                                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-1 border-bottom">
                                                                    <span class="fw-bold small text-dark text-uppercase">
                                                                        <i class="bi bi-box-seam text-primary me-1"></i>Rincian Barang yang Diambil ({{ $inv->no_penjualan }})
                                                                    </span>
                                                                    @if ($inv->nama_sopir)
                                                                        <span class="small text-muted">
                                                                            Sopir: <strong>{{ $inv->nama_sopir }}</strong> {{ $inv->plat_nomor ? "({$inv->plat_nomor})" : '' }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <div class="table-responsive">
                                                                    <table class="table table-sm table-borderless mb-0 small">
                                                                        <thead class="text-muted border-bottom">
                                                                            <tr>
                                                                                <th>Material / Produk</th>
                                                                                <th class="text-center text-nowrap">Qty</th>
                                                                                <th class="text-end text-nowrap">Harga</th>
                                                                                <th class="text-end text-nowrap">Subtotal</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            @foreach ($inv->details as $det)
                                                                                <tr class="border-bottom border-light">
                                                                                    <td class="fw-semibold text-dark">
                                                                                        {{ $det->produk->nama ?? '-' }}
                                                                                        @if ($det->produk?->merek)
                                                                                            <span class="badge bg-light text-secondary border ms-1">{{ $det->produk->merek->nama_merek }}</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td class="text-center font-monospace text-nowrap">
                                                                                        {{ number_format((float) $det->jumlah, 0, ',', '.') }} {{ $det->produk?->satuan?->label() ?? '' }}
                                                                                    </td>
                                                                                    <td class="text-end font-monospace text-nowrap">
                                                                                        Rp {{ number_format((float) $det->harga_satuan, 0, ',', '.') }}
                                                                                    </td>
                                                                                    <td class="text-end fw-semibold font-monospace text-nowrap">
                                                                                        Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}
                                                                                    </td>
                                                                                </tr>
                                                                            @endforeach
                                                                            @if ((float) $inv->biaya_ongkir > 0)
                                                                                <tr>
                                                                                    <td colspan="3" class="text-end text-muted">Biaya Ongkir / Ekspedisi:</td>
                                                                                    <td class="text-end fw-semibold font-monospace text-nowrap">Rp {{ number_format((float) $inv->biaya_ongkir, 0, ',', '.') }}</td>
                                                                                </tr>
                                                                            @endif
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                                @if ($inv->keterangan || $inv->alamat_pengiriman)
                                                                    <div class="mt-2 pt-2 border-top small text-muted">
                                                                        @if ($inv->alamat_pengiriman)
                                                                            <div><i class="bi bi-geo-alt me-1"></i><strong>Lokasi Kirim / Proyek:</strong> {{ $inv->alamat_pengiriman }}</div>
                                                                        @endif
                                                                        @if ($inv->keterangan)
                                                                            <div><i class="bi bi-chat-left-text me-1"></i><strong>Catatan Nota:</strong> {{ $inv->keterangan }}</div>
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>

                                                        <!-- Right: Installment / Payment History for This Invoice -->
                                                        <div class="col-xl-5">
                                                            <div class="bg-white border rounded-3 p-3 h-100 shadow-sm">
                                                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                                                    <span class="fw-bold small text-success text-uppercase">
                                                                        <i class="bi bi-clock-history me-1"></i>Riwayat Cicilan / Pembayaran Masuk
                                                                    </span>
                                                                    <span class="badge bg-success-subtle text-success border text-nowrap">
                                                                        {{ $inv->alokasiPembayarans->count() }}x Transaksi
                                                                    </span>
                                                                </div>
                                                                @if ($inv->alokasiPembayarans->isNotEmpty())
                                                                    <div class="table-responsive">
                                                                        <table class="table table-sm table-borderless mb-0 small">
                                                                            <thead class="text-muted border-bottom">
                                                                                <tr>
                                                                                    <th class="text-nowrap">No. Bukti</th>
                                                                                    <th class="text-nowrap">Tanggal</th>
                                                                                    <th class="text-nowrap">Metode</th>
                                                                                    <th class="text-end text-nowrap">Nominal</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                @foreach ($inv->alokasiPembayarans as $alok)
                                                                                    <tr class="border-bottom border-light">
                                                                                        <td class="text-nowrap">
                                                                                            @if ($alok->pembayaran)
                                                                                                <a href="{{ route('pembayaran.show', $alok->pembayaran->id) }}" class="fw-bold text-decoration-none font-monospace">
                                                                                                    {{ $alok->pembayaran->no_pembayaran }}
                                                                                                </a>
                                                                                            @else
                                                                                                -
                                                                                            @endif
                                                                                        </td>
                                                                                        <td class="text-nowrap">{{ $alok->pembayaran?->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                                                                        <td class="text-nowrap">
                                                                                            <span class="badge bg-light text-dark border">
                                                                                                {{ $alok->pembayaran?->metode?->label() ?? '-' }}
                                                                                            </span>
                                                                                        </td>
                                                                                        <td class="text-end fw-bold text-success font-monospace text-nowrap">
                                                                                            Rp {{ number_format((float) $alok->jumlah_dialokasikan, 0, ',', '.') }}
                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                @else
                                                                    <div class="text-center py-4 text-muted small">
                                                                        <i class="bi bi-cash d-block fs-4 mb-1 opacity-50"></i>
                                                                        Belum ada pembayaran/cicilan yang masuk untuk faktur ini.
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                <i class="bi bi-check-circle text-success fs-1 d-block mb-2"></i>
                                                Tidak ada faktur tertunggak untuk pelanggan ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($selectedInvoices->isNotEmpty())
                                    <tfoot class="table-light border-top fw-bold text-nowrap">
                                        <tr>
                                            <td colspan="3" class="ps-3 text-end text-muted small text-uppercase">Total Akumulasi Tagihan Aktif:</td>
                                            <td class="text-end font-monospace small">
                                                <div>Rp {{ number_format((float) $selectedInvoices->sum('total_akhir'), 0, ',', '.') }}</div>
                                                <div class="text-success fw-normal" style="font-size: 0.72rem;">Cicil: Rp {{ number_format((float) $selectedInvoices->sum('total_dibayar'), 0, ',', '.') }}</div>
                                            </td>
                                            <td class="text-end text-danger fw-bold font-monospace">Rp {{ number_format($selectedTotalSisa, 0, ',', '.') }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer bg-white border-top d-flex flex-column-reverse flex-sm-row justify-content-between align-items-stretch align-items-sm-center py-3 px-3 px-sm-4 gap-2">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light border flex-fill flex-sm-grow-0" wire:click="closeDetailModal">
                                Tutup
                            </button>
                            @if ($selectedInvoices->isNotEmpty())
                                <a href="{{ route('piutang.print.tagihan', $selectedCustomer->id) }}" target="_blank" class="btn btn-outline-dark flex-fill flex-sm-grow-0 text-nowrap" title="Cetak Surat Tagihan Resmi (A4)">
                                    <i class="bi bi-printer me-1"></i>Cetak Tagihan A4
                                </a>
                            @endif
                        </div>
                        @can('record_payments')
                            <a href="{{ route('pembayaran.create', ['pelanggan_id' => $selectedCustomer->id]) }}" class="btn btn-primary px-3 shadow-sm text-nowrap">
                                <i class="bi bi-cash-coin me-1"></i>Catat Pembayaran Pelanggan Ini
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

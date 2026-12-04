<div>
    <style>
        .min-w-0 {
            min-width: 0 !important;
        }
        .role-sticky-panel {
            position: sticky;
            top: 1.25rem;
        }
        .perm-card {
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }
        .perm-card-clickable:hover {
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            border-color: #94a3b8 !important;
        }
        .perm-card-active {
            background-color: #f0fdf4;
            border-color: #bbf7d0 !important;
        }
        .perm-card-sensitive-active {
            background-color: #fef2f2;
            border-color: #fecaca !important;
        }
        .perm-card-inactive {
            background-color: #f8fafc;
            border-color: #e2e8f0 !important;
        }
        .role-mobile-btn {
            transition: all 0.15s ease;
        }
        .role-guide-summary {
            cursor: pointer;
            list-style: none;
        }
        .role-guide-summary::-webkit-details-marker {
            display: none;
        }
    </style>

    <!-- Page Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-3 mb-md-4 gap-2">
        <div>
            <h4 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2">
                <i class="bi bi-shield-check text-primary"></i>
                <span>Role &amp; Hak Akses Karyawan</span>
            </h4>
            <p class="text-muted mb-0 small">
                Atur menu dan fitur apa saja yang boleh dibuka atau diubah oleh setiap jabatan karyawan di toko.
            </p>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-center py-2 px-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill fs-5 me-2 flex-shrink-0"></i>
            <div class="small fw-medium">{{ session('message') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm d-flex align-items-center py-2 px-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2 flex-shrink-0"></i>
            <div class="small fw-medium">{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3 g-lg-4">
        <!-- Left Column: Role Selector (Responsive Grid on Mobile/Tablet, Sticky List on Desktop) -->
        <div class="col-12 col-lg-4 col-xxl-3">
            <!-- Mobile & Tablet Responsive Role Grid (< 992px) — Zero Horizontal Scrollbar -->
            <div class="d-lg-none card border-0 shadow-sm mb-3">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-dark">
                            <i class="bi bi-people-fill text-primary me-1"></i>Pilih Jabatan (Role)
                        </span>
                        <span class="text-muted" style="font-size: 0.74rem;">{{ $roles->count() }} Jabatan</span>
                    </div>
                    <div class="row g-2">
                        @foreach($roles as $role)
                            @php
                                $isActiveRole = $selectedRole && $selectedRole->id === $role->id;
                                $rMeta = $roleMetaMap[$role->name] ?? ['title' => $role->name, 'icon' => 'bi-person-badge'];
                            @endphp
                            <div class="col-6 col-sm-4">
                                <button
                                    type="button"
                                    wire:click="selectRole({{ $role->id }})"
                                    class="btn w-100 h-100 text-start p-2 rounded-3 border role-mobile-btn {{ $isActiveRole ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-dark border-light-subtle bg-white' }}"
                                >
                                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                        <i class="bi {{ $rMeta['icon'] }} {{ $isActiveRole ? 'text-white' : 'text-primary' }}"></i>
                                        <span class="badge {{ $isActiveRole ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }} rounded-pill" style="font-size: 0.68rem;">
                                            {{ $role->permissions->count() }}/{{ $totalPermissionsCount }}
                                        </span>
                                    </div>
                                    <div class="fw-bold lh-sm text-truncate" style="font-size: 0.82rem;">{{ $role->name }}</div>
                                    <div class="{{ $isActiveRole ? 'text-white-50' : 'text-muted' }} text-truncate" style="font-size: 0.7rem;">
                                        {{ $role->users->count() }} karyawan
                                    </div>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <!-- Collapsible Quick Guide on Mobile/Tablet -->
                    <details class="mt-3 pt-2 border-top">
                        <summary class="role-guide-summary small fw-semibold text-secondary d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-lightbulb-fill text-warning me-1"></i>Panduan Warna &amp; Sakelar</span>
                            <i class="bi bi-chevron-down small"></i>
                        </summary>
                        <ul class="ps-3 mt-2 mb-0 text-muted d-flex flex-column gap-1" style="font-size: 0.76rem;">
                            <li><strong class="text-success">Hijau (Aktif)</strong>: Karyawan boleh memakai fitur ini.</li>
                            <li><strong class="text-secondary">Abu-abu (Nonaktif)</strong>: Menu/tombol diblokir otomatis.</li>
                            <li><strong class="text-danger">Merah (Sensitif)</strong>: Akses penting (Harga Modal, Batal Nota, Ubah Harga).</li>
                        </ul>
                    </details>
                </div>
            </div>

            <!-- Desktop Sticky Role List & Guide (>= 992px) -->
            <div class="d-none d-lg-block role-sticky-panel">
                <div class="card border-0 shadow-sm mb-3 overflow-hidden">
                    <div class="card-header bg-white py-3 px-3 border-bottom">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-people-fill me-1 text-primary"></i> Daftar Jabatan
                        </h6>
                        <small class="text-muted">Pilih jabatan untuk mengatur izinnya.</small>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach($roles as $role)
                            @php
                                $isActiveRole = $selectedRole && $selectedRole->id === $role->id;
                                $rMeta = $roleMetaMap[$role->name] ?? ['title' => $role->name, 'description' => '', 'icon' => 'bi-person-badge'];
                                $pct = $totalPermissionsCount > 0 ? round(($role->permissions->count() / $totalPermissionsCount) * 100) : 0;
                            @endphp
                            <button
                                type="button"
                                wire:click="selectRole({{ $role->id }})"
                                class="list-group-item list-group-item-action py-3 px-3 border-bottom {{ $isActiveRole ? 'active bg-primary text-white border-primary' : '' }}"
                            >
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0 {{ $isActiveRole ? 'bg-white bg-opacity-25 text-white' : 'bg-primary-subtle text-primary' }}" style="width: 32px; height: 32px;">
                                            <i class="bi {{ $rMeta['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold lh-sm text-truncate">{{ $role->name }}</div>
                                            <div class="text-truncate {{ $isActiveRole ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.74rem;">
                                                {{ $rMeta['title'] }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="badge flex-shrink-0 {{ $isActiveRole ? 'bg-white text-primary' : 'bg-primary-subtle text-primary border border-primary-subtle' }} rounded-pill">
                                        {{ $role->permissions->count() }}
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <small class="{{ $isActiveRole ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.72rem;">
                                        <i class="bi bi-person-check me-1"></i>{{ $role->users->count() }} karyawan
                                    </small>
                                    <small class="{{ $isActiveRole ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.72rem;">
                                        {{ $pct }}% fitur
                                    </small>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Legend / Panduan Singkat -->
                <div class="card border-0 shadow-sm bg-white">
                    <div class="card-body p-3">
                        <div class="fw-bold text-dark small mb-2">
                            <i class="bi bi-lightbulb-fill text-warning me-1"></i>Panduan Cepat
                        </div>
                        <ul class="ps-3 mb-0 text-muted d-flex flex-column gap-2" style="font-size: 0.78rem; line-height: 1.45;">
                            <li><strong class="text-success">Hijau (Aktif)</strong>: Karyawan dengan jabatan ini boleh memakai fitur tersebut.</li>
                            <li><strong class="text-secondary">Abu-abu (Nonaktif)</strong>: Menu &amp; tombol otomatis disembunyikan dan diblokir.</li>
                            <li><strong class="text-danger">Merah (Sensitif)</strong>: Akses penting seperti <em>Harga Modal</em>, <em>Batal Nota</em>, dan <em>Ubah Harga</em>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Role Detail & Friendly Permission Matrix -->
        <div class="col-12 col-lg-8 col-xxl-9">
            @if($selectedRole)
                @php
                    $canManage = auth()->user()->can('manage_roles');
                    $activeCount = $selectedRole->permissions->count();
                    $activePercent = $totalPermissionsCount > 0 ? round(($activeCount / $totalPermissionsCount) * 100) : 0;
                @endphp
                <div class="card border-0 shadow-sm overflow-hidden">
                    <!-- Selected Role Header -->
                    <div class="card-header bg-white p-3 p-md-4 border-bottom">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <h5 class="mb-0 fw-bold text-dark">
                                        Hak Akses: <span class="text-primary">{{ $selectedRole->name }}</span>
                                    </h5>
                                    @if($selectedRoleMeta)
                                        <span class="badge bg-light text-secondary border fw-semibold px-2 py-1" style="font-size: 0.74rem;">
                                            {{ $selectedRoleMeta['title'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-muted small mb-0" style="line-height: 1.5;">
                                    {{ $selectedRoleMeta['description'] ?? 'Daftar fitur yang dapat diakses oleh jabatan ini.' }}
                                </p>
                            </div>

                            <!-- Active Counter & Progress -->
                            <div class="w-100 w-md-auto" style="max-width: 280px;">
                                <div class="d-flex align-items-center flex-wrap gap-2 justify-content-md-end mb-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-check-circle-fill me-1"></i>{{ $activeCount }}/{{ $totalPermissionsCount }} Aktif
                                    </span>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-2" style="font-size: 0.75rem;" title="Jumlah izin sensitif yang sedang aktif">
                                        <i class="bi bi-shield-exclamation me-1"></i>{{ $sensitiveActiveCount }} Sensitif
                                    </span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $activePercent }}%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Search & Quick Filter Toolbar (Full-Width Clean Rows) -->
                        <div class="mt-3 pt-3 border-top d-flex flex-column gap-2">
                            <!-- Row 1: Search Input -->
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input
                                    type="text"
                                    wire:model.live.debounce.250ms="searchPermission"
                                    class="form-control border-start-0"
                                    placeholder="Cari hak akses (harga beli, diskon, batal nota...)"
                                >
                                @if(filled($searchPermission))
                                    <button type="button" wire:click="$set('searchPermission', '')" class="btn btn-outline-secondary" title="Hapus pencarian">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>

                            <!-- Row 2: 4 Balanced Filter Buttons (2x2 on Mobile, Single Row on Tablet/PC) -->
                            <div class="row g-2">
                                <div class="col-6 col-sm-auto">
                                    <button
                                        type="button"
                                        wire:click="setStatusFilter('all')"
                                        class="btn btn-sm w-100 {{ $statusFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}"
                                    >
                                        Semua ({{ $totalPermissionsCount }})
                                    </button>
                                </div>
                                <div class="col-6 col-sm-auto">
                                    <button
                                        type="button"
                                        wire:click="setStatusFilter('active')"
                                        class="btn btn-sm w-100 {{ $statusFilter === 'active' ? 'btn-success' : 'btn-outline-success' }}"
                                    >
                                        Aktif ({{ $activeCount }})
                                    </button>
                                </div>
                                <div class="col-6 col-sm-auto">
                                    <button
                                        type="button"
                                        wire:click="setStatusFilter('inactive')"
                                        class="btn btn-sm w-100 {{ $statusFilter === 'inactive' ? 'btn-secondary' : 'btn-outline-secondary' }}"
                                    >
                                        Nonaktif ({{ $totalPermissionsCount - $activeCount }})
                                    </button>
                                </div>
                                <div class="col-6 col-sm-auto">
                                    <button
                                        type="button"
                                        wire:click="setStatusFilter('sensitive')"
                                        class="btn btn-sm w-100 {{ $statusFilter === 'sensitive' ? 'btn-danger' : 'btn-outline-danger' }}"
                                    >
                                        <i class="bi bi-shield-exclamation me-1"></i>Sensitif ({{ $sensitiveTotalCount }})
                                    </button>
                                </div>
                            </div>

                            @if($canManage)
                                <div class="small text-muted mt-1" style="font-size: 0.78rem;">
                                    <i class="bi bi-hand-index-thumb text-primary me-1"></i>
                                    Klik kotak atau sakelar di bawah untuk langsung <strong>mengaktifkan</strong> atau <strong>mematikan</strong> hak akses. Perubahan berlaku seketika.
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Grouped Permissions Matrix -->
                    <div class="card-body p-3 p-md-4 bg-light bg-opacity-50">
                        @forelse($groupedPermissions as $category => $perms)
                            @php
                                $gMeta = $groupMetaMap[$category] ?? ['icon' => 'bi-folder2-open', 'description' => ''];
                                $gTotal = $groupTotals[$category]['total'] ?? count($perms);
                                $gActive = $groupTotals[$category]['active'] ?? 0;
                            @endphp
                            <div class="bg-white border rounded-3 p-3 p-md-4 mb-3 shadow-xs">
                                <!-- Category Header -->
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 pb-3 mb-3 border-bottom">
                                    <div>
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <span class="rounded-2 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px;">
                                                <i class="bi {{ $gMeta['icon'] }}"></i>
                                            </span>
                                            <h6 class="fw-bold text-dark mb-0">{{ $category }}</h6>
                                            <span class="badge {{ $gActive === $gTotal ? 'bg-success-subtle text-success border-success-subtle' : ($gActive > 0 ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-secondary-subtle text-secondary border-secondary-subtle') }} border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                {{ $gActive }} / {{ $gTotal }} aktif
                                            </span>
                                        </div>
                                        @if(!empty($gMeta['description']))
                                            <div class="text-muted mt-1" style="font-size: 0.8rem; line-height: 1.4;">
                                                {{ $gMeta['description'] }}
                                            </div>
                                        @endif
                                    </div>

                                    @if($canManage)
                                        <div class="d-flex gap-2 flex-shrink-0">
                                            @if($gActive < $gTotal)
                                                <button
                                                    type="button"
                                                    wire:click="toggleGroupPermissions({{ $selectedRole->id }}, '{{ $category }}', true)"
                                                    class="btn btn-sm btn-outline-success text-nowrap"
                                                    style="font-size: 0.76rem;"
                                                >
                                                    <i class="bi bi-check2-all me-1"></i>Aktifkan Semua
                                                </button>
                                            @endif
                                            @if($gActive > 0)
                                                <button
                                                    type="button"
                                                    wire:click="toggleGroupPermissions({{ $selectedRole->id }}, '{{ $category }}', false)"
                                                    class="btn btn-sm btn-outline-secondary text-nowrap"
                                                    style="font-size: 0.76rem;"
                                                >
                                                    <i class="bi bi-slash-circle me-1"></i>Matikan Semua
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <!-- Permission Cards Grid: 1 col Mobile, 2 col Tablet, 1 col Compact Laptop, 2 col Wide Desktop -->
                                <div class="row g-3">
                                    @foreach($perms as $perm)
                                        @php
                                            $hasPerm = $perm['active'];
                                            $isSensitive = $perm['sensitive'];
                                            $isLockedOwner = $selectedRole->name === 'Owner' && in_array($perm['name'], ['manage_roles', 'view_roles'], true);

                                            if ($hasPerm) {
                                                $cardStateClass = $isSensitive ? 'perm-card-sensitive-active' : 'perm-card-active';
                                            } else {
                                                $cardStateClass = 'perm-card-inactive';
                                            }
                                        @endphp
                                        <div class="col-12 col-xl-6" wire:key="perm-{{ $selectedRole->id }}-{{ $perm['name'] }}">
                                            <div
                                                @if($canManage && ! $isLockedOwner)
                                                    wire:click="togglePermission({{ $selectedRole->id }}, '{{ $perm['name'] }}')"
                                                    style="cursor: pointer;"
                                                    role="button"
                                                    title="Klik untuk {{ $hasPerm ? 'mematikan' : 'mengaktifkan' }} hak akses ini"
                                                @endif
                                                class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between gap-2 perm-card {{ $canManage && ! $isLockedOwner ? 'perm-card-clickable' : '' }} {{ $cardStateClass }}"
                                            >
                                                <!-- Top Row: Title + Switch -->
                                                <div class="d-flex align-items-start justify-content-between gap-3">
                                                    <div class="min-w-0">
                                                        <div class="fw-bold {{ $hasPerm ? 'text-dark' : 'text-secondary' }}" style="font-size: 0.88rem; line-height: 1.35;">
                                                            {{ $perm['label'] }}
                                                        </div>
                                                        <div class="text-muted mt-1" style="font-size: 0.79rem; line-height: 1.45;">
                                                            {{ $perm['description'] }}
                                                        </div>
                                                    </div>

                                                    <div class="flex-shrink-0 pt-1">
                                                        @if($canManage)
                                                            <div class="form-check form-switch m-0">
                                                                <input
                                                                    class="form-check-input {{ $hasPerm && $isSensitive ? 'bg-danger border-danger' : ($hasPerm ? 'bg-success border-success' : '') }}"
                                                                    type="checkbox"
                                                                    role="switch"
                                                                    @checked($hasPerm)
                                                                    @disabled($isLockedOwner)
                                                                    style="pointer-events: none; width: 2.3em; height: 1.2em;"
                                                                    aria-label="{{ $perm['label'] }}"
                                                                >
                                                            </div>
                                                        @else
                                                            <span class="badge {{ $hasPerm ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.7rem;">
                                                                {{ $hasPerm ? 'Aktif' : 'Nonaktif' }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Bottom Metadata Row (Only for Sensitive / Locked Badges so Alignment Stays Clean) -->
                                                @if($isSensitive || $isLockedOwner)
                                                    <div class="d-flex align-items-center flex-wrap gap-2 pt-2 mt-1 border-top border-dark border-opacity-10">
                                                        @if($isSensitive)
                                                            <span class="badge {{ $hasPerm ? 'bg-danger text-white' : 'bg-danger-subtle text-danger border border-danger-subtle' }} px-2 py-1" style="font-size: 0.68rem;">
                                                                <i class="bi bi-shield-exclamation me-1"></i>{{ $perm['badge'] ?? 'Akses Sensitif' }}
                                                            </span>
                                                        @endif
                                                        @if($isLockedOwner)
                                                            <span class="badge bg-dark text-white px-2 py-1" style="font-size: 0.68rem;" title="Wajib aktif untuk Owner agar tidak terkunci dari sistem">
                                                                <i class="bi bi-lock-fill me-1"></i>Terkunci Aman
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="bg-white border rounded-3 text-center py-5 px-3 text-muted">
                                <i class="bi bi-search fs-1 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold text-dark">Hak akses tidak ditemukan</div>
                                <small class="d-block mb-3">Coba kata kunci lain atau ubah filter status di atas.</small>
                                <button type="button" wire:click="resetPermissionFilters" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Tampilkan Semua Hak Akses
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

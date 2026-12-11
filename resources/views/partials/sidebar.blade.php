<aside id="sidebar" :class="{ 'show': sidebarOpen }">
    <div class="sidebar-brand" style="cursor: default; user-select: none;" title="Natural Gypsum &amp; PVC">
        <img src="{{ asset('images/logo-natural-modern-icon.svg') }}" alt="Natural Gypsum &amp; PVC" width="38" height="38" class="rounded-2 flex-shrink-0">
        <div class="sidebar-brand-text d-flex flex-column lh-1">
            <span class="fw-bolder text-white" style="letter-spacing: 0.14em; font-size: 1.05rem;">NATURAL</span>
            <span class="fw-bold mt-1" style="color: #C28550; letter-spacing: 0.18em; font-size: 0.64rem;">GYPSUM &amp; PVC</span>
            <span class="visually-hidden">Natural Gypsum</span>
        </div>
    </div>

    <div id="sidebar-nav" class="sidebar-nav">
        <!-- Dashboard -->
        <div class="nav-header">Utama</div>
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <!-- Master Data -->
        <div class="nav-header">Master Data</div>
        @can('view_products')
            <a href="{{ route('master.produk.index') }}" class="nav-link {{ request()->routeIs('master.produk.*') ? 'active' : '' }}" title="Produk">
                <i class="bi bi-boxes"></i>
                <span>Produk</span>
            </a>
            <a href="{{ route('master.diskon.index') }}" class="nav-link {{ request()->routeIs('master.diskon.*') ? 'active' : '' }}" title="Aturan Diskon">
                <i class="bi bi-percent"></i>
                <span>Aturan Diskon</span>
            </a>
        @endcan
        @can('view_categories')
            <a href="{{ route('master.kategori.index') }}" class="nav-link {{ request()->routeIs('master.kategori.*') ? 'active' : '' }}" title="Kategori">
                <i class="bi bi-tags"></i>
                <span>Kategori</span>
            </a>
        @endcan
        @can('view_brands')
            <a href="{{ route('master.merek.index') }}" class="nav-link {{ request()->routeIs('master.merek.*') ? 'active' : '' }}" title="Merek">
                <i class="bi bi-patch-check"></i>
                <span>Merek</span>
            </a>
        @endcan
        @can('view_warehouses')
            <a href="{{ route('master.gudang.index') }}" class="nav-link {{ request()->routeIs('master.gudang.*') ? 'active' : '' }}" title="Gudang">
                <i class="bi bi-building"></i>
                <span>Gudang</span>
            </a>
        @endcan
        @can('view_customers')
            <a href="{{ route('master.pelanggan.index') }}" class="nav-link {{ request()->routeIs('master.pelanggan.*') ? 'active' : '' }}" title="Pelanggan">
                <i class="bi bi-people"></i>
                <span>Pelanggan</span>
            </a>
        @endcan
        @can('view_suppliers')
            <a href="{{ route('master.supplier.index') }}" class="nav-link {{ request()->routeIs('master.supplier.*') ? 'active' : '' }}" title="Supplier">
                <i class="bi bi-truck"></i>
                <span>Supplier</span>
            </a>
        @endcan

        <!-- Inventory / Stok -->
        <div class="nav-header">Stok</div>
        @can('view_stock')
            <a href="{{ route('stok.index') }}" class="nav-link {{ request()->routeIs('stok.index') ? 'active' : '' }}" title="Stok Saat Ini">
                <i class="bi bi-layers"></i>
                <span>Stok Saat Ini</span>
            </a>
        @endcan
        @can('view_stock_mutations')
            <a href="{{ route('stok.mutasi.index') }}" class="nav-link {{ request()->routeIs('stok.mutasi.*') ? 'active' : '' }}" title="Mutasi Stok">
                <i class="bi bi-arrow-left-right"></i>
                <span>Mutasi Stok</span>
            </a>
        @endcan
        @can('view_transfers')
            <a href="{{ route('transfer.index') }}" class="nav-link {{ request()->routeIs('transfer.*') ? 'active' : '' }}" title="Transfer Gudang">
                <i class="bi bi-arrow-repeat"></i>
                <span>Transfer Gudang</span>
            </a>
        @endcan
        @can('view_stock_opnames')
            <a href="{{ route('inventory.stock-opname.index') }}" class="nav-link {{ request()->routeIs('inventory.stock-opname.*') ? 'active' : '' }}" title="Stok Opname">
                <i class="bi bi-clipboard-check"></i>
                <span>Stok Opname</span>
            </a>
        @endcan

        <!-- Transactions -->
        <div class="nav-header">Transaksi</div>
        @can('view_purchases')
            <a href="{{ route('pembelian.index') }}" class="nav-link {{ request()->routeIs('pembelian.*') ? 'active' : '' }}" title="Pembelian">
                <i class="bi bi-cart-plus"></i>
                <span>Pembelian</span>
            </a>
        @endcan
        @can('view_sales')
            <a href="{{ route('penjualan.index') }}" class="nav-link {{ request()->routeIs('penjualan.*') ? 'active' : '' }}" title="Penjualan">
                <i class="bi bi-cart-check"></i>
                <span>Penjualan</span>
            </a>
        @endcan
        @can('view_payments')
            <a href="{{ route('pembayaran.index') }}" class="nav-link {{ request()->routeIs('pembayaran.*') ? 'active' : '' }}" title="Pembayaran">
                <i class="bi bi-cash-coin"></i>
                <span>Pembayaran</span>
            </a>
        @endcan
        @can('view_receivables')
            <a href="{{ route('piutang.index') }}" class="nav-link {{ request()->routeIs('piutang.*') ? 'active' : '' }}" title="Piutang">
                <i class="bi bi-cash-stack"></i>
                <span>Piutang</span>
            </a>
        @endcan
        @if (auth()->user()->can('view_purchases') && auth()->user()->can('view_purchase_prices'))
            <a href="{{ route('hutang-supplier.index') }}" class="nav-link {{ request()->routeIs('hutang-supplier.*') ? 'active' : '' }}" title="Hutang Supplier">
                <i class="bi bi-receipt-cutoff"></i>
                <span>Hutang Supplier</span>
            </a>
        @endif
        @can('view_production')
            <a href="{{ route('produksi.index') }}" class="nav-link {{ request()->routeIs('produksi.*') ? 'active' : '' }}" title="Produksi">
                <i class="bi bi-gear-wide-connected"></i>
                <span>Produksi</span>
            </a>
        @endcan

        <!-- Returns -->
        <div class="nav-header">Retur</div>
        @can('view_supplier_returns')
            <a href="{{ route('retur-supplier.index') }}" class="nav-link {{ request()->routeIs('retur-supplier.*') ? 'active' : '' }}" title="Retur Supplier">
                <i class="bi bi-arrow-return-left"></i>
                <span>Retur Supplier</span>
            </a>
        @endcan
        @can('view_customer_returns')
            <a href="{{ route('retur-pelanggan.index') }}" class="nav-link {{ request()->routeIs('retur-pelanggan.*') ? 'active' : '' }}" title="Retur Pelanggan">
                <i class="bi bi-arrow-return-right"></i>
                <span>Retur Pelanggan</span>
            </a>
        @endcan

        <!-- Reports -->
        @can('view_reports')
            <div class="nav-header">Laporan</div>
            <a href="{{ route('laporan.hub') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}" title="Laporan & Analisis">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Laporan & Analisis</span>
            </a>
        @endcan

        <!-- Administration -->
        <div class="nav-header">Administrasi</div>
        @can('view_users')
            <a href="{{ route('admin.profil-perusahaan.index') }}" class="nav-link {{ request()->routeIs('admin.profil-perusahaan.*') ? 'active' : '' }}" title="Profil Perusahaan">
                <i class="bi bi-shop"></i>
                <span>Profil Perusahaan</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" title="User">
                <i class="bi bi-person-gear"></i>
                <span>User</span>
            </a>
        @endcan
        @can('view_roles')
            <a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" title="Role & Hak Akses">
                <i class="bi bi-shield-lock"></i>
                <span>Role & Hak Akses</span>
            </a>
        @endcan
        @can('approve_reprint_requests')
            @php
                $pendingReprintCount = \App\Domains\Audit\Models\PrintApprovalRequest::query()
                    ->where('status', \App\Domains\Audit\Enums\PrintApprovalStatus::Pending->value)
                    ->count();
            @endphp
            <a href="{{ route('admin.izin-cetak.index') }}" class="nav-link {{ request()->routeIs('admin.izin-cetak.*') ? 'active' : '' }}" title="Izin Cetak Ulang">
                <i class="bi bi-printer"></i>
                <span class="d-flex align-items-center justify-content-between flex-grow-1 gap-2">
                    <span>Izin Cetak Ulang</span>
                    @if ($pendingReprintCount > 0)
                        <span class="badge rounded-pill bg-danger" style="font-size: 0.68rem;">{{ $pendingReprintCount }}</span>
                    @endif
                </span>
            </a>
        @endcan
        @if(auth()->user()?->can('view_price_history') || auth()->user()?->can('view_products'))
            <a href="{{ route('master.riwayat-harga.index') }}" class="nav-link {{ request()->routeIs('master.riwayat-harga.*') ? 'active' : '' }}" title="Riwayat Harga">
                <i class="bi bi-clock-history"></i>
                <span>Riwayat Harga</span>
            </a>
        @endif
        @can('view_activity_logs')
            <a href="{{ route('admin.activity-logs.index') }}" class="nav-link {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" title="Activity Log">
                <i class="bi bi-journal-text"></i>
                <span>Activity Log</span>
            </a>
        @endcan
    </div>

    <div class="sidebar-footer d-flex align-items-center justify-content-between">
        <div class="sidebar-footer-full">
            <span class="d-block fw-semibold text-light">v0.10.0 (Phase 9)</span>
            <small class="text-secondary">Reports & Dashboard</small>
        </div>
        <span class="sidebar-footer-mini d-none fw-semibold text-secondary" style="font-size: 0.68rem;" title="v0.10.0 (Phase 9)">v0.10</span>
    </div>
</aside>

<script>
    (function () {
        var nav = document.getElementById('sidebar-nav');
        if (!nav) return;

        var storageKey = 'ngp_sidebar_scroll_top';

        // Pulihkan posisi scroll segera setelah DOM sidebar terbentuk (tanpa kedip ke atas)
        try {
            var savedTop = sessionStorage.getItem(storageKey);
            if (savedTop !== null && !isNaN(parseInt(savedTop, 10))) {
                nav.scrollTop = parseInt(savedTop, 10);
            } else {
                var activeLink = nav.querySelector('.nav-link.active');
                if (activeLink) {
                    activeLink.scrollIntoView({ block: 'nearest' });
                }
            }
        } catch (e) {}

        var saveScroll = function () {
            try {
                sessionStorage.setItem(storageKey, String(nav.scrollTop));
            } catch (e) {}
        };

        nav.addEventListener('scroll', saveScroll, { passive: true });
        nav.addEventListener('click', saveScroll, { passive: true });
        window.addEventListener('beforeunload', saveScroll);
    })();
</script>


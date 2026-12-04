<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' — Natural Gypsum & PVC' : 'Natural Gypsum & PVC' }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <!-- Vite Assets -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])

    <!-- Livewire Styles -->
    @livewireStyles

    <!-- Pre-paint Sidebar State (Anti-Flicker) -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sidebarCollapsed');
                var isTouchTablet = window.innerWidth >= 768 && window.innerWidth <= 1366 && window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
                var isTablet = (window.innerWidth >= 768 && window.innerWidth < 1200) || isTouchTablet;
                var collapsed = saved !== null ? saved === 'true' : isTablet;
                if (collapsed && window.innerWidth >= 768) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        lightbox: { open: false, url: '', nama: '', kode: '', kategori: '', ukuran: '', harga: '', satuan: '', detailUrl: '' },
        toggleSidebar() {
            if (window.innerWidth < 768) {
                this.sidebarOpen = !this.sidebarOpen;
            } else {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
                try {
                    localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed ? 'true' : 'false');
                } catch (e) {}
            }
        },
        openLightbox(data) {
            if (!data || !data.url) return;
            this.lightbox = {
                open: true,
                url: data.url || '',
                nama: data.nama || '',
                kode: data.kode || '',
                kategori: data.kategori || '',
                ukuran: data.ukuran || '',
                harga: data.harga || '',
                satuan: data.satuan || '',
                detailUrl: data.detailUrl || ''
            };
        },
        closeLightbox() {
            this.lightbox.open = false;
        }
    }"
    @open-image-lightbox.window="openLightbox($event.detail)"
    @keydown.window.escape="if (lightbox.open) closeLightbox()"
    @keydown.window.ctrl.b.prevent="if (window.innerWidth >= 768) toggleSidebar()"
>
    <div id="app-wrapper">
        <!-- Sidebar Overlay (Mobile < 768px) -->
        <div class="sidebar-overlay d-md-none" x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak></div>

        <!-- Sidebar Navigation -->
        @include('partials.sidebar')

        <!-- Main Content Area -->
        <div id="main-content">
            <!-- Topbar -->
            @include('partials.topbar')

            <!-- Body Container -->
            <main class="content-body">
                @include('components.flash-messages')

                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Global Instant Client-Side Image Lightbox (Zero Server Delay) -->
    <template x-if="lightbox.open">
        <div
            @click.self="closeLightbox()"
            class="position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-2 p-sm-3"
            style="background-color: rgba(15, 23, 42, 0.82); z-index: 1090;"
            role="dialog"
            aria-modal="true"
        >
            <div class="bg-white rounded-3 shadow-lg overflow-hidden d-flex flex-column w-100" style="max-width: 720px; max-height: 92vh;">
                <!-- Header -->
                <div class="bg-light border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span x-show="lightbox.kode" x-text="lightbox.kode" class="badge bg-primary font-monospace flex-shrink-0"></span>
                        <h6 x-text="lightbox.nama" class="fw-bold text-dark text-truncate mb-0" :title="lightbox.nama"></h6>
                        <template x-if="lightbox.kategori">
                            <span x-text="lightbox.kategori" class="badge bg-white text-dark border d-none d-sm-inline-block flex-shrink-0"></span>
                        </template>
                    </div>
                    <button type="button" @click="closeLightbox()" class="btn-close flex-shrink-0" aria-label="Tutup"></button>
                </div>

                <!-- Image Canvas -->
                <div class="bg-dark d-flex align-items-center justify-content-center position-relative flex-grow-1 overflow-hidden" style="min-height: 240px;">
                    <img
                        :src="lightbox.url"
                        :alt="lightbox.nama"
                        class="img-fluid p-2"
                        style="max-height: 68vh; max-width: 100%; object-fit: contain; user-select: none;"
                    >
                    <a
                        :href="lightbox.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-sm btn-dark bg-opacity-75 text-white position-absolute top-0 end-0 m-2 border border-secondary shadow-sm"
                        title="Buka gambar ukuran asli di tab baru"
                    >
                        <i class="bi bi-box-arrow-up-right me-1"></i><span class="d-none d-sm-inline">Ukuran Penuh</span>
                    </a>
                </div>

                <!-- Footer -->
                <div class="bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 flex-shrink-0">
                    <div class="small text-muted d-flex align-items-center flex-wrap gap-2">
                        <span x-show="lightbox.ukuran">
                            <i class="bi bi-aspect-ratio me-1"></i><span x-text="lightbox.ukuran"></span>
                        </span>
                        <span x-show="lightbox.harga" class="text-nowrap">
                            <strong x-text="lightbox.harga" class="text-success fs-6 font-monospace"></strong>
                            <span x-show="lightbox.satuan" class="text-secondary" x-text="'/ ' + lightbox.satuan"></span>
                        </span>
                    </div>
                    <div class="d-flex gap-2 ms-auto">
                        <a x-show="lightbox.detailUrl" :href="lightbox.detailUrl" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>Detail Produk
                        </a>
                        <button type="button" @click="closeLightbox()" class="btn btn-sm btn-secondary">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Livewire Scripts -->
    @livewireScripts
</body>
</html>

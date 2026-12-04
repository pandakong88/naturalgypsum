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
                var isTablet = window.innerWidth >= 768 && window.innerWidth < 1200;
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
        }
    }"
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

    <!-- Livewire Scripts -->
    @livewireScripts
</body>
</html>

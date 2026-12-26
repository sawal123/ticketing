<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard Admin' }}</title>
    <link rel="shortcut icon" href="{{ asset('storage/icon/' . ($logo[0]->icon ?? '')) }}" type="image/x-icon">

    <!-- Prevent Dark/Light Theme Flash on Load & wire:navigate -->
    <script>
        (function () {
            function syncUnifiedTheme() {
                var saved = localStorage.getItem('theme');
                var prefers = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = saved === 'dark' || (!saved && prefers);
                document.documentElement.classList.toggle('dark', isDark);
            }
            syncUnifiedTheme();
            if (!window.__gotikNavigateSwapBound) {
                window.__gotikNavigateSwapBound = true;
                document.addEventListener('alpine:navigating', function (e) {
                    if (e.detail && typeof e.detail.onSwap === 'function') {
                        e.detail.onSwap(function () {
                            syncUnifiedTheme();
                            if (typeof window.initAdminShell === 'function') {
                                window.initAdminShell();
                            } else if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }
                        });
                    }
                });
            }
        })();
    </script>

    <!-- Tailwind CSS (Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest" data-navigate-track></script>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js" data-navigate-track></script>

    <!-- Custom Font (Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('admin_assets/css/admin.css') }}" data-navigate-track>

    <!-- Flatpickr CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr" data-navigate-track></script>

    @livewireStyles
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>

<body class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-200 h-screen overflow-hidden">

    @if (auth()->check() && auth()->user()->role === 'penyewa')
        @livewire('layout.ots-event-picker')
    @endif

    <div class="flex h-full">
        <!-- SIDEBAR OVERLAY (MOBILE) -->
        <div id="sidebarOverlay"
            class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden sidebar-transition opacity-0 pointer-events-none"
            aria-hidden="true"></div>

        <!-- SIDEBAR -->
        @livewire('layout.sidebar')

        <!-- MAIN CONTENT AREA -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            <!-- HEADER -->
            @include('layouts.partials.header')

            <!-- MAIN CONTENT -->
            <main class="flex-1 p-4 lg:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    <script src="{{ asset('admin_assets/js/admin.js') }}?v={{ @filemtime(public_path('admin_assets/js/admin.js')) ?: 1 }}" data-navigate-once></script>
    @stack('scripts')
</body>

</html>

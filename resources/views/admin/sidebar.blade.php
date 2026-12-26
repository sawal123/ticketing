<aside id="sidebar"
    class="fixed lg:sticky top-0 left-0 z-50 w-64 h-full flex flex-col shadow-lg lg:shadow-none sidebar-transition -translate-x-full lg:translate-x-0 transition-colors duration-300 border-r border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300"
    aria-label="Sidebar navigasi">
    <!-- Logo / Brand -->
    <div class="flex items-center gap-3 px-5 py-5 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
        <div class="w-9 h-9 bg-indigo-500 rounded-lg flex items-center justify-center flex-shrink-0">
            <i data-lucide="layers" class="w-5 h-5 text-white"></i>
        </div>
        <div class="flex-1 min-w-0">
            <h1 class="text-slate-900 dark:text-white font-bold text-lg leading-tight truncate">AdminPanel Pro</h1>
            <a href="{{ route('admin.system-update') }}" wire:navigate class="group inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors" title="Lihat Catatan Pembaruan Hybrid Engine v2.0">
                <span class="text-xs">Hybrid Engine v2.0</span>
                <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300">v2.0</span>
            </a>
        </div>
        <button onclick="closeSidebar()"
            class="lg:hidden p-1.5 rounded-md hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white transition-colors flex-shrink-0"
            aria-label="Tutup sidebar">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Navigation Menu (scrollable) -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1" aria-label="Menu utama">
        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Menu
            Utama</p>

        <a href="{{ route('admin') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin') ? 'active' : '' }}">
            <i data-lucide="layout-dashboard" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Dashboard</span>
        </a>

        <a href="{{ route('admin.event') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.event*') ? 'active' : '' }}">
            <i data-lucide="calendar" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Event</span>
        </a>

        <a href="{{ route('admin.organizer-applications') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.organizer-applications') ? 'active' : '' }}">
            <i data-lucide="handshake" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Pengajuan EO</span>
        </a>

        <a href="{{ route('admin.transaksi') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.transaksi') ? 'active' : '' }}">
            <i data-lucide="shopping-cart" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Transaksi</span>
        </a>

        <a href="{{ route('admin.user') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.user') ? 'active' : '' }}">
            <i data-lucide="users" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Pengguna</span>
        </a>

        <a href="{{ route('admin.penarikan') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.penarikan') ? 'active' : '' }}">
            <i data-lucide="wallet" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Penarikan</span>
        </a>

        <div class="pt-2">
            <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">
                Master Data</p>
            <a href="{{ route('admin.category') }}" wire:navigate
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.category') ? 'active' : '' }}">
                <i data-lucide="tag" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-medium">Kategori</span>
            </a>
            <a href="{{ route('admin.fasilitas') }}" wire:navigate
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.fasilitas') ? 'active' : '' }}">
                <i data-lucide="sparkles" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-medium">Fasilitas</span>
            </a>
            <a href="{{ route('admin.setting', ['tab' => 'empty-state']) }}" wire:navigate
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.setting') && request('tab') === 'empty-state' ? 'active' : '' }}">
                <i data-lucide="image-off" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-medium">Gambar Empty State</span>
            </a>
        <a href="{{ route('admin.marketing-guide') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.marketing-guide') ? 'active' : '' }}">
            <i data-lucide="book" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Guide Marketing</span>
        </a>
        <a href="{{ route('admin.marketing-guide.content') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 pl-11 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 text-xs {{ request()->routeIs('admin.marketing-guide.content') ? 'active' : '' }}">
            <i data-lucide="edit-3" class="w-4 h-4 flex-shrink-0"></i>
            <span class="font-medium">Editor Konten</span>
        </a>
        </div>

        <hr class="border-slate-200 dark:border-slate-700 my-3">
        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Keamanan
        </p>

        <a href="{{ route('admin.activity') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.activity') ? 'active' : '' }}">
            <i data-lucide="shield-check" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Log Aktivitas</span>
        </a>

        <a href="{{ route('admin.monitoring') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.monitoring') ? 'active' : '' }}">
            <i data-lucide="scan-search" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Monitoring Data</span>
        </a>

        <a href="{{ route('admin.payments') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.payments') ? 'active' : '' }}">
            <i data-lucide="credit-card" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Payment Gateway</span>
        </a>

        <hr class="border-slate-200 dark:border-slate-700 my-3">
        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Sistem
        </p>

        <a href="{{ route('admin.system-update') }}" wire:navigate
            class="sidebar-link flex items-center justify-between px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.system-update') ? 'active' : '' }}">
            <div class="flex items-center gap-3 min-w-0">
                <i data-lucide="sparkles" class="w-5 h-5 flex-shrink-0 text-amber-500"></i>
                <span class="text-sm font-medium truncate">Pembaruan Sistem</span>
            </div>
            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">v2.0</span>
        </a>

        <a href="{{ route('admin.email-blast') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.email-blast') ? 'active' : '' }}">
            <i data-lucide="send" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Email Blast</span>
        </a>

        <a href="{{ route('admin.system-health') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.system-health') ? 'active' : '' }}">
            <i data-lucide="activity" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Queue &amp; Health Check</span>
        </a>

        <a href="{{ route('admin.setting') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.setting') ? 'active' : '' }}">
            <i data-lucide="settings" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Pengaturan</span>
        </a>

        <a href="{{ route('admin.term') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.term') ? 'active' : '' }}">
            <i data-lucide="file-text" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Terms & Conditions</span>
        </a>

        <a href="{{ route('admin.slider') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.slider') ? 'active' : '' }}">
            <i data-lucide="image" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Home Slider</span>
        </a>
    </nav>

    <!-- Sidebar Footer -->
    <div class="p-4 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
        <div class="flex items-center gap-3 px-2 py-2 rounded-lg bg-slate-100 dark:bg-slate-800">
            <div
                class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center text-white font-semibold text-sm flex-shrink-0 ring-2 ring-indigo-200 dark:ring-indigo-800">
                {{ substr(auth()->user()->name ?? 'Admin', 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs text-slate-700 dark:text-slate-200 font-medium truncate">
                    {{ auth()->user()->name ?? 'Administrator' }}
                </p>
                <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()->email ??
                    'admin@example.com' }}</p>
            </div>
        </div>
    </div>
</aside>

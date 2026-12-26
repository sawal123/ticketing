<aside id="sidebar"
    class="fixed lg:sticky top-0 left-0 z-50 w-64 h-full flex flex-col shadow-lg lg:shadow-none sidebar-transition -translate-x-full lg:translate-x-0 transition-colors duration-300 border-r border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300"
    aria-label="Sidebar navigasi">
    <!-- Logo / Brand -->
    <div class="flex items-center gap-3 px-5 py-5 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
        <div class="w-9 h-9 bg-indigo-600 rounded-lg flex items-center justify-center flex-shrink-0">
            <i data-lucide="zap" class="w-5 h-5 text-white"></i>
        </div>
        <div class="flex-1 min-w-0">
            <h1 class="text-slate-900 dark:text-white font-bold text-lg leading-tight truncate">GOTIK Dashboard</h1>
            @if (auth()->check() && auth()->user()->role === 'admin')
                <a href="{{ route('admin.system-update') }}" wire:navigate class="group inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors" title="Lihat Catatan Pembaruan Hybrid Engine v2.0">
                    <span class="text-xs">Hybrid Engine v2.0</span>
                    <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300">v2.0</span>
                </a>
            @else
                <p class="text-slate-500 dark:text-slate-400 text-xs">Hybrid Engine v2.0</p>
            @endif
        </div>
        <button onclick="closeSidebar()"
            class="lg:hidden p-1.5 rounded-md hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white transition-colors flex-shrink-0"
            aria-label="Tutup sidebar">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Navigation Menu (scrollable) -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1" aria-label="Menu utama" x-data="{ 
        targetTab: '',
        eventModalLoading: false,
        openEventModal(tab) {
            this.targetTab = tab;
            this.eventModalLoading = true;
            $dispatch('open-modal', { name: 'select-event-modal' });
            setTimeout(() => {
                this.eventModalLoading = false;
                this.$nextTick(() => window.lucide && window.lucide.createIcons());
            }, 350);
        }
    }">
        @if (auth()->check() && auth()->user()->role === 'penyewa')
            <div class="mb-3">
                <a href="{{ route('dashboard.tanya-agent') }}" wire:navigate
                    class="tanya-agent-nav-pill flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl border transition-all duration-200 {{ request()->routeIs('dashboard.tanya-agent') ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-200 shadow-sm' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 hover:bg-indigo-50 dark:hover:bg-slate-700 hover:border-indigo-200 dark:hover:border-slate-600' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="tanya-agent-orb tanya-agent-orb-sm flex-shrink-0" aria-hidden="true">
                            <span class="tanya-agent-eye"></span>
                            <span class="tanya-agent-eye"></span>
                        </span>
                        <span class="text-sm font-semibold truncate">Tanya Agent</span>
                    </div>
                    <i data-lucide="panel-left" class="w-4 h-4 text-slate-500 dark:text-slate-400 flex-shrink-0"></i>
                </a>
            </div>
        @endif

        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Menu
            Utama</p>

        <!-- a. Dashboard -->
        <a href="{{ route('dashboard') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i data-lucide="layout-dashboard" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Dashboard</span>
        </a>

        <!-- b. Event -->
        <a href="{{ auth()->user()->role === 'admin' ? route('admin.event') : route('dashboard.event') }}"
            wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.event') || request()->routeIs('dashboard.event') ? 'active' : '' }}">
            <i data-lucide="calendar" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Event</span>
        </a>

        <!-- c. Voucher -->
        <a href="{{ route('dashboard.voucher') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.voucher') ? 'active' : '' }}">
            <i data-lucide="ticket" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Voucher</span>
        </a>

        <!-- d. Partner -->
        <a href="{{ route('dashboard.partner') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.partner') ? 'active' : '' }}">
            <i data-lucide="users" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Partner</span>
        </a>


        <!-- NEW: Ticket & Transaksi with Modal -->
        <div class="pt-2">
            <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Operasional</p>
            
            <a href="#" @click.prevent="openEventModal('tiket')"
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200">
                <i data-lucide="shopping-bag" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-medium">Tiket Event</span>
            </a>

            <a href="#" @click.prevent="openEventModal('transaksi')"
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200">
                <i data-lucide="banknote" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-medium">Transaksi</span>
            </a>

            @if (in_array(auth()->user()->role, ['penyewa', 'staff'], true))
                <a href="{{ route('dashboard.qr-code') }}" wire:navigate
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.qr-code') ? 'active' : '' }}">
                    <i data-lucide="qr-code" class="w-5 h-5 flex-shrink-0"></i>
                    <span class="text-sm font-medium">QR Code Event</span>
                </a>
            @endif
        </div>

        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-6 mb-2">
            Keuangan & Tim</p>


        <!-- f. Penarikan Saldo -->
        <a href="{{ auth()->user()->role === 'admin' ? route('admin.penarikan') : route('dashboard.penarikan') }}"
            wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.penarikan') || request()->routeIs('dashboard.penarikan') ? 'active' : '' }}">
            <i data-lucide="wallet" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Penarikan Saldo</span>
        </a>

        <!-- g. Staff -->
        <a href="{{ route('dashboard.staff') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.staff') ? 'active' : '' }}">
            <i data-lucide="shield-check" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Staff</span>
        </a>

        <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-6 mb-2">
            Sistem</p>

        <!-- h. Pengaturan Akun -->
        @if (auth()->check() && auth()->user()->role === 'admin')
            <a href="{{ route('admin.system-update') }}" wire:navigate
                class="sidebar-link flex items-center justify-between px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('admin.system-update') ? 'active' : '' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <i data-lucide="sparkles" class="w-5 h-5 flex-shrink-0 text-amber-500"></i>
                    <span class="text-sm font-medium truncate">Update v2.0</span>
                </div>
                <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">NEW</span>
            </a>
        @endif
        @if (in_array(auth()->user()->role, ['penyewa', 'staff'], true))
            <a href="{{ route('dashboard.help') }}" wire:navigate
                class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.help') ? 'active' : '' }}">
                <i data-lucide="book-open" class="w-5 h-5 flex-shrink-0"></i><span class="text-sm font-medium">Panduan</span>
            </a>
        @endif
        <a href="{{ auth()->user()->role === 'admin' ? route('admin.setting') : route('dashboard.settings') }}"
            wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200 {{ request()->routeIs('dashboard.settings') || request()->is('*setting*') || request()->is('*profile*') ? 'active' : '' }}">
            <i data-lucide="settings" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Pengaturan Akun</span>
        </a>

        <!-- i. Landing Page -->
        <a href="{{ url('/') }}" wire:navigate
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200">
            <i data-lucide="monitor" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-medium">Landing Page</span>
        </a>

        <!-- j. Support -->
        <a href="https://wa.me/6282274677715" target="_blank"
            class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-all duration-200">
            <i data-lucide="help-circle" class="w-5 h-5 flex-shrink-0 text-emerald-500"></i>
            <span class="text-sm font-medium">Support</span>
        </a>


        <!-- MODAL PILIH EVENT -->
        <x-admin.modal name="select-event-modal" title="Pilih Event" icon="shopping-cart">
            <div class="space-y-3">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest">Daftar Event Aktif</p>
                <div x-show="eventModalLoading" class="py-10 text-center">
                    <svg class="mx-auto mb-4 h-11 w-11 animate-spin text-indigo-600 dark:text-indigo-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                    </svg>
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Memuat event aktif...</p>
                </div>
                <div x-show="!eventModalLoading" x-cloak class="grid gap-3">
                    @forelse($sidebarActiveEvents as $event)
                        <a :href="'{{ auth()->user()->role === 'admin' ? '/admin/event/' : '/dashboard/event/' }}' + '{{ $event->uid }}' + '?activeTab=' + targetTab" 
                           wire:navigate
                           class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800 hover:border-indigo-500 dark:hover:border-indigo-500 hover:bg-indigo-50/30 dark:hover:bg-indigo-900/20 transition-all duration-200 group">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl overflow-hidden flex-shrink-0 ring-2 ring-slate-100 dark:ring-slate-800 group-hover:ring-indigo-100 dark:group-hover:ring-indigo-900/50 transition-all">
                                    <img src="{{ asset('storage/cover/' . $event->cover) }}" class="w-full h-full object-cover" alt="{{ $event->event }}">
                                </div>
                                <div class="text-left">
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">{{ $event->event }}</h4>
                                    <p class="text-[10px] text-slate-500 uppercase tracking-wider">Mulai Transaksi</p>
                                </div>
                            </div>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-slate-300 group-hover:text-indigo-500 group-hover:translate-x-1 transition-all"></i>
                        </a>
                    @empty
                        <div class="text-center py-8">
                            <i data-lucide="alert-circle" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                            <p class="text-sm text-slate-500">Tidak ada event aktif saat ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </x-admin.modal>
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

<header class="sticky top-0 z-30 bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 shadow-sm flex-shrink-0">
    <div class="flex items-center justify-between px-4 lg:px-6 py-3">
        <div class="flex items-center gap-3 flex-1 min-w-0">
            <button onclick="openSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition-colors flex-shrink-0" aria-label="Buka sidebar">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
            <div
                id="adminHeaderMenuSearch"
                class="relative max-w-md w-full hidden sm:block"
                x-data="{
                    query: '',
                    open: false,
                    activeIndex: 0,
                    items: [],
                    eventModalOpen: false,
                    eventModalTitle: '',
                    eventModalTab: 'pembayaran',
                    eventSearchQuery: '',
                    eventSearchResults: [],
                    eventSearchLoading: false,
                    eventSearchTimer: null,
                    eventsEndpoint: @js(route('admin.menu-events')),
                    subIconSvgs: {
                        'credit-card': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><rect width=&quot;20&quot; height=&quot;14&quot; x=&quot;2&quot; y=&quot;5&quot; rx=&quot;2&quot;/><line x1=&quot;2&quot; x2=&quot;22&quot; y1=&quot;10&quot; y2=&quot;10&quot;/></svg>',
                        'ticket': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><path d=&quot;M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z&quot;/><path d=&quot;M13 5v2&quot;/><path d=&quot;M13 17v2&quot;/><path d=&quot;M13 11v2&quot;/></svg>',
                        'file-check': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><path d=&quot;M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z&quot;/><path d=&quot;M14 2v4a2 2 0 0 0 2 2h4&quot;/><path d=&quot;m9 15 2 2 4-4&quot;/></svg>',
                        'shopping-cart': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><circle cx=&quot;8&quot; cy=&quot;21&quot; r=&quot;1&quot;/><circle cx=&quot;19&quot; cy=&quot;21&quot; r=&quot;1&quot;/><path d=&quot;M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12&quot;/></svg>',
                        'info': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;10&quot;/><path d=&quot;M12 16v-4&quot;/><path d=&quot;M12 8h.01&quot;/></svg>',
                        'image': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><rect width=&quot;18&quot; height=&quot;18&quot; x=&quot;3&quot; y=&quot;3&quot; rx=&quot;2&quot; ry=&quot;2&quot;/><circle cx=&quot;9&quot; cy=&quot;9&quot; r=&quot;2&quot;/><path d=&quot;m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21&quot;/></svg>',
                        'search': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><circle cx=&quot;11&quot; cy=&quot;11&quot; r=&quot;8&quot;/><path d=&quot;m21 21-4.3-4.3&quot;/></svg>',
                        'landmark': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><line x1=&quot;3&quot; x2=&quot;21&quot; y1=&quot;22&quot; y2=&quot;22&quot;/><line x1=&quot;6&quot; x2=&quot;6&quot; y1=&quot;18&quot; y2=&quot;11&quot;/><line x1=&quot;10&quot; x2=&quot;10&quot; y1=&quot;18&quot; y2=&quot;11&quot;/><line x1=&quot;14&quot; x2=&quot;14&quot; y1=&quot;18&quot; y2=&quot;11&quot;/><line x1=&quot;18&quot; x2=&quot;18&quot; y1=&quot;18&quot; y2=&quot;11&quot;/><polygon points=&quot;12 2 20 7 4 7&quot;/></svg>',
                        'shield': '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;16&quot; height=&quot;16&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;w-4 h-4 flex-shrink-0&quot;><path d=&quot;M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z&quot;/><path d=&quot;m9 12 2 2 4-4&quot;/></svg>',
                    },
                    collectMenuItems() {
                        const nav = document.querySelector('#sidebar nav');
                        const subMenusByParentHref = {
                            [@js(route('admin.event'))]: [
                                { label: 'Metode Pembayaran', parentLabel: 'Event', requiresEvent: true, eventTab: 'pembayaran', icon: 'credit-card', keywords: 'event metode pembayaran payment gateway midtrans cash fee otp uid' },
                                { label: 'Manajemen Tiket', parentLabel: 'Event', requiresEvent: true, eventTab: 'tiket', icon: 'ticket', keywords: 'event manajemen tiket harga kuota uid' },
                                { label: 'Review MoU', parentLabel: 'Event', requiresEvent: true, eventTab: 'review-mou', icon: 'file-check', keywords: 'event review mou dokumen verifikasi uid' },
                                { label: 'Transaksi Event', parentLabel: 'Event', requiresEvent: true, eventTab: 'transaksi', icon: 'shopping-cart', keywords: 'event transaksi laporan omzet uid' },
                                { label: 'Informasi & Talent', parentLabel: 'Event', requiresEvent: true, eventTab: 'umum', icon: 'info', keywords: 'event informasi detail talent uid' },
                            ],
                            [@js(route('admin.setting'))]: [
                                { label: 'Logo & Icon', parentLabel: 'Pengaturan', href: @js(route('admin.setting', ['tab' => 'logo'])), icon: 'image', keywords: 'pengaturan logo icon branding' },
                                { label: 'SEO Meta', parentLabel: 'Pengaturan', href: @js(route('admin.setting', ['tab' => 'seo'])), icon: 'search', keywords: 'pengaturan seo meta deskripsi keyword' },
                                { label: 'Identitas Legal', parentLabel: 'Pengaturan', href: @js(route('admin.setting', ['tab' => 'legal'])), icon: 'file-check', keywords: 'pengaturan legal identitas perusahaan npwp' },
                                { label: 'Rekening Owner', parentLabel: 'Pengaturan', href: @js(route('admin.setting', ['tab' => 'bank'])), icon: 'landmark', keywords: 'pengaturan rekening bank owner payout' },
                                { label: 'MoU Ringan (Lite)', parentLabel: 'Pengaturan', href: @js(route('admin.setting', ['tab' => 'lite-mou'])), icon: 'shield', keywords: 'pengaturan mou ringan lite kuota' },
                            ],
                        };

                        const collected = [];
                        const insertedGroups = new Set();

                        if (nav) {
                            nav.querySelectorAll('a.sidebar-link').forEach((node) => {
                                const primarySpan = node.querySelector('span');
                                const rawLabel = primarySpan ? primarySpan.textContent : node.textContent;
                                const label = (rawLabel || '').replace(/\s+/g, ' ').trim();
                                const href = node.getAttribute('href') || '';
                                if (!label || !href) return;
                                const iconNode = node.querySelector('svg, i[data-lucide]');
                                let iconHtml = '';
                                if (iconNode) {
                                    const clone = iconNode.cloneNode(true);
                                    clone.setAttribute('class', 'w-4 h-4 flex-shrink-0');
                                    iconHtml = clone.outerHTML;
                                }
                                collected.push({
                                    key: 'nav-' + href,
                                    label,
                                    parentLabel: null,
                                    href,
                                    iconHtml,
                                    isSubMenu: node.classList.contains('pl-11'),
                                    requiresEvent: false,
                                    eventTab: null,
                                    searchText: label.toLowerCase(),
                                });

                                if (subMenusByParentHref[href] && !insertedGroups.has(href)) {
                                    insertedGroups.add(href);
                                    subMenusByParentHref[href].forEach((sub) => {
                                        collected.push({
                                            key: 'sub-' + (sub.eventTab || sub.href),
                                            label: sub.label,
                                            parentLabel: sub.parentLabel || null,
                                            href: sub.href || '',
                                            iconHtml: this.subIconSvgs[sub.icon] || '',
                                            isSubMenu: true,
                                            requiresEvent: Boolean(sub.requiresEvent),
                                            eventTab: sub.eventTab || null,
                                            searchText: (sub.label + ' ' + (sub.parentLabel || '') + ' ' + (sub.keywords || '')).toLowerCase(),
                                        });
                                    });
                                }
                            });
                        }

                        Object.entries(subMenusByParentHref).forEach(([parentHref, list]) => {
                            if (insertedGroups.has(parentHref)) return;
                            list.forEach((sub) => {
                                collected.push({
                                    key: 'sub-' + (sub.eventTab || sub.href),
                                    label: sub.label,
                                    parentLabel: sub.parentLabel || null,
                                    href: sub.href || '',
                                    iconHtml: this.subIconSvgs[sub.icon] || '',
                                    isSubMenu: true,
                                    requiresEvent: Boolean(sub.requiresEvent),
                                    eventTab: sub.eventTab || null,
                                    searchText: (sub.label + ' ' + (sub.parentLabel || '') + ' ' + (sub.keywords || '')).toLowerCase(),
                                });
                            });
                        });

                        this.items = collected;
                    },
                    get filteredItems() {
                        const q = (this.query || '').trim().toLowerCase();
                        if (!q) return this.items;
                        return this.items.filter((item) => item.searchText.includes(q));
                    },
                    navigateTo(item) {
                        if (!item) return;
                        this.open = false;
                        this.query = '';

                        if (item.requiresEvent) {
                            this.openEventPicker(item);
                            return;
                        }

                        const sidebarMatch = Array.from(document.querySelectorAll('#sidebar nav a.sidebar-link'))
                            .find((link) => link.getAttribute('href') === item.href);
                        if (sidebarMatch) {
                            sidebarMatch.click();
                        } else if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                            window.Livewire.navigate(item.href);
                        } else {
                            window.location.href = item.href;
                        }
                    },
                    openEventPicker(item) {
                        this.eventModalTitle = (item.parentLabel ? item.parentLabel + ' - ' : '') + item.label;
                        this.eventModalTab = item.eventTab || 'pembayaran';
                        this.eventSearchQuery = '';
                        this.eventModalOpen = true;
                        this.fetchEvents();
                        this.$nextTick(() => {
                            if (this.$refs.eventModalInput) this.$refs.eventModalInput.focus();
                        });
                    },
                    closeEventPicker() {
                        this.eventModalOpen = false;
                    },
                    scheduleFetchEvents() {
                        clearTimeout(this.eventSearchTimer);
                        this.eventSearchTimer = setTimeout(() => this.fetchEvents(), 150);
                    },
                    async fetchEvents() {
                        this.eventSearchLoading = true;
                        try {
                            const url = this.eventsEndpoint + '?q=' + encodeURIComponent(this.eventSearchQuery || '');
                            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                            const data = await res.json();
                            this.eventSearchResults = Array.isArray(data.events) ? data.events : [];
                        } catch (e) {
                            this.eventSearchResults = [];
                        } finally {
                            this.eventSearchLoading = false;
                        }
                    },
                    goToEventSubMenu(ev) {
                        if (!ev || !ev.uid) return;
                        const targetUrl = '/admin/event/' + encodeURIComponent(ev.uid) + '?activeTab=' + encodeURIComponent(this.eventModalTab || 'pembayaran');
                        this.eventModalOpen = false;
                        if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                            window.Livewire.navigate(targetUrl);
                        } else {
                            window.location.href = targetUrl;
                        }
                    },
                    moveDown() {
                        const len = this.filteredItems.length;
                        if (len === 0) return;
                        this.open = true;
                        this.activeIndex = (this.activeIndex + 1) % len;
                    },
                    moveUp() {
                        const len = this.filteredItems.length;
                        if (len === 0) return;
                        this.open = true;
                        this.activeIndex = (this.activeIndex - 1 + len) % len;
                    },
                    selectActive() {
                        const item = this.filteredItems[this.activeIndex] || this.filteredItems[0];
                        if (item) this.navigateTo(item);
                    },
                }"
                x-init="collectMenuItems()"
                x-on:livewire:navigated.window="open = false; eventModalOpen = false; query = ''; activeIndex = 0; collectMenuItems()"
                x-on:click.outside="open = false"
            >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400"></i>
                </div>
                <input
                    type="text"
                    x-ref="searchInput"
                    x-model="query"
                    x-on:focus="collectMenuItems(); open = true"
                    x-on:input="collectMenuItems(); open = true; activeIndex = 0; $nextTick(() => { if (window.lucide) window.lucide.createIcons(); })"
                    x-on:keydown.arrow-down.prevent="moveDown()"
                    x-on:keydown.arrow-up.prevent="moveUp()"
                    x-on:keydown.enter.prevent="selectActive()"
                    x-on:keydown.escape.prevent="open = false"
                    placeholder="Cari menu atau sub menu..."
                    autocomplete="off"
                    class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"
                    aria-label="Pencarian menu admin"
                >
                <button
                    type="button"
                    x-show="query.length > 0"
                    x-cloak
                    style="display: none;"
                    x-on:click="query = ''; activeIndex = 0; open = true; $nextTick(() => $refs.searchInput.focus())"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                    aria-label="Bersihkan pencarian"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>

                <div
                    x-show="open && query.trim().length > 0"
                    x-cloak
                    style="display: none;"
                    class="absolute left-0 right-0 mt-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl overflow-hidden z-50"
                    role="listbox"
                    aria-label="Hasil pencarian menu"
                >
                    <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700/70">
                        <template x-for="(item, idx) in filteredItems" :key="item.key + '-' + idx">
                            <button
                                type="button"
                                x-on:mouseenter="activeIndex = idx"
                                x-on:click="navigateTo(item)"
                                :class="[
                                    activeIndex === idx ? 'bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60',
                                    item.isSubMenu ? 'pl-9 pr-4 py-2' : 'px-4 py-2.5'
                                ]"
                                class="w-full flex items-center justify-between gap-3 text-left transition-colors cursor-pointer"
                                role="option"
                            >
                                <div class="flex items-center gap-2.5 min-w-0"
                                    :class="item.isSubMenu ? 'border-l-2 border-slate-200 dark:border-slate-600 pl-3' : ''">
                                    <span class="flex items-center justify-center flex-shrink-0 opacity-85" x-html="item.iconHtml"></span>
                                    <span class="text-sm truncate" :class="item.isSubMenu ? 'font-medium' : 'font-semibold'" x-text="item.label"></span>
                                </div>
                                <span x-show="item.requiresEvent" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 flex-shrink-0">
                                    Pilih Event
                                </span>
                            </button>
                        </template>

                        <div x-show="filteredItems.length === 0" class="px-4 py-4 text-center text-xs text-slate-500 dark:text-slate-400">
                            Menu "<span class="font-semibold" x-text="query"></span>" tidak ditemukan.
                        </div>
                    </div>
                </div>

                <!-- Event Picker Modal for Event-Scoped Sub Menus -->
                <template x-teleport="body">
                    <div
                        x-show="eventModalOpen"
                        x-cloak
                        style="display: none;"
                        x-on:keydown.escape.window="if (eventModalOpen) closeEventPicker()"
                        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Pilih Event"
                    >
                        <div class="fixed inset-0" x-on:click="closeEventPicker()"></div>

                        <div class="relative z-10 w-full max-w-lg bg-white dark:bg-slate-800 rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                                <div>
                                    <h3 class="text-base font-bold text-slate-800 dark:text-white" x-text="'Pilih Event — ' + eventModalTitle">Pilih Event</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pilih event untuk membuka halaman tujuan secara langsung.</p>
                                </div>
                                <button type="button" x-on:click="closeEventPicker()" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-400 transition-colors" aria-label="Tutup">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <div class="p-5 space-y-4">
                                <input
                                    type="text"
                                    x-ref="eventModalInput"
                                    x-model="eventSearchQuery"
                                    x-on:input="scheduleFetchEvents()"
                                    placeholder="Cari nama event..."
                                    autocomplete="off"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                >

                                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700 rounded-2xl border border-slate-100 dark:border-slate-700">
                                    <div x-show="eventSearchLoading" class="px-4 py-6 text-center text-xs text-slate-500">
                                        Memuat daftar event...
                                    </div>

                                    <template x-if="!eventSearchLoading">
                                        <div>
                                            <template x-for="ev in eventSearchResults" :key="ev.uid">
                                                <button
                                                    type="button"
                                                    x-on:click="goToEventSubMenu(ev)"
                                                    class="w-full px-4 py-3 flex items-center justify-between gap-3 text-left hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors cursor-pointer"
                                                >
                                                    <div class="min-w-0">
                                                        <div class="text-sm font-bold text-slate-800 dark:text-white truncate" x-text="ev.event"></div>
                                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="ev.tanggal || '-'"></div>
                                                    </div>
                                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full flex-shrink-0"
                                                        :class="ev.status === 'active' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'"
                                                        x-text="ev.status || 'draft'"></span>
                                                </button>
                                            </template>

                                            <div x-show="eventSearchResults.length === 0" class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                                Tidak ada event yang sesuai.
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            <button class="relative p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition-all duration-200" aria-label="Notifikasi">
                <i data-lucide="bell" class="w-5 h-5"></i>
                <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white dark:ring-slate-800"></span>
            </button>
            <button id="themeToggle" onclick="toggleTheme()" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition-all duration-200" aria-label="Toggle tema">
                <i data-lucide="sun" id="iconSun" class="w-5 h-5 hidden"></i>
                <i data-lucide="moon" id="iconMoon" class="w-5 h-5"></i>
            </button>

            <!-- Profile Avatar with Dropdown -->
            <div class="relative ml-1">
                <button id="profileBtn" onclick="toggleProfileDropdown()" class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all duration-200" aria-label="Profil pengguna">
                    <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center text-white font-semibold text-sm flex-shrink-0 ring-2 ring-indigo-200 dark:ring-indigo-800">
                        {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                    </div>
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200 hidden md:inline">{{ auth()->user()->name ?? 'Admin' }}</span>
                    <i data-lucide="chevron-down" id="chevronProfile" class="w-4 h-4 text-slate-400 hidden md:block transition-transform duration-200"></i>
                </button>
                <!-- Dropdown Menu -->
                <div id="profileDropdown" class="dropdown-profile absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg py-1 z-50">
                    <a href="#" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        <i data-lucide="user" class="w-4 h-4"></i> Profil Saya
                    </a>
                    <a href="#" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        <i data-lucide="settings" class="w-4 h-4"></i> Pengaturan
                    </a>
                    <hr class="border-slate-200 dark:border-slate-700 my-1">
                    <form action="{{ route('logout') }}" method="post" class="m-0">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 transition-colors text-left">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

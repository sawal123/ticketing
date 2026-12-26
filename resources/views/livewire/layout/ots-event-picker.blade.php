<div>
    <div id="ots-select-event-modal"
        style="display: none;"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ots-select-event-modal-title"
        class="fixed inset-0 z-[100] items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="absolute inset-0" onclick="window.closeOtsEventModal && window.closeOtsEventModal()"></div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl w-full max-w-md relative z-10 border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 flex-shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                        </svg>
                    </div>
                    <h3 id="ots-select-event-modal-title" class="text-base font-bold text-slate-800 dark:text-white">
                        Pilih Event - Jual Tiket OTS
                    </h3>
                </div>
                <button type="button" onclick="window.closeOtsEventModal && window.closeOtsEventModal()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors"
                    aria-label="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6 overflow-y-auto space-y-3 custom-scrollbar">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest">Pilih Event Aktif untuk Penjualan OTS</p>
                <div class="grid gap-3">
                    @forelse($otsActiveEvents as $event)
                        <a href="{{ route('dashboard.jual-tiket-ots', $event->uid) }}"
                           wire:navigate
                           onclick="window.selectOtsEventCard && window.selectOtsEventCard(this)"
                           class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-100 dark:border-slate-800 hover:border-indigo-500 dark:hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-all duration-200 group">
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="w-12 h-12 rounded-xl overflow-hidden flex-shrink-0 ring-2 ring-slate-100 dark:ring-slate-800 group-hover:ring-indigo-100 dark:group-hover:ring-indigo-900/50 bg-indigo-50 dark:bg-indigo-900/40 flex items-center justify-center transition-all">
                                    <img src="{{ asset('storage/cover/' . $event->cover) }}" class="w-full h-full object-cover" alt="{{ $event->event }}"
                                        onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.classList.remove('hidden'); }">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-indigo-600 dark:text-indigo-400 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>
                                    </svg>
                                </div>
                                <div class="text-left min-w-0">
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors truncate">{{ $event->event }}</h4>
                                    <p class="ots-card-subtitle text-[10px] text-slate-500 uppercase tracking-wider">Buka Halaman Jual Tiket OTS</p>
                                </div>
                            </div>
                            <span class="ots-card-arrow text-slate-300 group-hover:text-indigo-500 group-hover:translate-x-1 transition-all flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                                </svg>
                            </span>
                            <span class="ots-card-spinner hidden w-4 h-4 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin flex-shrink-0" aria-hidden="true"></span>
                        </a>
                    @empty
                        <div class="text-center py-8">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada event aktif saat ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            window.openOtsEventModal = function () {
                var modal = document.getElementById('ots-select-event-modal');
                if (!modal) return;
                modal.style.display = 'flex';
            };
            window.closeOtsEventModal = function () {
                var modal = document.getElementById('ots-select-event-modal');
                if (!modal) return;
                modal.style.display = 'none';
                modal.querySelectorAll('.ots-card-spinner').forEach(function (el) {
                    el.classList.add('hidden');
                });
                modal.querySelectorAll('.ots-card-arrow').forEach(function (el) {
                    el.classList.remove('hidden');
                });
                modal.querySelectorAll('.ots-card-subtitle').forEach(function (el) {
                    el.textContent = 'Buka Halaman Jual Tiket OTS';
                });
            };
            window.selectOtsEventCard = function (anchor) {
                if (!anchor) return;
                var subtitle = anchor.querySelector('.ots-card-subtitle');
                var arrow = anchor.querySelector('.ots-card-arrow');
                var spinner = anchor.querySelector('.ots-card-spinner');
                if (subtitle) subtitle.textContent = 'Membuka halaman...';
                if (arrow) arrow.classList.add('hidden');
                if (spinner) spinner.classList.remove('hidden');
                setTimeout(function () {
                    if (window.closeOtsEventModal) window.closeOtsEventModal();
                }, 120);
            };

            if (!window.__gotikOtsModalBound) {
                window.__gotikOtsModalBound = true;
                window.addEventListener('open-modal', function (e) {
                    var detail = e && e.detail ? (Array.isArray(e.detail) ? e.detail[0] : e.detail) : null;
                    if (detail && detail.name === 'ots-select-event-modal') {
                        window.openOtsEventModal();
                    }
                });
                window.addEventListener('close-modal', function (e) {
                    var detail = e && e.detail ? (Array.isArray(e.detail) ? e.detail[0] : e.detail) : null;
                    if (detail && detail.name === 'ots-select-event-modal') {
                        window.closeOtsEventModal();
                    }
                });
                window.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        window.closeOtsEventModal();
                    }
                });
                document.addEventListener('livewire:navigated', function () {
                    window.closeOtsEventModal();
                });
            }
        })();
    </script>
</div>

<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Manajemen Event</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar semua event yang terdaftar di platform.</p>
    </div>

    @if (session()->has('message'))
        <div
            class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-100 dark:bg-emerald-900/20 dark:border-emerald-500/20 flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span class="text-sm font-semibold">{{ session('message') }}</span>
        </div>
    @endif

    <!-- Filter & Search -->
    <x-admin.card padding="p-4" class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="w-full md:w-1/3">
                <x-admin.input wire:model.live.debounce.300ms="search" placeholder="Cari nama event..." icon="search" />
            </div>
            <div class="flex items-center gap-2">
                <x-admin.button variant="secondary" icon="filter" size="sm">
                    Filter
                </x-admin.button>
            </div>
        </div>
    </x-admin.card>

    <x-admin.table title="Daftar Event" :headers="['Gambar', 'Nama Event', 'Tiket Terjual', 'Total Omset', 'Status', 'Aksi']" :count="$events->total()">
        @foreach($events as $event)
            <tr class="table-row-hover transition-colors {{ ! $event->isVisibleOnLanding() ? 'bg-amber-500/5' : '' }}">
                <td class="px-5 py-4 whitespace-nowrap">
                    <img src="{{ asset('storage/cover/' . $event->cover) }}" alt="{{ $event->event }}"
                        class="w-16 h-10 object-cover rounded-lg shadow-sm border border-slate-200 dark:border-slate-700"
                        onerror="this.src='https://placehold.co/400x250?text=No+Image'">
                </td>
                <td class="px-5 py-4">
                    <div class="flex flex-col">
                        <span class="font-bold text-slate-800 dark:text-white">{{ $event->event }}</span>
                        <span
                            class="text-xs text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($event->tanggal)->format('d M Y') }}</span>
                    </div>
                </td>
                <td class="px-5 py-4">
                    <div class="flex flex-col">
                        <span class="font-bold text-emerald-600">{{ number_format($event->total_tiket_terjual ?? 0) }} Tiket</span>
                        <span class="text-[10px] text-slate-400 uppercase font-bold">{{ number_format($event->total_transaksi) }} Transaksi</span>
                    </div>
                </td>
                <td class="px-5 py-4">
                    <span class="text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                        Rp {{ number_format($event->total_omset, 0, ',', '.') }}
                    </span>
                </td>
                <td class="px-5 py-4">
                    @php
                        $statusClasses = [
                            'active' => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700',
                            'pending' => 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700',
                            'close' => 'bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-700',
                        ];
                        $statusClass = $statusClasses[strtolower($event->status)] ?? 'bg-slate-50 dark:bg-slate-700 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-600';
                    @endphp
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $statusClass }}">
                        {{ ucfirst($event->status) }}
                    </span>
                    @if(! $event->isVisibleOnLanding())
                        <span class="mt-1 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-700">
                            Disembunyikan
                        </span>
                    @endif
                </td>
                <td class="px-5 py-4 text-center">
                    <div class="flex items-center justify-center gap-2">
                        @if($event->konfirmasi === null)
                            <x-admin.button type="button" variant="success" size="sm" icon="check-circle"
                                loadingTarget="openConfirmEventModal"
                                wire:click="openConfirmEventModal('{{ $event->uid }}')"
                                title="Konfirmasi Event" />
                        @endif
                        <x-admin.button type="button"
                            wire:key="toggle-landing-{{ $event->uid }}-{{ $event->isVisibleOnLanding() ? '1' : '0' }}"
                            variant="ghost"
                            size="sm"
                            icon="{{ $event->isVisibleOnLanding() ? 'globe' : 'eye-off' }}"
                            wire:click="toggleShowOnLanding('{{ $event->uid }}')"
                            loadingTarget="toggleShowOnLanding('{{ $event->uid }}')"
                            class="{{ $event->isVisibleOnLanding() ? 'text-sky-600 dark:text-sky-400' : 'text-amber-600 dark:text-amber-400' }}"
                            title="{{ $event->isVisibleOnLanding() ? 'Sembunyikan dari Landing' : 'Tampilkan di Landing' }}" />
                        <a href="{{ route('admin.event.detail', $event->uid) }}" wire:navigate title="Informasi Umum">
                            <x-admin.button variant="ghost" size="sm" icon="eye"
                                class="text-slate-600 dark:text-slate-400" />
                        </a>
                        <a href="{{ route('admin.event.detail', $event->uid) }}?activeTab=tiket" wire:navigate
                            title="Manajemen Tiket">
                            <x-admin.button variant="ghost" size="sm" icon="ticket"
                                class="text-emerald-600 dark:text-emerald-400" />
                        </a>
                        <a href="{{ route('admin.event.detail', $event->uid) }}?activeTab=transaksi" wire:navigate
                            title="Daftar Transaksi">
                            <x-admin.button variant="ghost" size="sm" icon="credit-card"
                                class="text-indigo-600 dark:text-indigo-400" />
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot name="pagination">
            {{ $events->links('components.admin.pagination') }}
        </x-slot>
    </x-admin.table>

    <x-admin.modal name="confirm-event-modal" title="Konfirmasi Event" icon="badge-check">
        <div class="space-y-6">
            <div>
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Event berikut akan disetujui dan langsung diaktifkan:
                </p>
                <p class="mt-2 text-base font-bold text-slate-800 dark:text-white">
                    {{ $confirmingEventName ?? '-' }}
                </p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                Pastikan data event, jadwal, dan kategori tiket sudah benar sebelum melanjutkan.
            </div>
            <div class="flex justify-end gap-3">
                <x-admin.button type="button" x-on:click="show = false" variant="secondary">
                    Batal
                </x-admin.button>
                <x-admin.button type="button" wire:click="confirmSelectedEvent" variant="success"
                    wire:loading.attr="disabled" wire:target="confirmSelectedEvent"
                    class="disabled:pointer-events-none disabled:opacity-60">
                    <span wire:loading.remove wire:target="confirmSelectedEvent" class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        Ya, Konfirmasi
                    </span>
                    <span wire:loading.flex wire:target="confirmSelectedEvent" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                        </svg>
                        Memproses...
                    </span>
                </x-admin.button>
            </div>
        </div>
    </x-admin.modal>
</div>

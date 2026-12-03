<div>
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Pengajuan Kerja Sama Event</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola pengajuan Event Organizer dari halaman publik Jual Tiket Kamu.</p>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-700 rounded-xl text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            {{ session('message') }}
        </div>
    @endif

    <div class="space-y-4">
        <x-admin.card padding="p-4">
            <div class="flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1">
                    <x-admin.input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari organizer, PIC, email, atau nama event..."
                        icon="search"
                    />
                </div>
                <select wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                    <option value="all">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="contacted">Sudah Dihubungi</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
        </x-admin.card>

        <x-admin.table title="Daftar Pengajuan" :headers="['Organizer & PIC', 'Rencana Event', 'Kontak', 'Status', 'Aksi']" :count="$applications->total()">
            @forelse ($applications as $app)
                @php
                    $badge = match ($app->status) {
                        'approved' => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700',
                        'contacted' => 'bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-400 border-sky-200 dark:border-sky-700',
                        'rejected' => 'bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-700',
                        default => 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700',
                    };
                @endphp
                <tr class="table-row-hover transition-colors">
                    <td class="px-5 py-4">
                        <div class="font-bold text-slate-800 dark:text-white">{{ $app->organizer_name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">PIC: {{ $app->pic_name }}</div>
                        <div class="text-xs text-slate-400">{{ $app->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <div class="font-semibold text-slate-800 dark:text-white">{{ $app->event_name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $app->event_category }} · {{ $app->city }}
                            @if ($app->event_date)
                                · {{ $app->event_date->format('d M Y') }}
                            @endif
                        </div>
                        @if ($app->estimated_tickets)
                            <div class="text-xs text-indigo-600 dark:text-indigo-400">Est. {{ number_format($app->estimated_tickets) }} tiket</div>
                        @endif
                        @if ($app->notes)
                            <div class="text-xs text-slate-400 mt-1 line-clamp-2">{{ $app->notes }}</div>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-xs">
                        <div class="text-slate-700 dark:text-slate-200">{{ $app->email }}</div>
                        <div class="text-slate-500 dark:text-slate-400">{{ $app->phone }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badge }}">
                            {{ ucfirst($app->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ $app->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700">
                                WhatsApp
                            </a>
                            @if ($app->status === 'pending')
                                <x-admin.button type="button" size="sm" variant="secondary"
                                    wire:click="markContacted('{{ $app->uid }}')"
                                    loadingTarget="markContacted('{{ $app->uid }}')">
                                    Dihubungi
                                </x-admin.button>
                            @endif
                            @if (in_array($app->status, ['pending', 'contacted'], true))
                                <x-admin.button type="button" size="sm" variant="success"
                                    wire:click="approve('{{ $app->uid }}')"
                                    loadingTarget="approve('{{ $app->uid }}')">
                                    Setujui &amp; Aktifkan EO
                                </x-admin.button>
                                <x-admin.button type="button" size="sm" variant="danger"
                                    wire:click="openRejectModal('{{ $app->uid }}')">
                                    Tolak
                                </x-admin.button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                        Belum ada pengajuan kerja sama event.
                    </td>
                </tr>
            @endforelse

            <x-slot name="pagination">
                {{ $applications->links('components.admin.pagination') }}
            </x-slot>
        </x-admin.table>
    </div>

    <x-admin.modal name="reject-application-modal" title="Tolak Pengajuan Kerja Sama" icon="x-circle">
        <form wire:submit="reject" class="space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Alasan / Catatan (Opsional)</label>
                <textarea wire:model="adminNotes" rows="3"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200"
                    placeholder="Tulis catatan penolakan..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <x-admin.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', { name: 'reject-application-modal' })">
                    Batal
                </x-admin.button>
                <x-admin.button type="submit" variant="danger" loadingTarget="reject">
                    Tolak Pengajuan
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</div>

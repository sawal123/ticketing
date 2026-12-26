<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Monitoring Queue Email &amp; Health Check</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pantau kesehatan sistem, status scheduler, antrean pengiriman email, dan failed jobs secara real-time.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.button wire:click="runQueueOnce" wire:loading.attr="disabled" variant="primary" icon="play">
                <span wire:loading.remove wire:target="runQueueOnce">Proses Queue Sekarang</span>
                <span wire:loading wire:target="runQueueOnce">Memproses...</span>
            </x-admin.button>
            <x-admin.button wire:click="refreshReport" wire:loading.attr="disabled" variant="secondary" icon="refresh-cw">
                Muat Ulang Status
            </x-admin.button>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-700 rounded-xl text-emerald-700 dark:text-emerald-400 flex items-center gap-2 text-sm font-medium">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('message') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-4 bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-700 rounded-xl text-rose-700 dark:text-rose-400 flex items-center gap-2 text-sm font-medium">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @php
        $overall = $report['overall_status'] ?? 'warning';
        $queue = $report['queue'] ?? [];
        $checks = $report['checks'] ?? [];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.card title="Status Keseluruhan" icon="activity" iconColor="{{ $overall === 'ok' ? 'emerald' : ($overall === 'error' ? 'rose' : 'amber') }}">
            <div class="text-xl font-bold uppercase {{ $overall === 'ok' ? 'text-emerald-600' : ($overall === 'error' ? 'text-rose-600' : 'text-amber-600') }}">
                {{ $overall === 'ok' ? 'Sehat' : ($overall === 'error' ? 'Bermasalah' : 'Perlu Perhatian') }}
            </div>
            <p class="text-xs text-slate-500 mt-1">Dicek: {{ $report['checked_at'] ?? '-' }}</p>
        </x-admin.card>

        <x-admin.card title="Antrean Pending" icon="clock" iconColor="indigo">
            <div class="text-2xl font-bold text-slate-800 dark:text-white">{{ (int) ($queue['pending_count'] ?? 0) }}</div>
            <p class="text-xs text-slate-500 mt-1">
                Email tertunda: {{ (int) ($queue['pending_email_count'] ?? 0) }} &bull; Driver: {{ $queue['connection'] ?? '-' }}
            </p>
        </x-admin.card>

        <x-admin.card title="Job Gagal" icon="alert-triangle" iconColor="rose">
            <div class="text-2xl font-bold {{ ((int) ($queue['failed_count'] ?? 0)) > 0 ? 'text-rose-600' : 'text-slate-800 dark:text-white' }}">
                {{ (int) ($queue['failed_count'] ?? 0) }}
            </div>
            <p class="text-xs text-slate-500 mt-1">Failed jobs tercatat di tabel `failed_jobs`</p>
        </x-admin.card>

        <x-admin.card title="Usia Antrean Tertua" icon="timer" iconColor="amber">
            <div class="text-2xl font-bold text-slate-800 dark:text-white">
                {{ ($queue['oldest_age_minutes'] ?? null) !== null ? $queue['oldest_age_minutes'].' mnt' : '-' }}
            </div>
            <p class="text-xs text-slate-500 mt-1">Waktu tunggu job paling lama</p>
        </x-admin.card>
    </div>

    <x-admin.card title="Pemeriksaan Kesehatan Sistem" icon="shield-check">
        <div class="divide-y divide-slate-100 dark:divide-slate-700">
            @foreach ($checks as $check)
                @php
                    $statusColor = match ($check['status'] ?? 'warning') {
                        'ok' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                        'error' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                        default => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                    };
                @endphp
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold text-sm text-slate-800 dark:text-white">{{ $check['label'] }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $check['message'] }}</div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold uppercase w-fit {{ $statusColor }}">
                        {{ strtoupper((string) $check['status']) }}
                    </span>
                </div>
            @endforeach
        </div>
    </x-admin.card>

    <x-admin.card title="Antrean Pending Saat Ini" icon="mail">
        @if (empty($queue['pending_jobs']))
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada job yang menunggu di antrean.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-400 border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="py-2 pr-4">Job</th>
                            <th class="py-2 pr-4">Queue</th>
                            <th class="py-2 pr-4">Attempts</th>
                            <th class="py-2">Dibuat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach ($queue['pending_jobs'] as $job)
                            <tr>
                                <td class="py-2.5 pr-4 font-medium text-slate-800 dark:text-white">
                                    {{ $job['name'] }}
                                    @if ($job['is_email'])
                                        <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold rounded bg-indigo-100 text-indigo-700">EMAIL</span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-4 text-slate-500">{{ $job['queue'] }}</td>
                                <td class="py-2.5 pr-4">{{ $job['attempts'] }}</td>
                                <td class="py-2.5 text-slate-500">{{ $job['created_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Failed Jobs (Email / Antrean Gagal)" icon="alert-octagon">
        <div class="mb-4 flex flex-wrap gap-2">
            <x-admin.button wire:click="retryAllFailedJobs" wire:loading.attr="disabled" size="sm" variant="secondary" icon="rotate-cw">
                Retry Semua
            </x-admin.button>
            <x-admin.button type="button" x-on:click="$dispatch('open-modal', { name: 'flush-failed-jobs-modal' })" size="sm" variant="ghost" icon="trash-2">
                Bersihkan Daftar
            </x-admin.button>
        </div>

        @if (empty($queue['failed_jobs']))
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada failed job tercatat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-400 border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="py-2 pr-4">Job</th>
                            <th class="py-2 pr-4">Error Ringkas</th>
                            <th class="py-2 pr-4">Waktu Gagal</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach ($queue['failed_jobs'] as $failed)
                            <tr>
                                <td class="py-2.5 pr-4 font-semibold text-slate-800 dark:text-white">{{ $failed['name'] }}</td>
                                <td class="py-2.5 pr-4 text-xs text-rose-600 dark:text-rose-400 max-w-md break-all">{{ $failed['exception'] }}</td>
                                <td class="py-2.5 pr-4 text-xs text-slate-500">{{ $failed['failed_at'] }}</td>
                                <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                                    <x-admin.button wire:click="retryFailedJob('{{ $failed['uuid'] }}')" size="sm" variant="secondary">
                                        Retry
                                    </x-admin.button>
                                    <x-admin.button wire:click="deleteFailedJob('{{ $failed['uuid'] }}')" size="sm" variant="ghost">
                                        Hapus
                                    </x-admin.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    <x-admin.modal-delete
        name="flush-failed-jobs-modal"
        title="Bersihkan Daftar Failed Jobs?"
        message="Seluruh catatan job gagal di tabel failed_jobs akan dihapus permanen.">
        <x-admin.button
            type="button"
            wire:click="flushFailedJobs"
            loadingTarget="flushFailedJobs"
            variant="primary"
            class="w-full !bg-rose-600 hover:!bg-rose-700 !py-3 shadow-lg shadow-rose-200 dark:shadow-none"
            icon="trash-2">
            Ya, Bersihkan Daftar
        </x-admin.button>
    </x-admin.modal-delete>
</div>

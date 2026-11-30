<!DOCTYPE html>
<html lang="id" x-data="{ darkMode: localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches) }"
    x-bind:class="{ 'dark': darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Partner - {{ $partner->name }} | Gotik</title>
    <meta name="robots" content="noindex, nofollow">

    <!-- Tailwind CSS (Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Admin CSS for custom components -->
    <link rel="stylesheet" href="{{ asset('admin_assets/css/admin.css') }}">

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 min-h-screen flex flex-col antialiased transition-colors duration-200">

    <!-- Top Navigation Bar -->
    <header class="bg-white/80 dark:bg-slate-800/80 backdrop-blur border-b border-slate-200 dark:border-slate-700 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                    <i data-lucide="award" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-bold tracking-wider uppercase text-indigo-600 dark:text-indigo-400 block">Gotik Partner</span>
                    <span class="text-sm font-semibold text-slate-800 dark:text-white leading-none">Portal Komisi & Referral</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- Theme Toggle Button -->
                <button type="button"
                    x-on:click="darkMode = !darkMode; localStorage.setItem('theme', darkMode ? 'dark' : 'light')"
                    class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/60 text-slate-500 dark:text-slate-400 transition"
                    title="Ganti Tema">
                    <template x-if="!darkMode">
                        <i data-lucide="moon" class="w-4 h-4"></i>
                    </template>
                    <template x-if="darkMode">
                        <i data-lucide="sun" class="w-4 h-4"></i>
                    </template>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">

        <!-- Partner Banner / Hero Card -->
        <div class="bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white backdrop-blur">
                            Kode: {{ $partner->referensi }}
                        </span>
                        @if ($partner->status === 'active')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                Partner Aktif
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                Partner Nonaktif
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        {{ $partner->name }}
                    </h1>
                    <p class="text-slate-300 text-sm max-w-xl">
                        Event Target: <strong class="text-white">{{ $event->event ?? 'Semua Event (Global)' }}</strong>
                        @if ($partner->hasActiveCommission())
                            • Komisi Anda:
                            <span class="text-emerald-300 font-semibold">
                                {{ $partner->commission_type === 'persen' ? $partner->commission_value . '% dari Subtotal' : 'Rp ' . number_format($partner->commission_value, 0, ',', '.') . ' / tiket' }}
                            </span>
                        @endif
                    </p>
                </div>

                <!-- Rekening Box -->
                <div class="bg-white/10 backdrop-blur rounded-2xl p-4 border border-white/10 text-xs min-w-[240px]">
                    <div class="text-slate-300 uppercase tracking-wider font-semibold text-[10px] mb-1">Rekening Tujuan Pencairan</div>
                    <div class="font-bold text-sm text-white">{{ $partner->bank_name ?: 'Belum diatur' }}</div>
                    <div class="font-mono text-slate-200 mt-0.5">{{ $partner->bank_account_number ?: '-' }}</div>
                    <div class="text-[11px] text-slate-300 mt-0.5">a.n {{ $partner->bank_account_name ?: '-' }}</div>
                </div>
            </div>

            <!-- Referral Link Box -->
            @if ($referralUrl)
                <div x-data="{ copied: false }" class="mt-6 pt-6 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1">Link Referral Tiket Anda</label>
                        <div class="bg-black/30 rounded-xl px-3.5 py-2 text-xs font-mono text-indigo-200 truncate select-all border border-white/10">
                            {{ $referralUrl }}
                        </div>
                    </div>
                    <button type="button"
                        x-on:click="navigator.clipboard.writeText('{{ $referralUrl }}'); copied = true; setTimeout(() => copied = false, 2500)"
                        class="px-4 py-2.5 rounded-xl bg-white text-indigo-900 font-bold text-xs hover:bg-slate-100 transition shadow flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                        <i data-lucide="copy" class="w-4 h-4"></i>
                        <span x-text="copied ? 'Tersalin ke Clipboard!' : 'Salin Link Promosi'">Salin Link Promosi</span>
                    </button>
                </div>
            @endif
        </div>

        <!-- Metric Stats Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Tiket Terjual</div>
                <div class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white mt-1">
                    {{ number_format($stats['total_tickets']) }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Dari link Anda</div>
            </div>

            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Transaksi</div>
                <div class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white mt-1">
                    {{ number_format($stats['total_transactions']) }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Berhasil (Paid)</div>
            </div>

            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm col-span-2 sm:col-span-1">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Omzet Penjualan</div>
                <div class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white mt-1">
                    Rp {{ number_format($stats['total_omzet'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Gross Revenue</div>
            </div>

            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm col-span-2 sm:col-span-1">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Komisi</div>
                <div class="text-xl sm:text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">
                    Rp {{ number_format($stats['total_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Akumulasi</div>
            </div>

            <div class="bg-emerald-50/70 dark:bg-emerald-950/20 p-4 rounded-2xl border border-emerald-200 dark:border-emerald-800/40 shadow-sm col-span-1 sm:col-span-1">
                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Sudah Ditransfer</div>
                <div class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-300 mt-1">
                    Rp {{ number_format($stats['paid_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-emerald-600/80 dark:text-emerald-400/80 mt-0.5">Lunas (Paid)</div>
            </div>

            <div class="bg-amber-50/70 dark:bg-amber-950/20 p-4 rounded-2xl border border-amber-200 dark:border-amber-800/40 shadow-sm col-span-1 sm:col-span-1">
                <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider">Menunggu Payout</div>
                <div class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-300 mt-1">
                    Rp {{ number_format($stats['unpaid_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-amber-600/80 dark:text-amber-400/80 mt-0.5">Proses Penyelenggara</div>
            </div>
        </div>

        <!-- Transaction History Table Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-white">Riwayat Transaksi & Komisi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Daftar transaksi pembeli yang menggunakan kode referral Anda.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-400 text-[10px] uppercase tracking-wider border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="py-3 px-4">Invoice & Waktu</th>
                            <th class="py-3 px-4">Event</th>
                            <th class="py-3 px-4 text-center">Jumlah Tiket</th>
                            <th class="py-3 px-4 text-right">Nilai Transaksi</th>
                            <th class="py-3 px-4 text-right">Komisi Anda</th>
                            <th class="py-3 px-4 text-center">Status Pencairan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @forelse ($transactions as $cart)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/20 transition">
                                <td class="py-3 px-4">
                                    <div class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $cart->invoice }}</div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ $cart->paid_at ? $cart->paid_at->format('d M Y, H:i') : ($cart->created_at?->format('d M Y, H:i') ?? '-') }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-700 dark:text-slate-300">
                                        {{ $cart->event->event ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-slate-800 dark:text-slate-200">
                                    {{ $cart->hargaCarts->sum('quantity') }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">
                                        Rp {{ number_format($cart->gross_amount, 0, ',', '.') }}
                                    </div>
                                    @if ($cart->partner_discount_amount > 0)
                                        <div class="text-[10px] text-amber-600">
                                            Diskon -Rp {{ number_format($cart->partner_discount_amount, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                    Rp {{ number_format($cart->partner_commission_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($cart->partner_commission_settled)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            <i data-lucide="check-circle" class="w-3 h-3"></i>
                                            <span>Lunas</span>
                                        </span>
                                        @if ($cart->partner_commission_settled_at)
                                            <div class="text-[9px] text-slate-400 mt-0.5">{{ $cart->partner_commission_settled_at->format('d M Y') }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            <i data-lucide="clock" class="w-3 h-3"></i>
                                            <span>Menunggu Transfer</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                                    <div>Belum ada transaksi referral yang tercatat.</div>
                                    <p class="text-[11px] mt-1 text-slate-500">Bagikan link promosi Anda untuk mulai mengumpulkan komisi.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-700">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 dark:border-slate-800 py-6 text-center text-xs text-slate-400">
        <p>© {{ date('Y') }} Gotik Ticketing Platform. Halaman Portal Partner Resmi.</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>

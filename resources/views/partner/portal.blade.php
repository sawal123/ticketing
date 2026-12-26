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

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Admin CSS for custom components -->
    <link rel="stylesheet" href="{{ asset('admin_assets/css/admin.css') }}">

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }

        .partner-portal-brand-badge {
            background: linear-gradient(135deg, #4f46e5 0%, #8b5cf6 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px -4px rgba(79, 70, 229, 0.35);
        }

        .partner-portal-theme-btn {
            background-color: #ffffff;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .partner-portal-theme-btn:hover {
            background-color: #f1f5f9;
            color: #1e293b;
        }
        html.dark .partner-portal-theme-btn {
            background-color: rgba(30, 41, 59, 0.9);
            color: #cbd5e1;
            border-color: #334155;
        }
        html.dark .partner-portal-theme-btn:hover {
            background-color: rgba(51, 65, 85, 0.7);
            color: #f8fafc;
        }

        .partner-portal-hero {
            background: linear-gradient(135deg, #312e81 0%, #3730a3 52%, #0f172a 100%);
            color: #ffffff;
        }
        .partner-portal-hero-glow {
            right: -2.5rem;
            bottom: -2.5rem;
            background: radial-gradient(circle, rgba(129, 140, 248, 0.35) 0%, rgba(99, 102, 241, 0) 70%);
            filter: blur(28px);
        }
        .partner-portal-code-badge {
            background-color: rgba(255, 255, 255, 0.18);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(8px);
        }
        .partner-portal-status-active {
            background-color: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.38);
        }
        .partner-portal-status-inactive {
            background-color: rgba(244, 63, 94, 0.2);
            color: #fda4af;
            border: 1px solid rgba(244, 63, 94, 0.38);
        }
        .partner-portal-bank-box {
            min-width: 240px;
            background-color: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(8px);
        }
        .partner-portal-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.16);
        }
        .partner-portal-link-box {
            background-color: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 0.625rem 0.875rem;
            color: #c7d2fe;
        }
        .partner-portal-copy-btn {
            background-color: #ffffff;
            color: #312e81;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.45);
        }
        .partner-portal-copy-btn:hover {
            background-color: #eef2ff;
            color: #1e1b4b;
        }

        .partner-portal-stat-paid {
            background-color: rgba(236, 253, 245, 0.85);
            border-color: #a7f3d0;
        }
        html.dark .partner-portal-stat-paid {
            background-color: rgba(6, 78, 59, 0.28);
            border-color: rgba(6, 95, 70, 0.6);
        }
        .partner-portal-stat-unpaid {
            background-color: rgba(255, 251, 235, 0.9);
            border-color: #fde68a;
        }
        html.dark .partner-portal-stat-unpaid {
            background-color: rgba(120, 53, 15, 0.28);
            border-color: rgba(146, 64, 14, 0.6);
        }

        .partner-portal-table-head {
            background-color: #f8fafc;
        }
        html.dark .partner-portal-table-head {
            background-color: rgba(30, 41, 59, 0.65);
        }
        .partner-portal-table-body > tr + tr {
            border-top: 1px solid #f1f5f9;
        }
        html.dark .partner-portal-table-body > tr + tr {
            border-top-color: rgba(51, 65, 85, 0.65);
        }
        .partner-portal-table-body > tr:hover {
            background-color: rgba(248, 250, 252, 0.85);
        }
        html.dark .partner-portal-table-body > tr:hover {
            background-color: rgba(51, 65, 85, 0.28);
        }

        @media (min-width: 640px) {
            .partner-portal-hero-title {
                font-size: 1.875rem;
                line-height: 2.25rem;
            }
            .partner-portal-stat-value {
                font-size: 1.5rem;
                line-height: 2rem;
            }
            .partner-portal-stat-span {
                grid-column: span 1 / span 1;
            }
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 min-h-screen flex flex-col antialiased transition-colors duration-200">

    <!-- Top Navigation Bar -->
    <header class="bg-white/80 dark:bg-slate-800/80 backdrop-blur border-b border-slate-200 dark:border-slate-700 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="partner-portal-brand-badge h-9 w-9 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="6"></circle>
                        <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path>
                    </svg>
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
                    class="partner-portal-theme-btn p-2 rounded-xl transition cursor-pointer flex items-center justify-center"
                    aria-label="Ganti Tema"
                    title="Ganti Tema">
                    <svg x-show="!darkMode" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2"></path>
                        <path d="M12 20v2"></path>
                        <path d="m4.93 4.93 1.41 1.41"></path>
                        <path d="m17.66 17.66 1.41 1.41"></path>
                        <path d="M2 12h2"></path>
                        <path d="M20 12h2"></path>
                        <path d="m6.34 17.66-1.41 1.41"></path>
                        <path d="m19.07 4.93-1.41 1.41"></path>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 flex flex-col gap-6">

        <!-- Partner Banner / Hero Card -->
        <div class="partner-portal-hero rounded-3xl p-6 sm:p-8 shadow-xl relative overflow-hidden">
            <div class="partner-portal-hero-glow absolute w-64 h-64 rounded-full pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="partner-portal-code-badge px-2.5 py-0.5 rounded-full text-xs font-bold">
                            Kode: {{ $partner->referensi }}
                        </span>
                        @if ($partner->status === 'active')
                            <span class="partner-portal-status-active px-2.5 py-0.5 rounded-full text-xs font-bold">
                                Partner Aktif
                            </span>
                        @else
                            <span class="partner-portal-status-inactive px-2.5 py-0.5 rounded-full text-xs font-bold">
                                Partner Nonaktif
                            </span>
                        @endif
                    </div>

                    <h1 class="partner-portal-hero-title text-2xl font-extrabold tracking-tight text-white">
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
                <div class="partner-portal-bank-box rounded-2xl p-4 text-xs">
                    <div class="text-slate-300 uppercase tracking-wider font-semibold text-[10px] mb-1">Rekening Tujuan Pencairan</div>
                    <div class="font-bold text-sm text-white">{{ $partner->bank_name ?: 'Belum diatur' }}</div>
                    <div class="font-mono text-slate-200 mt-0.5">{{ $partner->bank_account_number ?: '-' }}</div>
                    <div class="text-[11px] text-slate-300 mt-0.5">a.n {{ $partner->bank_account_name ?: '-' }}</div>
                </div>
            </div>

            <!-- Referral Link Box -->
            @if ($referralUrl)
                <div x-data="{
                    copied: false,
                    copyLink() {
                        const text = @js($referralUrl);
                        if (navigator.clipboard && window.isSecureContext) {
                            navigator.clipboard.writeText(text);
                        } else {
                            const el = document.createElement('textarea');
                            el.value = text;
                            el.style.position = 'fixed';
                            el.style.opacity = '0';
                            document.body.appendChild(el);
                            el.select();
                            document.execCommand('copy');
                            document.body.removeChild(el);
                        }
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2500);
                    }
                }" class="partner-portal-divider mt-6 pt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1">Link Referral Tiket Anda</label>
                        <div class="partner-portal-link-box rounded-xl text-xs font-mono truncate select-all">
                            {{ $referralUrl }}
                        </div>
                    </div>
                    <button type="button"
                        x-on:click="copyLink()"
                        class="partner-portal-copy-btn px-4 py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                        <svg x-show="!copied" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                            <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                        </svg>
                        <svg x-show="copied" x-cloak class="w-4 h-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span x-text="copied ? 'Tersalin ke Clipboard!' : 'Salin Link Promosi'">Salin Link Promosi</span>
                    </button>
                </div>
            @endif
        </div>

        <!-- Metric Stats Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Tiket Terjual</div>
                <div class="partner-portal-stat-value text-xl font-black text-slate-800 dark:text-white mt-1">
                    {{ number_format($stats['total_tickets']) }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Dari link Anda</div>
            </div>

            <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Transaksi</div>
                <div class="partner-portal-stat-value text-xl font-black text-slate-800 dark:text-white mt-1">
                    {{ number_format($stats['total_transactions']) }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Berhasil (Paid)</div>
            </div>

            <div class="partner-portal-stat-span bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm col-span-2">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Omzet Penjualan</div>
                <div class="partner-portal-stat-value text-xl font-black text-slate-800 dark:text-white mt-1">
                    Rp {{ number_format($stats['total_omzet'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Gross Revenue</div>
            </div>

            <div class="partner-portal-stat-span bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm col-span-2">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Komisi</div>
                <div class="partner-portal-stat-value text-xl font-black text-indigo-600 dark:text-indigo-400 mt-1">
                    Rp {{ number_format($stats['total_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Akumulasi</div>
            </div>

            <div class="partner-portal-stat-paid p-4 rounded-2xl border shadow-sm col-span-1">
                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Sudah Ditransfer</div>
                <div class="partner-portal-stat-value text-xl font-black text-emerald-600 dark:text-emerald-300 mt-1">
                    Rp {{ number_format($stats['paid_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-0.5 opacity-80">Lunas (Paid)</div>
            </div>

            <div class="partner-portal-stat-unpaid p-4 rounded-2xl border shadow-sm col-span-1">
                <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider">Menunggu Payout</div>
                <div class="partner-portal-stat-value text-xl font-black text-amber-600 dark:text-amber-300 mt-1">
                    Rp {{ number_format($stats['unpaid_commission'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-amber-600 dark:text-amber-400 mt-0.5 opacity-80">Proses Penyelenggara</div>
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
                    <thead class="partner-portal-table-head text-slate-400 text-[10px] uppercase tracking-wider border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="py-3 px-4">Invoice & Waktu</th>
                            <th class="py-3 px-4">Event</th>
                            <th class="py-3 px-4 text-center">Jumlah Tiket</th>
                            <th class="py-3 px-4 text-right">Nilai Transaksi</th>
                            <th class="py-3 px-4 text-right">Komisi Anda</th>
                            <th class="py-3 px-4 text-center">Status Pencairan</th>
                        </tr>
                    </thead>
                    <tbody class="partner-portal-table-body">
                        @forelse ($transactions as $cart)
                            <tr class="transition">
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
                                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                            </svg>
                                            <span>Lunas</span>
                                        </span>
                                        @if ($cart->partner_commission_settled_at)
                                            <div class="text-[9px] text-slate-400 mt-0.5">{{ $cart->partner_commission_settled_at->format('d M Y') }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            <span>Menunggu Transfer</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <svg class="w-8 h-8 mx-auto mb-2 opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
                                        <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
                                    </svg>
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
</body>
</html>

<div>
    <!-- Page Title -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Dashboard Overview</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ringkasan aktivitas dan metrik utama platform Anda.</p>
    </div>

    <!-- Top Metrics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Total Users Card -->
        <x-admin.card icon="users" iconColor="indigo" padding="p-6">
            <div class="flex flex-col">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Total Users</p>
                <div class="flex items-end justify-between" x-data="{
                    init() {
                        new Chart(this.$refs.spark, {
                            type: 'line',
                            data: {
                                labels: ['', '', '', '', '', '', ''],
                                datasets: [{ data: [1, 5, 2, 8, 4, 9, 3], borderColor: '#6366f1' }]
                            },
                            options: sparklineOptions
                        });
                    }
                }">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ number_format($totalUsers) }}</h3>
                    <div class="w-24 h-10">
                        <canvas x-ref="spark"></canvas>
                    </div>
                </div>
            </div>
        </x-admin.card>

        <!-- Total Omset Card -->
        <x-admin.card icon="dollar-sign" iconColor="emerald" padding="p-6">
            <div class="flex flex-col">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Total Omset</p>
                <div class="flex items-end justify-between" x-data="{
                    revenue: @js($revenueTrend),
                    init() {
                        new Chart(this.$refs.spark, {
                            type: 'line',
                            data: {
                                labels: ['', '', '', '', '', '', ''],
                                datasets: [{ data: this.revenue, borderColor: '#10b981' }]
                            },
                            options: sparklineOptions
                        });
                    }
                }">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white">Rp {{ number_format($totalOmset, 0, ',', '.') }}</h3>
                    <div class="w-24 h-10">
                        <canvas x-ref="spark"></canvas>
                    </div>
                </div>
            </div>
        </x-admin.card>

        <!-- Total Transactions Card -->
        <x-admin.card icon="shopping-cart" iconColor="amber" padding="p-6">
            <div class="flex flex-col">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Total Transaction</p>
                <div class="flex items-end justify-between" x-data="{
                    init() {
                        new Chart(this.$refs.spark, {
                            type: 'line',
                            data: {
                                labels: ['', '', '', '', '', '', ''],
                                datasets: [{ data: [10, 15, 8, 20, 12, 25, 18], borderColor: '#f59e0b' }]
                            },
                            options: sparklineOptions
                        });
                    }
                }">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ number_format($totalTransactions) }}</h3>
                    <div class="w-24 h-10">
                        <canvas x-ref="spark"></canvas>
                    </div>
                </div>
            </div>
        </x-admin.card>
    </div>

    <script>
        window.sparklineOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            scales: { x: { display: false }, y: { display: false } },
            elements: { 
                line: { tension: 0.4, borderWidth: 2 },
                point: { radius: 0 }
            }
        };
    </script>

    <!-- Main Trend Chart -->
    <div class="mb-8" x-data="{
        labels: @js($chartLabels),
        revenue: @js($revenueTrend),
        cash: @js($cashTrend),
        nonCash: @js($nonCashTrend),
        init() {
            this.renderChart();
        },
        renderChart() {
            new Chart(this.$refs.mainChart, {
                type: 'line',
                data: {
                    labels: this.labels,
                    datasets: [
                        {
                            label: 'Total Uang (Rp)',
                            data: this.revenue,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Tiket Cash',
                            data: this.cash,
                            borderColor: '#6366f1',
                            backgroundColor: 'transparent',
                            borderWidth: 2,
                            borderDash: [5, 5],
                            tension: 0.4,
                            yAxisID: 'y1'
                        },
                        {
                            label: 'Tiket Non-Cash',
                            data: this.nonCash,
                            borderColor: '#f59e0b',
                            backgroundColor: 'transparent',
                            borderWidth: 2,
                            tension: 0.4,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', align: 'end' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.datasetIndex === 0) {
                                        label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    } else {
                                        label += context.parsed.y + ' Tiket';
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            grid: { drawOnChartArea: false },
                            ticks: {
                                callback: (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value)
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            grid: { color: 'rgba(0,0,0,0.05)' },
                            ticks: {
                                callback: (value) => value + ' Tkt'
                            }
                        }
                    }
                }
            });
        }
    }">
        <x-admin.card title="Tren Penjualan (7 Hari Terakhir)" icon="trending-up" iconColor="indigo">
            <div class="h-80 w-full">
                <canvas x-ref="mainChart"></canvas>
            </div>
        </x-admin.card>
    </div>

    <!-- Demographics Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Gender Distribution -->
        <x-admin.card title="Demografi Gender" icon="pie-chart" iconColor="indigo">
            <div class="flex flex-col md:flex-row items-center justify-around py-4" x-data="{
                genderData: @js(array_values($genderData)),
                init() {
                    new Chart(this.$refs.genderChart, {
                        type: 'doughnut',
                        data: {
                            labels: ['Pria', 'Wanita'],
                            datasets: [{
                                data: this.genderData,
                                backgroundColor: ['#6366f1', '#f472b6'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: { legend: { display: false } }
                        }
                    });
                }
            }">
                <div class="w-48 h-48 mb-4 md:mb-0">
                    <canvas x-ref="genderChart"></canvas>
                </div>
                <div class="space-y-4 w-full md:w-auto">
                    <div class="flex items-center justify-between gap-8">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-indigo-500"></span>
                            <span class="text-sm text-slate-600 dark:text-slate-400">Pria</span>
                        </div>
                        <span class="text-sm font-bold">{{ $genderData['pria'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-8">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                            <span class="text-sm text-slate-600 dark:text-slate-400">Wanita</span>
                        </div>
                        <span class="text-sm font-bold">{{ $genderData['wanita'] }}</span>
                    </div>
                </div>
            </div>
        </x-admin.card>

        <!-- Age Distribution -->
        <x-admin.card title="Demografi Usia" icon="bar-chart-2" iconColor="emerald">
            <div class="py-4 space-y-6">
                @php
                    $totalAge = array_sum($ageData);
                @endphp
                @foreach($ageData as $label => $count)
                    @php
                        $percentage = $totalAge > 0 ? round(($count / $totalAge) * 100) : 0;
                        $color = $loop->first ? 'bg-indigo-500' : ($loop->remaining == 0 ? 'bg-rose-400' : 'bg-emerald-400');
                    @endphp
                    <div>
                        <div class="flex justify-between mb-1.5">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase">{{ $label }} thn</span>
                            <span class="text-xs font-bold text-indigo-600">{{ $percentage }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-2">
                            <div class="{{ $color }} h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-admin.card>
    </div>

    <!-- Recent Transactions Table -->
    <x-admin.table 
        title="Transaksi Terakhir" 
        subtitle="Data transaksi sukses terbaru"
        :headers="['User', 'Event', 'Amount', 'Invoice', 'Tanggal', 'Aksi']"
    >
        @foreach($recentTransactions as $transaction)
            @php
                $cart = $transaction->relationLoaded('cart') ? $transaction->cart : null;
                $buyerName = $cart ? $cart->buyerName() : ($transaction->user->name ?? 'N/A');
                $buyerEmail = $cart ? ($cart->buyerEmail() ?? 'N/A') : ($transaction->user->email ?? 'N/A');
                $buyerPhone = $cart ? ($cart->buyerPhone() ?? '') : ($transaction->user->nomor ?? '');
                $isGuest = $cart ? $cart->isGuest() : blank($transaction->user_uid);
                $hargaCarts = ($cart && $cart->relationLoaded('hargaCarts')) ? $cart->hargaCarts : collect();
                $rowSubtotal = (int) $hargaCarts->sum(fn ($i) => (int) $i->quantity * (int) $i->harga_ticket);
                $rowDiscount = (int) $hargaCarts->sum(fn ($i) => (int) ($i->disc ?? 0));
                $rowVoucher = $hargaCarts->first(fn ($i) => filled($i->voucher))?->voucher;
                $rowInternetFee = (int) ($cart->internet_fee ?? 0);
                $rowPajak = (int) ($cart->pajak ?? 0);
                $rowTotalBayar = $hargaCarts->isNotEmpty()
                    ? ($rowSubtotal - $rowDiscount + $rowPajak + $rowInternetFee)
                    : (int) ($transaction->gross_amount ?: $transaction->amount);

                $trxDetailPayload = [
                    'invoice' => $transaction->invoice ?? '-',
                    'createdAt' => $transaction->created_at ? $transaction->created_at->format('d F Y, H:i') : '-',
                    'status' => $transaction->status_transaksi ?? 'SUCCESS',
                    'buyerName' => $buyerName,
                    'buyerEmail' => $buyerEmail,
                    'buyerPhone' => $buyerPhone,
                    'isGuest' => $isGuest,
                    'eventName' => $transaction->event->event ?? 'N/A',
                    'items' => $hargaCarts->map(fn ($i) => [
                        'name' => $i->kategori_harga ?? 'Tiket',
                        'qty' => (int) $i->quantity,
                        'price' => (int) $i->harga_ticket,
                        'total' => (int) $i->quantity * (int) $i->harga_ticket,
                    ])->values()->all(),
                    'subtotal' => $rowSubtotal,
                    'discount' => $rowDiscount,
                    'voucherCode' => $rowVoucher,
                    'internetFee' => $rowInternetFee,
                    'pajak' => $rowPajak,
                    'pajakPersen' => (int) ($cart->pajak_persen ?? 0),
                    'paymentType' => strtoupper((string) ($transaction->payment_type ?? $cart?->payment_type ?? 'N/A')),
                    'totalBayar' => $rowTotalBayar,
                    'invoiceUrl' => url('/invoice/' . $transaction->uid),
                ];
            @endphp
            <tr class="table-row-hover transition-colors">
                <td class="px-5 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-slate-600 dark:text-slate-300">
                            {{ substr($buyerName, 0, 1) }}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $buyerName }}</span>
                            @if ($isGuest)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800">
                                    Guest
                                </span>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="px-5 py-4 text-slate-600 dark:text-slate-400 whitespace-nowrap">
                    {{ Str::limit($transaction->event->event ?? 'N/A', 25) }}
                </td>
                <td class="px-5 py-4 font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                    Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                </td>
                <td class="px-5 py-4 text-xs font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    {{ Str::limit($transaction->invoice, 10, '...') }}
                </td>
                <td class="px-5 py-4 text-slate-600 dark:text-slate-400 whitespace-nowrap text-sm">
                    {{ $transaction->created_at->format('d M Y, H:i') }}
                </td>
                <td class="px-5 py-4 text-center">
                    <x-admin.button
                        type="button"
                        variant="ghost"
                        size="sm"
                        icon="external-link"
                        data-trx-detail="{{ json_encode($trxDetailPayload) }}"
                        x-on:click="$dispatch('open-dashboard-trx-detail', JSON.parse($el.dataset.trxDetail))"
                    >
                        Detail
                    </x-admin.button>
                </td>
            </tr>
        @endforeach
    </x-admin.table>

    <div
        x-data="{
            trx: null,
            formatRp(val) {
                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
            },
            statusClass(status) {
                if (status === 'SUCCESS') return 'bg-emerald-50 text-emerald-700 border-emerald-100';
                if (status === 'PENDING') return 'bg-amber-50 text-amber-700 border-amber-100';
                if (status === 'UNPAID') return 'bg-rose-50 text-rose-700 border-rose-100';
                return 'bg-slate-50 text-slate-700 border-slate-100';
            },
            openDetail(detail) {
                if (!detail) return;
                this.trx = detail;
                $dispatch('open-modal', { name: 'dashboard-trx-detail-modal' });
            },
        }"
        x-on:open-dashboard-trx-detail.window="openDetail($event.detail)"
    >
        <style>
            .no-scrollbar {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
            .no-scrollbar::-webkit-scrollbar {
                display: none;
            }
        </style>
        <x-admin.modal name="dashboard-trx-detail-modal" title="Detail Transaksi" icon="file-text">
            <div x-show="trx !== null" style="display: none;" class="space-y-6 max-h-[75vh] overflow-y-auto px-1 no-scrollbar">
                <div class="flex justify-between items-start border-b border-slate-100 dark:border-slate-700 pb-4">
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Invoice</p>
                        <p class="text-lg font-mono font-bold text-slate-800 dark:text-white" x-text="trx?.invoice || '-'"></p>
                        <p class="text-[10px] text-slate-500 mt-1" x-text="trx?.createdAt || '-'"></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status</p>
                        <span class="px-3 py-1 rounded-full text-xs font-bold border"
                            x-bind:class="statusClass(trx?.status)"
                            x-text="trx?.status || '-'"></span>
                    </div>
                </div>

                <div class="flex items-center gap-4 bg-slate-50 dark:bg-slate-700/50 p-4 rounded-2xl">
                    <div class="w-12 h-12 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold shrink-0"
                        x-text="(trx?.buyerName || '?').substring(0, 1)"></div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-bold text-slate-800 dark:text-white truncate" x-text="trx?.buyerName || 'Guest/Cash'"></p>
                            <span
                                x-show="trx?.isGuest"
                                style="display: none;"
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800 shrink-0"
                            >
                                Tanpa Login
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 break-all" x-text="(trx?.buyerEmail || 'N/A') + (trx?.buyerPhone ? ' | ' + trx.buyerPhone : '')"></p>
                    </div>
                </div>

                <div class="p-3 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100/50 flex items-center gap-3">
                    <i data-lucide="calendar" class="w-4 h-4 text-indigo-600"></i>
                    <div class="flex flex-col">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Event Terkait</span>
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300" x-text="trx?.eventName || 'N/A'"></span>
                    </div>
                </div>

                <div x-show="(trx?.items || []).length > 0" style="display: none;">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Item Tiket</h4>
                    <div class="space-y-2">
                        <template x-for="(item, idx) in (trx?.items || [])" :key="idx">
                            <div class="flex justify-between items-center p-3 rounded-xl border border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800">
                                <div>
                                    <p class="text-sm font-bold text-slate-800 dark:text-white" x-text="item.name"></p>
                                    <p class="text-xs text-slate-500" x-text="item.qty + ' x ' + formatRp(item.price)"></p>
                                </div>
                                <div class="text-right font-bold text-indigo-600" x-text="formatRp(item.total)"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 space-y-2">
                    <div class="flex justify-between text-sm" x-show="(trx?.subtotal || 0) > 0" style="display: none;">
                        <span class="text-slate-500">Subtotal Tiket</span>
                        <span class="font-bold text-slate-800 dark:text-white" x-text="formatRp(trx?.subtotal)"></span>
                    </div>
                    <div x-show="(trx?.discount || 0) > 0" style="display: none;" class="flex justify-between text-sm">
                        <span class="text-slate-500 flex items-center gap-1">
                            Diskon
                            <span x-show="trx?.voucherCode" style="display: none;"
                                class="text-[10px] bg-emerald-50 text-emerald-600 px-1.5 py-0.5 rounded uppercase font-bold"
                                x-text="trx?.voucherCode"></span>
                        </span>
                        <span class="font-bold text-emerald-600" x-text="'-' + formatRp(trx?.discount)"></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Internet Fee</span>
                        <span class="font-bold text-slate-800 dark:text-white" x-text="formatRp(trx?.internetFee)"></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">
                            Pajak / Fee
                            <span x-show="(trx?.pajakPersen || 0) > 0" style="display: none;"
                                x-text="'(' + trx?.pajakPersen + '%)'"></span>
                        </span>
                        <span class="font-bold text-rose-600" x-text="formatRp(trx?.pajak)"></span>
                    </div>
                    <div class="flex justify-between text-sm border-t border-slate-100 dark:border-slate-700 pt-2 mt-2">
                        <span class="text-slate-500 font-medium">Metode Pembayaran</span>
                        <span class="font-bold text-slate-800 dark:text-white uppercase" x-text="trx?.paymentType || 'N/A'"></span>
                    </div>
                    <div class="flex justify-between text-lg font-extrabold pt-2">
                        <span class="text-slate-800 dark:text-white">Total Bayar</span>
                        <span class="text-indigo-600" x-text="formatRp(trx?.totalBayar)"></span>
                    </div>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-3">
                    <x-admin.button type="button" x-on:click="show = false" variant="secondary" icon="x-circle" class="w-full !py-3">
                        Tutup
                    </x-admin.button>
                    <a x-bind:href="trx?.invoiceUrl || '#'" target="_blank" class="block w-full">
                        <x-admin.button type="button" variant="primary" icon="download"
                            class="w-full !py-3 shadow-lg shadow-indigo-200">
                            Download
                        </x-admin.button>
                    </a>
                </div>
            </div>
        </x-admin.modal>
    </div>
</div>

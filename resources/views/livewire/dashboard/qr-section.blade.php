<div class="space-y-6">
    <style>
        .qr-container svg {
            width: 180px !important;
            height: 180px !important;
            display: block;
        }
    </style>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="5" height="5" x="3" y="3" rx="1"></rect>
                    <rect width="5" height="5" x="16" y="3" rx="1"></rect>
                    <rect width="5" height="5" x="3" y="16" rx="1"></rect>
                    <path d="M21 16h-3a2 2 0 0 0-2 2v3"></path>
                    <path d="M21 21v.01"></path>
                    <path d="M12 7v3a2 2 0 0 1-2 2H7"></path>
                    <path d="M3 12h.01"></path>
                    <path d="M12 3h.01"></path>
                    <path d="M12 16v.01"></path>
                    <path d="M16 12h1"></path>
                    <path d="M21 12v.01"></path>
                    <path d="M12 21v-1"></path>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Pengelolaan QR Code Event</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Scan QR untuk mengarahkan pengunjung ke halaman tiket event. Setiap scan tercatat sebagai analitik.
                </p>
            </div>
        </div>

        <div class="w-full" style="max-width: 18rem;">
            <div class="relative flex items-center">
                <svg class="w-4 h-4 text-slate-400 absolute pointer-events-none" style="left: 0.875rem;"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
                <input type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama event..."
                    style="padding-left: 2.5rem;"
                    class="w-full pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
            </div>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Event Terdaftar</p>
            <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ $events->count() }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Memiliki QR Code aktif</p>
        </div>

        <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-100 dark:border-indigo-800 shadow-sm">
            <p class="text-[11px] font-bold text-indigo-600 dark:text-indigo-300 uppercase tracking-wider">Total Scan</p>
            <p class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1">{{ number_format($totalScans) }}</p>
            <p class="text-[11px] text-indigo-500 dark:text-indigo-400 mt-0.5">Akumulasi seluruh event</p>
        </div>

        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 shadow-sm">
            <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider">Scan 7 Hari Terakhir</p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-300 mt-1">{{ number_format($recentScansTotal) }}</p>
            <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-0.5">Aktivitas mingguan</p>
        </div>
    </div>

    <!-- QR Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($events as $event)
            @php
                $scanUrl = route('qr.scan', ['uid' => $event->uid]);
            @endphp
            <div wire:key="qr-event-card-{{ $event->uid }}"
                class="p-5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col items-center text-center"
                x-data="qrDownloader('{{ $event->uid }}', 'qr-{{ $event->slug }}', '{{ route('qr.scan.download.pdf', ['uid' => $event->uid]) }}', @js($scanUrl))">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white mb-3 line-clamp-2 flex items-center justify-center" style="min-height: 2.5rem;">
                    {{ $event->event }}
                </h2>

                <div x-ref="qr" class="qr-container bg-white p-3 rounded-xl border border-slate-200 dark:border-slate-600 mb-3 shadow-sm">
                    {!! $qrCodes[$event->uid] !!}
                </div>

                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-xs font-bold text-indigo-600 dark:text-indigo-400 mb-4">
                    <span>{{ (int) ($scansPerEvent[$event->uid] ?? 0) }} scan</span>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2 w-full">
                    <button
                        type="button"
                        @click="downloadPng()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" x2="12" y1="15" y2="3"></line>
                        </svg>
                        <span>PNG</span>
                    </button>

                    <button
                        type="button"
                        @click="downloadPdf()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold rounded-lg bg-rose-500 text-white hover:bg-rose-600 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <path d="M12 18v-6"></path>
                            <path d="m9 15 3 3 3-3"></path>
                        </svg>
                        <span>PDF</span>
                    </button>

                    <button
                        type="button"
                        @click="copyUrl()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors cursor-pointer">
                        <svg x-show="!copied" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                            <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                        </svg>
                        <svg x-show="copied" x-cloak class="w-3.5 h-3.5 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span x-text="copied ? 'Tersalin' : 'Salin Link'">Salin Link</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="p-12 text-center bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 col-span-full">
                <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">
                    {{ trim($search) !== '' ? 'Event tidak ditemukan untuk kata kunci tersebut.' : 'Belum ada event aktif.' }}
                </p>
            </div>
        @endforelse
    </div>

    <!-- Analytics Chart -->
    <div class="p-5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"></path>
                    <path d="M18 17V9"></path>
                    <path d="M13 17V5"></path>
                    <path d="M8 17v-3"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-white">Statistik Scan 7 Hari Terakhir</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Grafik jumlah kunjungan pengunjung melalui QR Code event.</p>
            </div>
        </div>

        <div class="h-64 w-full"
            wire:key="qr-scans-chart-{{ md5(json_encode($chart)) }}"
            x-data="{
                labels: @js($chart['labels']),
                scans: @js($chart['scans']),
                chartInstance: null,
                init() {
                    this.labels = Object.values(this.labels || {});
                    this.scans = Object.values(this.scans || {});
                    this.$nextTick(() => this.renderChart());
                },
                renderChart() {
                    if (typeof Chart === 'undefined' || !this.$refs.qrScansChart) return;
                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                    }
                    this.chartInstance = new Chart(this.$refs.qrScansChart, {
                        type: 'bar',
                        data: {
                            labels: this.labels,
                            datasets: [{
                                label: 'Scan',
                                data: this.scans,
                                backgroundColor: 'rgba(99, 102, 241, 0.8)',
                                borderRadius: 8,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            }
                        }
                    });
                }
            }">
            <canvas x-ref="qrScansChart"></canvas>
        </div>
    </div>

    <script>
        (function () {
            function registerQrDownloader() {
                if (!window.Alpine || window.__gotikQrDownloaderRegistered) {
                    return;
                }
                window.__gotikQrDownloaderRegistered = true;

                window.Alpine.data('qrDownloader', (uid, filename, pdfUrl, scanUrl) => ({
                    uid: uid,
                    filename: filename,
                    pdfUrl: pdfUrl,
                    scanUrl: scanUrl || '',
                    downloading: false,
                    copied: false,

                    copyUrl() {
                        if (!this.scanUrl) return;
                        if (navigator.clipboard && window.isSecureContext) {
                            navigator.clipboard.writeText(this.scanUrl);
                        } else {
                            const el = document.createElement('textarea');
                            el.value = this.scanUrl;
                            el.style.position = 'fixed';
                            el.style.opacity = '0';
                            document.body.appendChild(el);
                            el.select();
                            document.execCommand('copy');
                            document.body.removeChild(el);
                        }
                        this.copied = true;
                        setTimeout(() => { this.copied = false; }, 2000);
                    },

                    toPngDataUrl() {
                        const svg = this.$refs.qr.querySelector('svg');

                        if (!svg) {
                            return Promise.reject(new Error('QR SVG tidak ditemukan.'));
                        }

                        const source = new XMLSerializer().serializeToString(svg);
                        const blob = new Blob([source], { type: 'image/svg+xml;charset=utf-8' });
                        const url = URL.createObjectURL(blob);

                        return new Promise((resolve, reject) => {
                            const img = new Image();

                            img.onload = () => {
                                const canvas = document.createElement('canvas');
                                canvas.width = 440;
                                canvas.height = 440;

                                const ctx = canvas.getContext('2d');
                                ctx.fillStyle = '#ffffff';
                                ctx.fillRect(0, 0, canvas.width, canvas.height);
                                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                                URL.revokeObjectURL(url);
                                resolve(canvas.toDataURL('image/png'));
                            };

                            img.onerror = () => {
                                URL.revokeObjectURL(url);
                                reject(new Error('Gagal memuat QR SVG.'));
                            };

                            img.src = url;
                        });
                    },

                    saveBlob(url, name) {
                        const anchor = document.createElement('a');
                        anchor.href = url;
                        anchor.download = name;
                        document.body.appendChild(anchor);
                        anchor.click();
                        anchor.remove();
                    },

                    async downloadPng() {
                        const dataUrl = await this.toPngDataUrl();
                        this.saveBlob(dataUrl, this.filename + '.png');
                    },

                    async downloadPdf() {
                        if (this.downloading) {
                            return;
                        }

                        this.downloading = true;

                        try {
                            const dataUrl = await this.toPngDataUrl();
                            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

                            const response = await fetch(this.pdfUrl, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': token,
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/pdf',
                                },
                                body: JSON.stringify({ image: dataUrl }),
                            });

                            if (!response.ok) {
                                throw new Error('Gagal membuat PDF.');
                            }

                            const blob = await response.blob();
                            const url = URL.createObjectURL(blob);
                            this.saveBlob(url, this.filename + '.pdf');
                            URL.revokeObjectURL(url);
                        } finally {
                            this.downloading = false;
                        }
                    },
                }));
            }

            if (window.Alpine) {
                registerQrDownloader();
            } else {
                document.addEventListener('alpine:init', registerQrDownloader);
            }
        })();
    </script>
</div>

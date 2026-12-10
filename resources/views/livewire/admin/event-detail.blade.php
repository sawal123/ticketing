<div>
    <!-- Flatpickr Integration -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <div class="mb-6 flex items-center justify-between">
        <div>
            <nav class="flex text-sm text-slate-500 mb-1" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2">
                    <li><a href="{{ route('admin.event') }}" wire:navigate class="hover:text-indigo-600">Event</a></li>
                    <li><i data-lucide="chevron-right" class="w-3 h-3"></i></li>
                    <li class="text-slate-800 dark:text-white font-medium">Detail</li>
                </ol>
            </nav>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $event->event }}</h2>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <x-admin.button type="button"
                variant="{{ $event->isVisibleOnLanding() ? 'secondary' : 'warning' }}"
                icon="{{ $event->isVisibleOnLanding() ? 'globe' : 'eye-off' }}"
                wire:click="toggleShowOnLanding"
                loadingTarget="toggleShowOnLanding">
                {{ $event->isVisibleOnLanding() ? 'Tampil di Landing' : 'Tersembunyi (Unlisted)' }}
            </x-admin.button>
            @if($event->konfirmasi === null)
                <x-admin.button type="button" variant="success" icon="check-circle" loadingTarget="confirmEvent"
                    x-on:click="$dispatch('open-modal', { name: 'confirm-event-modal' })">
                    Konfirmasi
                </x-admin.button>
            @endif
            <x-admin.button variant="secondary" icon="arrow-left" onclick="history.back()">
                Kembali
            </x-admin.button>
        </div>
    </div>
    {{-- {{ url('/a') }} --}}
    <!-- Alert Message -->
    @if (session()->has('message'))
        <div
            class="mb-4 p-4 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-700 rounded-xl text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            {{ session('message') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div
            class="mb-4 p-4 bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-700 rounded-xl text-rose-700 dark:text-rose-400 flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            {{ session('error') }}
        </div>
    @endif

    <!-- Tab Navigation -->
    <div
        class="flex items-center gap-1 bg-white dark:bg-slate-800 p-1 rounded-xl border border-slate-200 dark:border-slate-700 w-fit mb-6">
        <button wire:click="setTab('umum')" wire:loading.attr="disabled" wire:target="setTab"
            class="flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all disabled:pointer-events-none disabled:opacity-60 {{ $activeTab === 'umum' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="info" class="w-4 h-4"></i>
            Informasi & Talent
        </button>
        <button wire:click="setTab('tiket')" wire:loading.attr="disabled" wire:target="setTab"
            class="flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all disabled:pointer-events-none disabled:opacity-60 {{ $activeTab === 'tiket' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="ticket" class="w-4 h-4"></i>
            Manajemen Tiket
        </button>
        @if ($canSeePaymentTab)
            <button wire:click="setTab('pembayaran')" wire:loading.attr="disabled" wire:target="setTab"
                class="flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all disabled:pointer-events-none disabled:opacity-60 {{ $activeTab === 'pembayaran' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
                <i data-lucide="credit-card" class="w-4 h-4"></i>
                Pembayaran
            </button>
        @endif
        <button wire:click="setTab('review-mou')" wire:loading.attr="disabled" wire:target="setTab"
            class="flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all disabled:pointer-events-none disabled:opacity-60 {{ $activeTab === 'review-mou' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="file-check-2" class="w-4 h-4"></i>
            Review MOU
        </button>
        <button wire:click="setTab('transaksi')" wire:loading.attr="disabled" wire:target="setTab"
            class="flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all disabled:pointer-events-none disabled:opacity-60 {{ $activeTab === 'transaksi' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="shopping-cart" class="w-4 h-4"></i>
            Transaksi
        </button>
    </div>

    <div class="relative space-y-6">
        <div wire:loading.flex wire:target="setTab"
            class="fixed inset-0 lg:left-64 z-[90] items-center justify-center bg-slate-50/80 dark:bg-slate-900/80 backdrop-blur-sm">
            <div class="flex flex-col items-center gap-4">
                <svg class="h-12 w-12 animate-spin text-indigo-600 dark:text-indigo-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                </svg>
                <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Memuat tab...</p>
            </div>
        </div>

        @if($activeTab === 'umum')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <x-admin.card title="Informasi Event">
                        <div class="space-y-4">
                            <div class="aspect-video rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-700">
                                <img src="{{ asset('storage/cover/' . $event->cover) }}" alt="{{ $event->event }}"
                                    class="w-full h-full object-cover"
                                    onerror="this.src='https://placehold.co/800x450?text=No+Cover'">
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Deskripsi</h3>
                                <div
                                    class="text-slate-600 dark:text-slate-400 leading-relaxed prose dark:prose-invert max-w-none">
                                    @if($showFullDescription)
                                        {!! $event->deskripsi !!}
                                        <button wire:click="toggleDescription"
                                            class="text-indigo-600 hover:text-indigo-700 font-semibold text-sm mt-2 flex items-center gap-1">
                                            Sembunyikan <i data-lucide="chevron-up" class="w-4 h-4"></i>
                                        </button>
                                    @else
                                        {!! Str::limit(strip_tags($event->deskripsi), 300) !!}
                                        @if(strlen(strip_tags($event->deskripsi)) > 300)
                                            <button wire:click="toggleDescription"
                                                class="text-indigo-600 hover:text-indigo-700 font-semibold text-sm mt-2 flex items-center gap-1">
                                                Baca Selengkapnya <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-admin.card>

                    <x-admin.card title="Talent / Pengisi Acara">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                            @forelse($event->talents as $talent)
                                <div class="flex flex-col items-center text-center group">
                                    <div
                                        class="w-20 h-20 rounded-full overflow-hidden mb-2 ring-2 ring-slate-100 dark:ring-slate-700 group-hover:ring-indigo-500 transition-all">
                                        <img src="{{ asset('storage/talent/' . $talent->gambar) }}" alt="{{ $talent->talent }}"
                                            class="w-full h-full object-cover"
                                            onerror="this.src='https://placehold.co/150x150?text=User'">
                                    </div>
                                    <span
                                        class="text-sm font-semibold text-slate-800 dark:text-white">{{ $talent->talent }}</span>
                                </div>
                            @empty
                                <p class="col-span-full text-center py-8 text-slate-400">Belum ada talent yang ditambahkan.</p>
                            @endforelse
                        </div>
                    </x-admin.card>
                </div>

                <div class="space-y-6">
                    <x-admin.card title="Detail Ringkas">
                        <div class="space-y-4">
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="calendar" class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Tanggal Pelaksanaan</p>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white">
                                        {{ \Carbon\Carbon::parse($event->tanggal)->format('d F Y') }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Lokasi</p>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ $event->alamat }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="info" class="w-4 h-4 text-amber-600 dark:text-amber-400"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Status</p>
                                    <span
                                        class="text-sm font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300">
                                        {{ ucfirst($event->status) }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="badge-check" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Konfirmasi Admin</p>
                                    <span
                                        class="text-sm font-semibold px-2 py-0.5 rounded-full {{ $event->konfirmasi === null ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' }}">
                                        {{ $event->konfirmasi === null ? 'Menunggu Persetujuan' : 'Disetujui' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </x-admin.card>
                </div>
            </div>

        @elseif($activeTab === 'tiket')
            <x-admin.table title="Kategori Tiket & Harga" :headers="['Kategori', 'Stok', 'Terjual', 'Harga', 'Status', 'Aksi']" :count="$event->hargas->count()">
                @forelse($event->hargas as $harga)
                    <tr class="table-row-hover transition-colors">
                        <td class="px-5 py-4 font-bold text-slate-800 dark:text-white">
                            {{ $harga->kategori }}
                        </td>
                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">
                            {{ number_format($harga->qty) }}
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-col">
                                <span class="font-bold text-emerald-600">{{ number_format($harga->sold_count) }}</span>
                                <div class="w-20 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                                    <div class="h-full bg-emerald-500"
                                        style="width: {{ min(100, ($harga->sold_count / max(1, $harga->qty)) * 100) }}%"></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                                Rp {{ number_format($harga->harga, 0, ',', '.') }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <!-- Toggle Status -->
                            <button wire:click="toggleTicketStatus({{ $harga->id }})"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none {{ $harga->status === 'active' ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $harga->status === 'active' ? 'translate-x-6' : 'translate-x-1' }}"></span>
                            </button>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <x-admin.button wire:click="editTicket({{ $harga->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="editTicket({{ $harga->id }})"
                                    variant="ghost" size="sm"
                                    class="text-indigo-600 disabled:pointer-events-none disabled:opacity-60"
                                    title="Edit Tiket">
                                    <i wire:loading.remove wire:target="editTicket({{ $harga->id }})" data-lucide="pencil" class="w-4 h-4"></i>
                                    <svg wire:loading wire:target="editTicket({{ $harga->id }})" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                                    </svg>
                                </x-admin.button>
                                <x-admin.button wire:click="confirmDeleteTicket({{ $harga->id }})" variant="ghost" size="sm"
                                    icon="trash-2" class="text-rose-600" title="Hapus Tiket" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada kategori tiket.</td>
                    </tr>
                @endforelse
            </x-admin.table>

        @elseif($activeTab === 'pembayaran' && $canSeePaymentTab)
            <div class="space-y-6">
            <x-admin.card title="Skema MoU &amp; Batas Kuota Event">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase text-slate-500">Skema Saat Ini</div>
                            <div class="mt-1 flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold uppercase {{ $event->isLiteMou() ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                                    {{ $event->isLiteMou() ? 'MoU Ringan (Lite)' : 'Full MoU' }}
                                </span>
                                @if ($event->isLiteMou())
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        Batas efektif: <strong>{{ $event->effectiveLiteMaxTickets() }} tiket</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        @if ($event->isLiteMou())
                            <x-admin.button type="button" variant="secondary" wire:click="requireFullMou" loadingTarget="requireFullMou">
                                Wajibkan Full MoU
                            </x-admin.button>
                        @endif
                    </div>

                    @if ($event->isLiteMou())
                        <form wire:submit="saveLiteQuotaOverride" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end pt-2 border-t border-slate-100 dark:border-slate-700">
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Override Kuota Khusus Event</label>
                                <input type="number" min="1" wire:model="liteMaxTicketsOverride" placeholder="Kosongkan untuk ikut global"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                @error('liteMaxTicketsOverride') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Catatan Admin (Opsional)</label>
                                <input type="text" wire:model="liteQuotaOverrideReason" placeholder="Mis. Penambahan kuota atas persetujuan EO"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                            </div>
                            <div class="flex justify-end">
                                <x-admin.button type="submit" variant="primary" loadingTarget="saveLiteQuotaOverride">
                                    Simpan Override Kuota
                                </x-admin.button>
                            </div>
                        </form>
                    @endif
                </div>
            </x-admin.card>
            <x-admin.card title="Verifikasi OTP Email">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-2">
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            Pembeli wajib memverifikasi email sebelum diarahkan ke payment gateway.
                        </p>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $paymentOtpEnabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            {{ $paymentOtpEnabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <select wire:model="paymentOtpEnabled" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200 lg:w-auto">
                            <option value="0">Nonaktif</option>
                            <option value="1">Aktif</option>
                        </select>
                        <x-admin.button type="button" wire:click="updatePaymentOtpSetting"
                            wire:loading.attr="disabled" wire:target="updatePaymentOtpSetting" variant="primary"
                            class="disabled:pointer-events-none disabled:opacity-60">
                            Simpan
                        </x-admin.button>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Biaya Layanan Transaksi Tunai (Cash POS)">
                <div class="space-y-4">
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        Atur biaya tambahan untuk penjualan tiket langsung/tunai (POS) oleh kasir atau penyewa. Biaya ini dihitung otomatis dengan formula: <strong>Biaya Tetap (Rp) + (Biaya Persentase % × Subtotal)</strong>.
                    </p>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Mode Biaya Tunai</label>
                        <select wire:model.live="cashFeeMode" class="w-full md:w-1/2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                            <option value="global">Ikut Default Global (Rp {{ number_format((int) ($globalCashFeeFixed ?? 0), 0, ',', '.') }} + {{ rtrim(rtrim(number_format((float) ($globalCashFeePercent ?? 0), 2, '.', ''), '0'), '.') ?: '0' }}%)</option>
                            <option value="manual">Manual / Custom per Event</option>
                        </select>
                        @error('cashFeeMode') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    @if($cashFeeMode === 'manual')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Biaya Tetap Tunai (Rp)</label>
                                <input type="number" min="0" wire:model="cashFeeFixed" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                @error('cashFeeFixed') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Biaya Persentase Tunai (%)</label>
                                <input type="number" step="0.01" min="0" max="100" wire:model="cashFeePercent" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                @error('cashFeePercent') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-700/50 bg-indigo-50/70 dark:bg-indigo-900/20 px-4 py-3 text-xs text-indigo-800 dark:text-indigo-200">
                            Menggunakan tarif default global saat ini: <strong>Rp {{ number_format((int) ($globalCashFeeFixed ?? 0), 0, ',', '.') }} + {{ rtrim(rtrim(number_format((float) ($globalCashFeePercent ?? 0), 2, '.', ''), '0'), '.') ?: '0' }}%</strong>.
                        </div>
                    @endif
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                        <span class="text-xs text-slate-400">
                            * Tiket tunai dengan biaya fee membutuhkan persetujuan Admin sebelum QR code dapat dipindai di pintu masuk.
                        </span>
                        <x-admin.button type="button" wire:click="saveCashFeeConfig" wire:loading.attr="disabled" variant="primary">
                            Simpan Biaya Cash
                        </x-admin.button>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Konfigurasi Payment Gateway Event">
                <div class="space-y-4">
                    @forelse($paymentGateways as $gateway)
                        @php
                            $config = $paymentGatewayConfigs[$gateway->id] ?? [
                                'is_active' => false,
                                'fee_mode' => 'global',
                                'fee_fixed' => '0',
                                'fee_percent' => '0',
                            ];
                            $globalFixed = number_format((float) ($gateway->default_fee_fixed ?? 0), 0, ',', '.');
                            $globalPercent = rtrim(rtrim(number_format((float) ($gateway->default_fee_percent ?? 0), 4, '.', ''), '0'), '.');
                            $globalPercent = $globalPercent === '' ? '0' : $globalPercent;
                        @endphp
                        <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/50 p-5 space-y-4">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="space-y-2">
                                    <div class="flex items-center gap-3">
                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">{{ $gateway->payment }}</h3>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $gateway->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                            Global {{ $gateway->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $config['is_active'] ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            Event {{ $config['is_active'] ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-slate-500 dark:text-slate-400">
                                        Default global: <span class="font-semibold text-slate-700 dark:text-slate-200">Rp{{ $globalFixed }} + {{ $globalPercent }}%</span>
                                    </p>
                                    @if (! $gateway->is_active)
                                        <p class="text-xs text-amber-600 dark:text-amber-400">
                                            Gateway global nonaktif. Tetap ditampilkan sebagai informasi dan tidak tersedia untuk checkout.
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3">
                                    <button type="button"
                                        wire:click="toggleEventPaymentGateway({{ $gateway->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleEventPaymentGateway({{ $gateway->id }})"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors {{ $config['is_active'] ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $config['is_active'] ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                    </button>
                                    <span class="text-sm font-medium text-slate-600 dark:text-slate-300">
                                        {{ $config['is_active'] ? 'Aktif untuk event' : 'Nonaktif untuk event' }}
                                    </span>
                                </div>
                            </div>

                            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                                <div class="space-y-4">
                                    <div>
                                        <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Fee Mode</span>
                                        <div class="flex flex-wrap gap-3">
                                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                                <input type="radio"
                                                    wire:click="setPaymentFeeMode({{ $gateway->id }}, 'global')"
                                                    @checked(($config['fee_mode'] ?? 'global') === 'global')
                                                    class="text-indigo-600 focus:ring-indigo-500">
                                                <span>Global</span>
                                            </label>
                                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                                <input type="radio"
                                                    wire:click="setPaymentFeeMode({{ $gateway->id }}, 'manual')"
                                                    @checked(($config['fee_mode'] ?? 'global') === 'manual')
                                                    class="text-indigo-600 focus:ring-indigo-500">
                                                <span>Manual</span>
                                            </label>
                                        </div>
                                    </div>

                                    @if (($config['fee_mode'] ?? 'global') === 'global')
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 p-4">
                                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                Rp{{ $globalFixed }} + {{ $globalPercent }}%
                                            </p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                                Mengikuti biaya default payment gateway.
                                            </p>
                                        </div>
                                    @else
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Fee Fixed</label>
                                                <x-admin.input type="number" min="0" step="0.01"
                                                    wire:model.defer="paymentGatewayConfigs.{{ $gateway->id }}.fee_fixed" />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Fee Percent</label>
                                                <x-admin.input type="number" min="0" step="0.0001"
                                                    wire:model.defer="paymentGatewayConfigs.{{ $gateway->id }}.fee_percent" />
                                            </div>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            Biaya khusus untuk event ini.
                                        </p>
                                    @endif
                                </div>

                                <div class="flex justify-end">
                                    <x-admin.button type="button"
                                        wire:click="saveEventPaymentGateway({{ $gateway->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="saveEventPaymentGateway({{ $gateway->id }})"
                                        variant="primary"
                                        class="disabled:pointer-events-none disabled:opacity-60">
                                        <span wire:loading.remove wire:target="saveEventPaymentGateway({{ $gateway->id }})" class="flex items-center gap-2">
                                            <i data-lucide="save" class="w-4 h-4"></i>
                                            Simpan
                                        </span>
                                        <span wire:loading.flex wire:target="saveEventPaymentGateway({{ $gateway->id }})" class="items-center gap-2">
                                            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                                            </svg>
                                            Menyimpan...
                                        </span>
                                    </x-admin.button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-slate-500 dark:text-slate-400">
                            Belum ada payment gateway yang tersedia.
                        </div>
                    @endforelse
                </div>
            </x-admin.card>
            </div>

        @elseif($activeTab === 'review-mou')
            @php
                $bankAccount = $event->bankAccount;
                $organizerLetter = $event->organizerLetter;
                $responsibleIdentity = $event->responsibleIdentityDocument;
                $bankStatusClass = match (strtolower((string) $bankAccount?->status)) {
                    'verified' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
                $letterStatusClass = match (strtolower((string) $organizerLetter?->status)) {
                    'verified' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
                $responsibleIdentityStatusClass = match (strtolower((string) $responsibleIdentity?->status)) {
                    'verified' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
                $reviewStatusClass = ($agreementReview['is_ready'] ?? false)
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border-amber-200';
                $commercialGateways = collect($commercialReview['payment_gateways'] ?? []);
            @endphp
            <div class="space-y-6">
                {{-- Riwayat Agreement & Addendum --}}
                @if (!empty($agreementsHistory) && $agreementsHistory->count() > 0)
                    <x-admin.card title="Riwayat Agreement & Addendum">
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-slate-700/50 dark:text-slate-300">
                                    <tr>
                                        <th class="px-4 py-3 font-bold">Dokumen</th>
                                        <th class="px-4 py-3 font-bold">Versi</th>
                                        <th class="px-4 py-3 font-bold">Status</th>
                                        <th class="px-4 py-3 font-bold">Tanggal Selesai</th>
                                        <th class="px-4 py-3 font-bold">File PDF</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                                    @foreach ($agreementsHistory as $historyItem)
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-700/30">
                                            <td class="px-4 py-3 font-bold text-slate-800 dark:text-white">
                                                {{ strtoupper($historyItem->type) }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                                v{{ $historyItem->version }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold
                                                    {{ $historyItem->status === \App\Models\Agreement::STATUS_COMPLETED ? 'bg-emerald-100 text-emerald-800' : ($historyItem->status === \App\Models\Agreement::STATUS_READY ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700') }}">
                                                    {{ $historyItem->status }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                                {{ $historyItem->completed_at ? $historyItem->completed_at->format('d M Y H:i') : '-' }}
                                            </td>
                                            <td class="px-4 py-3 space-x-2">
                                                @if (filled($historyItem->unsigned_pdf_path))
                                                    <a href="{{ route('admin.event.review.mou.unsigned', ['uid' => $event->uid, 'agreementUid' => $historyItem->uid]) }}" target="_blank" rel="noopener"
                                                        class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline">
                                                        <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Unsigned
                                                    </a>
                                                @endif
                                                @if (filled($historyItem->signed_pdf_path))
                                                    <a href="{{ route('admin.event.review.mou.signed', ['uid' => $event->uid, 'agreementUid' => $historyItem->uid]) }}" target="_blank" rel="noopener"
                                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 hover:underline">
                                                        <i data-lucide="file-check" class="h-3.5 w-3.5"></i> Signed
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-admin.card>
                @endif

                <x-admin.card title="Readiness Checklist">
                    <div class="space-y-5">
                        <div class="rounded-2xl border p-5 {{ $reviewStatusClass }}">
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                                <div>
                                    <p class="text-xs font-black uppercase tracking-[0.25em]">Status Finalisasi</p>
                                    <h3 class="mt-2 text-lg font-black">{{ $agreementReview['status_label'] ?? 'BELUM SIAP FINALISASI' }}</h3>
                                </div>
                                <div class="text-sm font-semibold">
                                    {{ collect($agreementReview['items'] ?? [])->where('passed', true)->count() }}/{{ collect($agreementReview['items'] ?? [])->count() }} checklist terpenuhi
                                </div>
                            </div>

                            @if (! empty($agreementReview['blocking_reasons']))
                                <div class="mt-4 rounded-2xl bg-white/70 p-4 text-sm text-current dark:bg-slate-800">
                                    <p class="font-bold">Alasan belum terpenuhi:</p>
                                    <ul class="mt-2 space-y-1">
                                        @foreach ($agreementReview['blocking_reasons'] as $reason)
                                            <li class="flex items-start gap-2">
                                                <i data-lucide="dot" class="mt-0.5 h-4 w-4 shrink-0"></i>
                                                <span>{{ $reason }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach (($agreementReview['items'] ?? []) as $item)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-0.5 flex h-9 w-9 items-center justify-center rounded-full {{ $item['passed'] ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                            <i data-lucide="{{ $item['passed'] ? 'check' : 'x' }}" class="h-4 w-4"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-800 dark:text-white">{{ $item['label'] }}</p>
                                            <p class="mt-1 text-xs {{ $item['passed'] ? 'text-emerald-600' : 'text-rose-600' }}">
                                                {{ $item['passed'] ? 'Terpenuhi' : ($item['reason'] ?? 'Belum terpenuhi') }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($currentMouAgreement)
                            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                    <div>
                                        <p class="text-xs font-black uppercase tracking-[0.25em] text-slate-400">Finalisasi {{ $currentMouAgreement->type === \App\Models\Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU' }}</p>
                                        @if ($finalizeMouAvailable)
                                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-300">
                                                Seluruh prerequisite M7 terpenuhi. Finalisasi akan membekukan snapshot kontraktual dan membuat PDF unsigned di penyimpanan privat.
                                            </p>
                                        @else
                                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-300">
                                                Finalisasi hanya tersedia setelah seluruh checklist readiness terpenuhi dan Agreement masih berstatus DRAFT.
                                            </p>
                                        @endif
                                    </div>
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        @if ($mouUnsignedAvailable)
                                            <a href="{{ route('admin.event.review.mou.unsigned', ['uid' => $event->uid, 'agreementUid' => $currentMouAgreement->uid]) }}" target="_blank" rel="noopener" class="inline-flex">
                                                <x-admin.button variant="secondary" icon="file-text" class="!py-2">
                                                    Lihat PDF Unsigned
                                                </x-admin.button>
                                            </a>
                                        @endif
                                        @if ($finalizeMouAvailable)
                                            <x-admin.button type="button" wire:click="finalizeAgreement"
                                                wire:loading.attr="disabled" wire:target="finalizeAgreement" icon="check"
                                                wire:confirm="Yakin ingin memfinalisasi dokumen? Snapshot dan PDF unsigned akan dibekukan."
                                                class="disabled:pointer-events-none disabled:opacity-60">
                                                Finalisasi {{ $currentMouAgreement->type === \App\Models\Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU' }}
                                            </x-admin.button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if ($mouSignedAvailable)
                                @php
                                    $resolvedSignedReviewStatus = $mouSignedReviewStatus;
                                    if ($resolvedSignedReviewStatus === null && $currentMouAgreement->isReady()) {
                                        $resolvedSignedReviewStatus = \App\Models\Agreement::SIGNED_REVIEW_PENDING;
                                    }

                                    [$signedReviewClass, $signedReviewLabel, $signedReviewDescription] = match (true) {
                                        $currentMouAgreement->isCompleted() => [
                                            'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'VERIFIED / COMPLETED',
                                            'Signed dokumen sudah diverifikasi admin dan agreement telah menjadi COMPLETED.',
                                        ],
                                        $resolvedSignedReviewStatus === \App\Models\Agreement::SIGNED_REVIEW_REJECTED => [
                                            'bg-rose-50 text-rose-700 border-rose-200',
                                            'REJECTED',
                                            'Signed dokumen ditolak admin. Tenant harus upload ulang file signed yang benar.',
                                        ],
                                        default => [
                                            'bg-amber-50 text-amber-700 border-amber-200',
                                            'PENDING',
                                            'Signed dokumen sudah masuk dan sedang menunggu keputusan admin.',
                                        ],
                                    };
                                @endphp

                                <div class="rounded-2xl border p-5 {{ $signedReviewClass }}">
                                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                        <div>
                                            <p class="text-xs font-black uppercase tracking-[0.25em]">Review Signed {{ $currentMouAgreement->type === \App\Models\Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU' }}</p>
                                            <h3 class="mt-2 text-lg font-black">{{ $signedReviewLabel }}</h3>
                                            <p class="mt-1 text-sm">{{ $signedReviewDescription }}</p>

                                            <div class="mt-4 space-y-1 text-sm">
                                                <p>Signed at: {{ optional($currentMouAgreement->signed_at)->format('d M Y H:i') ?? '-' }}</p>
                                                <p>Verified at: {{ optional($currentMouAgreement->signed_verified_at)->format('d M Y H:i') ?? '-' }}</p>
                                                <p>Verifier UID: {{ $currentMouAgreement->signed_verified_by ?: '-' }}</p>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                            <a href="{{ route('admin.event.review.mou.signed', ['uid' => $event->uid, 'agreementUid' => $currentMouAgreement->uid]) }}" target="_blank" rel="noopener" class="inline-flex">
                                                <x-admin.button variant="secondary" icon="file-check" class="!py-2">
                                                    Lihat PDF Signed
                                                </x-admin.button>
                                            </a>
                                        </div>
                                    </div>

                                    @if ($currentMouAgreement->signed_rejection_reason)
                                        <div class="mt-4 rounded-2xl bg-white/70 p-4 text-sm text-current dark:bg-slate-800">
                                            <p class="font-bold">Alasan penolakan terakhir</p>
                                            <p class="mt-1">{{ $currentMouAgreement->signed_rejection_reason }}</p>
                                        </div>
                                    @endif

                                    @if ($mouSignedReviewActionable)
                                        <div class="mt-5 rounded-2xl bg-white/70 p-4 dark:bg-slate-800">
                                            <label for="signed-mou-rejection-reason" class="mb-2 block text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Alasan Tolak Signed Dokumen</label>
                                            <textarea id="signed-mou-rejection-reason" wire:model.defer="signedMouRejectionReason" rows="4"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                            @error('signedMouRejectionReason') <span class="mt-2 block text-xs text-rose-500">{{ $message }}</span> @enderror

                                            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                                                <x-admin.button type="button" wire:click="rejectSignedMou" wire:loading.attr="disabled"
                                                    wire:target="rejectSignedMou" variant="danger" icon="x" class="disabled:pointer-events-none disabled:opacity-60">
                                                    Tolak Signed Dokumen
                                                </x-admin.button>
                                                <x-admin.button type="button" wire:click="approveSignedMou" wire:loading.attr="disabled"
                                                    wire:target="approveSignedMou" icon="check"
                                                    wire:confirm="Yakin ingin menyetujui dokumen bertanda tangan ini? Agreement akan menjadi COMPLETED."
                                                    class="disabled:pointer-events-none disabled:opacity-60">
                                                    Verifikasi & Setujui Dokumen
                                                </x-admin.button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                </x-admin.card>

                @if ($addendumPreview)
                    @include('agreements.addendum-preview', ['preview' => $addendumPreview])
                @elseif ($mouPreview)
                    @php
                        $usesMouV2Preview = ($mouPreview['agreement']['template_version'] ?? null) === \App\Services\Agreements\AgreementFinalizationService::TEMPLATE_VERSION;
                    @endphp
                    <x-admin.card :title="$usesMouV2Preview ? 'Preview MOU V2' : 'Preview MOU'">
                        <div class="space-y-4">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                Preview MOU tetap read-only, mengikuti template agreement aktif, dan tidak mengubah file PDF historis.
                            </div>
                            @if ($usesMouV2Preview)
                                @include('agreements.mou-v2-preview', ['payload' => $mouPreview])
                            @else
                                @include('agreements.mou-preview', ['preview' => $mouPreview])
                            @endif
                        </div>
                    </x-admin.card>
                @else
                    <x-admin.card title="Preview MOU M6">
                        <div class="space-y-4">
                            <div class="rounded-[2rem] border-2 border-dashed border-slate-200 bg-white px-8 py-14 text-center shadow-sm dark:border-slate-700 dark:bg-slate-800/40">
                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                                    <i data-lucide="file-search" class="h-8 w-8"></i>
                                </div>
                                <h3 class="mt-5 text-lg font-bold text-slate-900 dark:text-white">MOU belum tersedia untuk event ini.</h3>
                                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                    Event lama tanpa agreement tetap aman dibuka dan tidak akan membuat agreement baru secara otomatis.
                                </p>
                            </div>
                        </div>
                    </x-admin.card>
                @endif

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <x-admin.card title="Review Rekening Event">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $bankStatusClass }}">
                                    {{ strtoupper((string) ($bankAccount?->status ?? 'pending')) }}
                                </span>
                                @if ($bankAccount && filled($bankAccount->bank_book_path))
                                    <a href="{{ route('admin.event.review.bank-book', $event->uid) }}" target="_blank" rel="noopener" class="inline-flex">
                                        <x-admin.button variant="secondary" icon="eye" class="!py-2">
                                            Lihat Buku Rekening
                                        </x-admin.button>
                                    </a>
                                @endif
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Bank</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $bankAccount?->bank_name ?: '-' }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">No. Rekening</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $bankAccount?->account_number ?: '-' }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Nama Pemilik</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $bankAccount?->account_holder_name ?: '-' }}</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Catatan Penolakan</p>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $bankAccount?->rejection_reason ?: 'Belum ada catatan penolakan.' }}</p>
                            </div>

                            <div>
                                <label for="bank-rejection-reason" class="mb-2 block text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Alasan Tolak Rekening</label>
                                <textarea id="bank-rejection-reason" wire:model.defer="bankRejectionReason" rows="4"
                                    class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                @error('bankRejectionReason')
                                    <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <x-admin.button type="button" wire:click="rejectBankAccount" wire:loading.attr="disabled"
                                    wire:target="rejectBankAccount"
                                    class="disabled:pointer-events-none disabled:opacity-60 !bg-rose-600 hover:!bg-rose-700">
                                    Tolak Rekening
                                </x-admin.button>
                                <x-admin.button type="button" wire:click="approveBankAccount" wire:loading.attr="disabled"
                                    wire:target="approveBankAccount" variant="success"
                                    class="disabled:pointer-events-none disabled:opacity-60">
                                    Verifikasi Rekening
                                </x-admin.button>
                            </div>
                        </div>
                    </x-admin.card>

                    <x-admin.card title="Review Surat Penyelenggara">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $letterStatusClass }}">
                                    {{ strtoupper((string) ($organizerLetter?->status ?? 'pending')) }}
                                </span>
                                @if ($organizerLetter && filled($organizerLetter->file_path))
                                    <a href="{{ route('admin.event.review.organizer-letter', $event->uid) }}" target="_blank" rel="noopener" class="inline-flex">
                                        <x-admin.button variant="secondary" icon="eye" class="!py-2">
                                            Lihat Surat
                                        </x-admin.button>
                                    </a>
                                @endif
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Nomor Dokumen</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $organizerLetter?->document_number ?: '-' }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Tanggal Dokumen</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $organizerLetter?->document_date?->format('d-m-Y') ?: '-' }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Nama File</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $organizerLetter?->original_name ?: '-' }}</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Catatan Penolakan</p>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $organizerLetter?->rejection_reason ?: 'Belum ada catatan penolakan.' }}</p>
                            </div>

                            <div>
                                <label for="organizer-letter-rejection-reason" class="mb-2 block text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Alasan Tolak Surat</label>
                                <textarea id="organizer-letter-rejection-reason" wire:model.defer="organizerLetterRejectionReason" rows="4"
                                    class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                @error('organizerLetterRejectionReason')
                                    <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <x-admin.button type="button" wire:click="rejectOrganizerLetter" wire:loading.attr="disabled"
                                    wire:target="rejectOrganizerLetter"
                                    class="disabled:pointer-events-none disabled:opacity-60 !bg-rose-600 hover:!bg-rose-700">
                                    Tolak Surat
                                </x-admin.button>
                                <x-admin.button type="button" wire:click="approveOrganizerLetter" wire:loading.attr="disabled"
                                    wire:target="approveOrganizerLetter" variant="success"
                                    class="disabled:pointer-events-none disabled:opacity-60">
                                    Verifikasi Surat
                                </x-admin.button>
                            </div>
                        </div>
                    </x-admin.card>

                    <x-admin.card title="Review Identitas Penanggung Jawab">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $responsibleIdentityStatusClass }}">
                                    {{ strtoupper((string) ($responsibleIdentity?->status ?? 'pending')) }}
                                </span>
                                @if ($responsibleIdentity && filled($responsibleIdentity->file_path))
                                    <a href="{{ route('admin.event.review.responsible-identity', $event->uid) }}" target="_blank" rel="noopener" class="inline-flex">
                                        <x-admin.button variant="secondary" icon="eye" class="!py-2">
                                            Lihat Identitas
                                        </x-admin.button>
                                    </a>
                                @endif
                            </div>

                            <div class="grid gap-3">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Nama File</p>
                                    <p class="mt-2 text-sm font-bold text-slate-800">{{ $responsibleIdentity?->original_name ?: '-' }}</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Catatan Penolakan</p>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $responsibleIdentity?->rejection_reason ?: 'Belum ada catatan penolakan.' }}</p>
                            </div>

                            <div>
                                <label for="responsible-identity-rejection-reason" class="mb-2 block text-xs font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-300">Alasan Tolak Identitas</label>
                                <textarea id="responsible-identity-rejection-reason" wire:model.defer="responsibleIdentityRejectionReason" rows="4"
                                    class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                @error('responsibleIdentityRejectionReason')
                                    <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <x-admin.button type="button" wire:click="rejectResponsibleIdentity" wire:loading.attr="disabled"
                                    wire:target="rejectResponsibleIdentity"
                                    class="disabled:pointer-events-none disabled:opacity-60 !bg-rose-600 hover:!bg-rose-700">
                                    Tolak Identitas
                                </x-admin.button>
                                <x-admin.button type="button" wire:click="approveResponsibleIdentity" wire:loading.attr="disabled"
                                    wire:target="approveResponsibleIdentity" variant="success"
                                    class="disabled:pointer-events-none disabled:opacity-60">
                                    Verifikasi Identitas
                                </x-admin.button>
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                <x-admin.card title="Ringkasan Konfigurasi Komersial">
                    <div class="space-y-6">
                        <div class="grid gap-4 lg:grid-cols-4">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Fee Event</p>
                                <p class="mt-2 text-lg font-black text-slate-800">{{ is_numeric($event->fee) ? number_format((float) $event->fee, 0, ',', '.') : '-' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Buyer Fee</p>
                                <p class="mt-2 text-lg font-black text-slate-800">{{ $commercialReview['ticket_tax']['value'] ?? 'Rp 0 / 0%' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $commercialReview['ticket_tax']['mode_label'] ?? '-' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Payment OTP</p>
                                <p class="mt-2 text-lg font-black text-slate-800">{{ !empty($commercialReview['payment_otp_enabled']) ? 'Aktif' : 'Nonaktif' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Gateway Efektif Aktif</p>
                                <p class="mt-2 text-lg font-black text-slate-800">{{ collect($commercialReview['active_payment_methods'] ?? [])->count() }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ collect($commercialReview['active_payment_methods'] ?? [])->isNotEmpty() ? implode(', ', $commercialReview['active_payment_methods']) : 'Belum ada gateway efektif aktif' }}
                                </p>
                            </div>
                        </div>

                        @if ($commercialGateways->isEmpty())
                            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada konfigurasi payment gateway event. Untuk mengubahnya, gunakan tab admin pembayaran yang sudah tersedia.
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach ($commercialGateways as $gateway)
                                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                            <div>
                                                <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $gateway['payment'] }}</h3>
                                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-300">
                                                    Mode: <span class="font-semibold uppercase text-slate-700 dark:text-slate-100">{{ $gateway['fee_mode'] }}</span>
                                                </p>
                                            </div>
                                            <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ !empty($gateway['effective_is_active']) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                                {{ !empty($gateway['effective_is_active']) ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </div>

                                        <div class="mt-4 grid gap-3 md:grid-cols-4">
                                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Global Aktif</p>
                                                <p class="mt-2 text-sm font-bold text-slate-800">{{ !empty($gateway['global_is_active']) ? 'Ya' : 'Tidak' }}</p>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Event Aktif</p>
                                                <p class="mt-2 text-sm font-bold text-slate-800">{{ !empty($gateway['event_is_active']) ? 'Ya' : 'Tidak' }}</p>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Resolved Fixed Fee</p>
                                                <p class="mt-2 text-sm font-bold text-slate-800">Rp {{ number_format((float) ($gateway['resolved_fee_fixed'] ?? 0), 0, ',', '.') }}</p>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                                <p class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Resolved Percent Fee</p>
                                                <p class="mt-2 text-sm font-bold text-slate-800">{{ $gateway['resolved_fee_percent'] ?? '0' }}%</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-admin.card>
            </div>

        @elseif($activeTab === 'transaksi')
            <!-- Metrics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="ticket" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Tiket Terjual</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">
                            {{ number_format($metrics['total_tickets']) }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Total Tiket Rp</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp
                            {{ number_format($metrics['total_revenue'], 0, ',', '.') }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="credit-card" class="w-5 h-5 text-sky-600 dark:text-sky-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Omzet Online</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp
                            {{ number_format($metrics['online_revenue'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="banknote" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Omzet Cash</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp
                            {{ number_format($metrics['cash_revenue'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="shopping-cart" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Total Transaksi</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">
                            {{ number_format($metrics['total_transactions']) }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="pie-chart" class="w-5 h-5 text-rose-600 dark:text-rose-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Total Pajak</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp
                            {{ number_format($metrics['total_pajak'], 0, ',', '.') }}</p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="wifi" class="w-5 h-5 text-sky-600 dark:text-sky-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Fee Online (Int. Fee)</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp {{ number_format($metrics['total_internet_fee_net'] ?? $metrics['total_internet_fee'], 0, ',', '.') }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[10px] leading-snug text-slate-500 dark:text-slate-400">
                            <span>Fee Internet: <span class="font-bold text-sky-600 dark:text-sky-400">Rp {{ number_format($metrics['total_internet_fee'], 0, ',', '.') }}</span></span>
                            <span aria-hidden="true">•</span>
                            <span>Midtrans: <span class="font-bold text-amber-600 dark:text-amber-400">Rp {{ number_format($metrics['total_midtrans_fee'] ?? 0, 0, ',', '.') }}</span></span>
                        </p>
                    </div>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-violet-50 dark:bg-violet-900/30 flex items-center justify-center shrink-0">
                        <i data-lucide="wallet" class="w-5 h-5 text-violet-600 dark:text-violet-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Fee Tunai (Cash POS)</p>
                        <p class="text-xl font-extrabold text-slate-800 dark:text-white truncate">Rp {{ number_format($metrics['total_cash_fee'], 0, ',', '.') }}</p>
                        <p class="text-[10px] truncate">
                            Tertahan: <span class="text-amber-600 font-bold">Rp {{ number_format($metrics['total_cash_fee_unsettled'] ?? 0, 0, ',', '.') }}</span>
                            • Lunas: <span class="text-emerald-600 font-bold">Rp {{ number_format($metrics['total_cash_fee_settled'] ?? 0, 0, ',', '.') }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <!-- Filters UI -->
                <x-admin.card padding="p-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                        <div>
                            <label
                                class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Metode
                                Bayar</label>
                            <select wire:model.live="filterPayment"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                                <option value="all">Semua Metode</option>
                                <option value="cash">Tunai (Cash)</option>
                                <option value="non-cash">Non-Tunai</option>
                            </select>
                        </div>
                        <div wire:ignore>
                            <label
                                class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Rentang
                                Tanggal</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
                                </div>
                                <input type="text" x-data x-init="flatpickr($el, {
                                            mode: 'range',
                                            dateFormat: 'Y-m-d',
                                            onChange: function(selectedDates, dateStr) {
                                                $wire.set('filterRange', dateStr);
                                            }
                                        })" placeholder="Pilih rentang tanggal..."
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="flex-1">
                                <label
                                    class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Cari
                                    Transaksi</label>
                                <x-admin.input wire:model.live.debounce.300ms="searchTransaction"
                                    placeholder="Invoice / Nama..." icon="search" />
                            </div>
                            <x-admin.button variant="ghost" icon="rotate-ccw" wire:click="resetFilters" class="mb-0.5"
                                title="Reset Filter"></x-admin.button>
                        </div>
                    </div>
                </x-admin.card>

                @if($this->canSeePaymentTab())
                    @php
                        $unsettledCashCount = \App\Models\Cart::where('event_uid', $this->eventUid)
                            ->where('payment_type', 'cash')
                            ->where('cash_fee_amount', '>', 0)
                            ->where('cash_fee_settled', false)
                            ->whereNull('cash_scan_allowed_at')
                            ->count();
                    @endphp
                    @if($unsettledCashCount > 0)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-2xl text-amber-800 dark:text-amber-200 text-xs">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="shield-alert" class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0"></i>
                                <span>Terdapat <strong>{{ $unsettledCashCount }}</strong> transaksi tunai yang scan tiketnya ditahan sampai biaya layanan diselesaikan dengan Admin.</span>
                            </div>
                            <x-admin.button type="button" wire:click="allowAllCashScan" wire:loading.attr="disabled" size="sm" variant="primary">
                                Izinkan Semua Scan Tunai
                            </x-admin.button>
                        </div>
                    @endif
                @endif

                <x-admin.table title="Daftar Transaksi Terfilter" :headers="['User', 'Invoice', 'Payment', 'Verifikasi', 'Tanggal', 'Aksi']" :count="$transactions->total()">
                    @forelse($transactions as $trx)
                        @php
                            $isCash = strtolower((string) $trx->payment_type) === 'cash';
                            $buyer = $isCash ? $trx->cashBuyer : $trx->users;
                            $buyerName = $isCash
                                ? ($buyer->name ?? 'Data Pembeli Tidak Ditemukan')
                                : ($trx->buyerName() ?: ($buyer->name ?? 'Guest'));
                            $buyerEmail = $isCash
                                ? ($buyer->email ?? '-')
                                : ($trx->buyerEmail() ?: ($buyer->email ?? ''));
                            $isVerified = filled($trx->scanned_at) || (string) $trx->konfirmasi === '1';
                            $verificationClass = $isVerified
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700'
                                : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600';
                        @endphp
                        <tr class="table-row-hover transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-full bg-indigo-50 flex items-center justify-center text-xs font-bold text-indigo-600">
                                        {{ substr($buyerName, 0, 1) }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="font-medium text-slate-800 dark:text-white">{{ $buyerName }}</span>
                                        <span class="text-xs text-slate-500">{{ $buyerEmail }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    class="text-xs font-mono font-bold bg-slate-100 dark:bg-slate-700 px-2 py-1 rounded text-slate-700 dark:text-slate-300">
                                    {{ $trx->invoice }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-col gap-1 items-start">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 border-indigo-200 dark:border-indigo-700">
                                        {{ strtoupper($trx->payment_type ?? 'N/A') }}
                                    </span>
                                    @if($isCash)
                                        @if((int) ($trx->cash_fee_amount ?? 0) > 0)
                                            @if($trx->isCashScanAllowed())
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                                    <i data-lucide="check-circle" class="w-3 h-3"></i> Scan Diizinkan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                                    <i data-lucide="lock" class="w-3 h-3"></i> Scan Ditahan (Fee Rp {{ number_format($trx->cash_fee_amount, 0, ',', '.') }})
                                                </span>
                                                @if($this->canSeePaymentTab())
                                                    <button type="button" wire:click="allowCashScan('{{ $trx->uid }}')" wire:loading.attr="disabled" class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                                        Izinkan Scan
                                                    </button>
                                                @endif
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                                <i data-lucide="check" class="w-3 h-3"></i> Scan Aktif (Bebas Fee)
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $verificationClass }}">
                                    {{ $isVerified ? 'Terverifikasi' : 'Belum Diverifikasi' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">
                                {{ $trx->created_at->format('d M Y, H:i') }}
                            </td>
                            @php
                                $editTrxPayload = [
                                    'uid' => $trx->uid,
                                    'invoice' => $trx->invoice ?? '-',
                                    'paymentType' => strtoupper((string) ($trx->payment_type ?? 'N/A')),
                                    'isCash' => strtolower((string) $trx->payment_type) === 'cash',
                                    'name' => $buyerName === '-' ? '' : $buyerName,
                                    'email' => $buyerEmail === '-' ? '' : $buyerEmail,
                                    'verification' => $isVerified ? 'verified' : 'unverified',
                                ];
                                $rowSubtotal = (int) $trx->hargaCarts->sum(fn ($i) => (int) $i->quantity * (int) $i->harga_ticket);
                                $rowDiscount = (int) $trx->hargaCarts->sum(fn ($i) => (int) ($i->disc ?? 0));
                                $rowVoucher = $trx->hargaCarts->first(fn ($i) => filled($i->voucher))?->voucher;
                                $rowPajak = (int) ($trx->pajak ?? 0);
                                $rowInternetFee = (int) ($trx->internet_fee ?? 0);
                                $detailTrxPayload = [
                                    'invoice' => $trx->invoice ?? '-',
                                    'status' => $trx->status ?? 'SUCCESS',
                                    'isVerified' => $isVerified,
                                    'verifiedDate' => $trx->scanned_at ? $trx->scanned_at->format('d M Y') : '-',
                                    'verifiedTime' => $trx->scanned_at ? $trx->scanned_at->format('H:i:s') : 'Waktu verifikasi tidak tersedia',
                                    'buyerName' => $buyerName,
                                    'buyerEmail' => ($buyerEmail && $buyerEmail !== '-') ? $buyerEmail : 'N/A',
                                    'operatorLabel' => ($trx->payment_type === 'cash' && $trx->users) ? ($trx->users->name.' ('.$trx->users->email.')') : '',
                                    'items' => $trx->hargaCarts->map(fn ($i) => [
                                        'name' => $i->masterHarga->kategori ?? ($i->kategori_harga ?? 'Kategori Dihapus'),
                                        'qty' => (int) $i->quantity,
                                        'price' => (int) $i->harga_ticket,
                                        'total' => (int) $i->quantity * (int) $i->harga_ticket,
                                    ])->values()->all(),
                                    'subtotal' => $rowSubtotal,
                                    'discount' => $rowDiscount,
                                    'voucherCode' => $rowVoucher,
                                    'internetFee' => $rowInternetFee,
                                    'pajak' => $rowPajak,
                                    'pajakPersen' => (int) ($trx->pajak_persen ?? 0),
                                    'paymentType' => strtoupper((string) ($trx->payment_type ?? 'N/A')),
                                    'totalBayar' => $rowSubtotal - $rowDiscount + $rowPajak + $rowInternetFee,
                                    'invoiceUrl' => url('/invoice/'.$trx->uid),
                                ];
                            @endphp
                            <td class="px-5 py-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <x-admin.button type="button"
                                        data-detail-trx="{{ json_encode($detailTrxPayload) }}"
                                        x-on:click="$dispatch('open-transaction-detail-modal', JSON.parse($el.dataset.detailTrx))"
                                        variant="ghost" size="sm" icon="eye" class="text-indigo-600" title="Lihat Detail" />
                                    <x-admin.button type="button"
                                        data-edit-trx="{{ json_encode($editTrxPayload) }}"
                                        x-on:click="$dispatch('open-edit-transaction-modal', JSON.parse($el.dataset.editTrx))"
                                        variant="ghost" size="sm" icon="pencil" class="text-amber-600" title="Edit Transaksi" />
                                    <x-admin.button type="button"
                                        x-on:click="$dispatch('open-modal', {name: 'resend-email-modal'})"
                                        wire:click="confirmResendEmail('{{ $trx->uid }}')"
                                        variant="ghost" size="sm" icon="mail" class="text-emerald-600"
                                        title="Kirim Ulang Email" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <i data-lucide="search-x" class="w-12 h-12 mb-2 opacity-20"></i>
                                    <p>Tidak ada transaksi yang sesuai dengan filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                    <x-slot name="pagination">
                        {{ $transactions->links('components.admin.pagination') }}
                    </x-slot>
                </x-admin.table>
            </div>
        @endif
    </div>

    <!-- Confirm Event Modal -->
    <x-admin.modal name="confirm-event-modal" title="Konfirmasi Event" icon="badge-check">
        <div class="space-y-6">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                Event ini akan disetujui dan langsung diaktifkan agar tiket dapat dijual ke pengguna.
            </p>
            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                Pastikan data event, jadwal, dan kategori tiket sudah benar sebelum melanjutkan.
            </div>
            <div class="flex justify-end gap-3">
                <x-admin.button type="button" x-on:click="show = false" variant="secondary">
                    Batal
                </x-admin.button>
                <x-admin.button type="button" wire:click="confirmEvent" variant="success"
                    wire:loading.attr="disabled" wire:target="confirmEvent"
                    class="disabled:pointer-events-none disabled:opacity-60">
                    <span wire:loading.remove wire:target="confirmEvent" class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        Ya, Konfirmasi
                    </span>
                    <span wire:loading.flex wire:target="confirmEvent" class="items-center gap-2">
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

    <!-- Edit Ticket Modal -->
    <x-admin.modal name="edit-ticket-modal" title="Edit Kategori Tiket" icon="pencil">
        <form wire:submit="updateTicket" class="relative space-y-4">
            <div wire:loading.flex wire:target="updateTicket"
                class="absolute inset-0 z-20 items-center justify-center rounded-2xl bg-white/80 dark:bg-slate-800/80 backdrop-blur-sm">
                <div class="flex flex-col items-center gap-3">
                    <svg class="h-10 w-10 animate-spin text-indigo-600 dark:text-indigo-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                    </svg>
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Menyimpan perubahan...</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama
                    Kategori</label>
                <x-admin.input wire:model="editingHarga.kategori" placeholder="Contoh: VIP, Reguler..." required />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Stok
                        (Qty)</label>
                    <x-admin.input type="number" wire:model="editingHarga.qty" required />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Harga
                        (Rp)</label>
                    <x-admin.input type="number" wire:model="editingHarga.harga" required />
                </div>
            </div>
            @include('livewire.partials.ticket-promo-fields', ['modelPrefix' => 'editingHarga'])
            <div class="flex justify-end gap-3 mt-6">
                <x-admin.button type="button" x-on:click="show = false" variant="ghost"
                    wire:loading.attr="disabled" wire:target="updateTicket"
                    class="disabled:pointer-events-none disabled:opacity-60">
                    Batal
                </x-admin.button>
                <x-admin.button type="submit" variant="primary"
                    wire:loading.attr="disabled" wire:target="updateTicket"
                    class="disabled:pointer-events-none disabled:opacity-60">
                    <span wire:loading.remove wire:target="updateTicket" class="flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Simpan Perubahan
                    </span>
                    <span wire:loading.flex wire:target="updateTicket" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                        </svg>
                        Menyimpan...
                    </span>
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Delete Confirmation Modal -->
    <x-admin.modal-delete name="delete-ticket-modal" title="Hapus Kategori Tiket?"
        message="Data tiket akan dihapus permanen dari sistem. Pastikan Anda sudah memeriksa laporan penjualan sebelum melanjutkan.">
        <x-admin.button type="button" wire:click="deleteTicket" loadingTarget="deleteTicket" variant="danger"
            class="w-full !py-3 shadow-lg shadow-rose-200 dark:shadow-none" icon="trash-2">
            Ya, Hapus Sekarang
        </x-admin.button>
    </x-admin.modal-delete>

    <!-- Forbidden Delete Modal -->
    <x-admin.modal name="forbidden-delete-modal" title="Tidak Dapat Dihapus" icon="alert-triangle">
        <div class="text-center py-4">
            <div
                class="w-16 h-16 bg-amber-50 dark:bg-amber-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-circle" class="w-8 h-8 text-amber-600 dark:text-amber-400"></i>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed mb-6">
                Kategori tiket ini tidak dapat dihapus karena sudah memiliki riwayat **transaksi yang berhasil**.
                Menghapus data ini akan merusak validitas laporan keuangan Anda.
            </p>
            <p
                class="text-xs text-slate-400 bg-slate-50 dark:bg-slate-700/50 p-3 rounded-xl border border-slate-100 dark:border-slate-700">
                Saran: Jika tiket sudah tidak ingin dijual, silakan ubah status menjadi **Nonaktif** melalui tombol
                toggle di tabel.
            </p>
            <div class="mt-8">
                <x-admin.button x-on:click="show = false" variant="secondary" class="w-full">
                    Mengerti, Tutup
                </x-admin.button>
            </div>
        </div>
    </x-admin.modal>

    <!-- Transaction Detail Modal (Instant Alpine.js Open) -->
    @if($activeTab === 'transaksi' || $selectedTransaction)
        @include('livewire.admin.partials.transaction-detail-modal')
    @endif

    <!-- Edit Transaction Modal (Instant Alpine.js Open, Single Server Roundtrip on Save) -->
    @if($activeTab === 'transaksi')
        @include('livewire.admin.partials.edit-transaction-modal')
    @endif

    <!-- Resend Email Confirmation Modal -->
    <x-admin.modal name="resend-email-modal" title="Kirim Ulang Barcode?" icon="mail">
        <div class="text-center py-4">
            <div class="w-16 h-16 bg-emerald-50 dark:bg-emerald-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="mail" class="w-8 h-8 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed mb-6">
                Apakah Anda yakin ingin mengirim ulang barcode tiket ke email pembeli? Pastikan koneksi internet stabil agar proses pengiriman lancar.
            </p>
            <div class="mt-8 flex gap-3">
                <x-admin.button x-on:click="show = false" variant="secondary" class="w-full">
                    Batal
                </x-admin.button>
                <x-admin.button 
                    wire:click="resendEmail" 
                    variant="primary" 
                    class="w-full !bg-emerald-600 hover:!bg-emerald-700 shadow-lg shadow-emerald-200"
                    icon="send"
                >
                    Ya, Kirim Sekarang
                </x-admin.button>
            </div>
        </div>
    </x-admin.modal>

    <script>
        (function () {
            const scheduleLucide = () => {
                if (typeof lucide === 'undefined' || window.__adminLucideScheduled) return;
                window.__adminLucideScheduled = true;
                requestAnimationFrame(() => {
                    window.__adminLucideScheduled = false;
                    lucide.createIcons();
                });
            };

            document.addEventListener('livewire:init', () => {
                Livewire.hook('morph.updated', scheduleLucide);
            });

            document.addEventListener('livewire:navigated', scheduleLucide);
        })();
    </script>
</div>

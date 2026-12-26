<div>
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-slate-800 dark:text-white tracking-tight">{{ $title }}</h1>
            <p class="text-slate-500 dark:text-slate-400">Configure your event details and publishing settings below.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <x-dashboard.contextual-help context="event-form" />
            @if (auth()->user()?->role === 'penyewa')
                <x-admin.button type="button" variant="secondary" x-on:click="$dispatch('replay-tour', { tutorialKey: 'event.setup' })" title="Mulai tur event">
                    Tur Event
                </x-admin.button>
            @endif
            <x-admin.button href="{{ auth()->user()->role === 'admin' ? route('admin.event') : route('dashboard.event') }}" wire:navigate variant="secondary" icon="arrow-left" class="!py-2 !px-4">
                Kembali
            </x-admin.button>
        </div>
    </div>

    @if (session()->has('message'))
        <div
            class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-100 dark:bg-emerald-900/20 dark:border-emerald-500/20 flex items-center gap-3 text-emerald-600 dark:text-emerald-400 animate-in fade-in slide-in-from-top-4 duration-500">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span class="text-sm font-semibold">{{ session('message') }}</span>
        </div>
    @endif

    <form wire:submit.prevent="save" class="space-y-6">
        <x-admin.card padding="p-8">
            <div class="space-y-10">
                <section data-tour="event-info" class="space-y-6">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Informasi Event</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Isi informasi dasar event dan kategori yang sesuai.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-1">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Event</label>
                            <x-admin.input wire:model="event" placeholder="Contoh: Festival Musik Akhir Tahun" required />
                            @error('event') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-1">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Kategori Event</label>
                            <select wire:model="category_id"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all"
                                required>
                                <option value="">Pilih kategori</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Jenis Pendaftaran</label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                @foreach($registrationModeOptions as $mode => $option)
                                    <label class="relative block @if($registrationModeLocked) cursor-not-allowed @else cursor-pointer @endif">
                                        <input
                                            type="radio"
                                            wire:model="registration_mode"
                                            value="{{ $mode }}"
                                            class="sr-only peer"
                                            @disabled($registrationModeLocked)
                                        >
                                        <div
                                            class="relative h-full rounded-2xl border-2 px-4 py-4 pr-9 transition-all duration-200 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800
                                                peer-checked:border-indigo-500 peer-checked:ring-2 peer-checked:ring-indigo-500/40 peer-checked:bg-indigo-50 peer-checked:dark:bg-indigo-950/40
                                                @if($registrationModeLocked)
                                                    @if($mode !== $registration_mode) opacity-50 @endif
                                                @else
                                                    hover:border-indigo-300 hover:dark:border-indigo-500/50 hover:shadow-md peer-checked:hover:border-indigo-600
                                                @endif"
                                        >
                                            <div class="text-sm font-black text-slate-800 dark:text-white">{{ $option['label'] }}</div>
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $option['description'] }}</p>
                                        </div>
                                        @if ($registrationModeLocked)
                                            <span class="pointer-events-none absolute top-3 right-3 inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300 opacity-0 peer-checked:opacity-100 transition-opacity duration-200">
                                                <i data-lucide="check" class="w-3 h-3"></i>
                                                Terpilih
                                            </span>
                                        @else
                                            <span class="pointer-events-none absolute top-3 right-3 inline-flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-white opacity-0 peer-checked:opacity-100 transition-opacity duration-200">
                                                <i data-lucide="check" class="w-4 h-4"></i>
                                            </span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                            @if ($editingEventUid && $registrationModeLocked)
                                <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                    <div class="font-semibold">Jenis pendaftaran saat ini: {{ $currentRegistrationModeLabel }}</div>
                                    <p class="mt-1 text-xs">Jenis pendaftaran tidak dapat diubah karena event sudah memiliki data operasional.</p>
                                </div>
                            @endif
                            @error('registration_mode') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Fasilitas</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach($fasilitasData as $f)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" wire:model="selectedFasilitas" value="{{ $f->id }}"
                                            class="sr-only peer">
                                        <div
                                            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-500 dark:text-slate-400 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-600 transition-all">
                                            {{ $f->name }}
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <section data-tour="event-organizer" class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Informasi Penyelenggara</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Data penyelenggara ini disimpan per event dan tidak mengikuti perubahan profil akun.</p>
                    </div>
                    @php
                        $liteConfig = \App\Models\Event::globalLiteMouConfig();
                    @endphp
                    @if ($liteConfig['enabled'])
                        <div class="mb-6 rounded-2xl border border-indigo-200 dark:border-indigo-700/50 bg-indigo-50/50 dark:bg-indigo-900/20 p-4">
                            <label class="block text-[11px] font-black text-indigo-600 dark:text-indigo-300 uppercase tracking-[0.1em] mb-2">Skema Kerja Sama (MoU)</label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer {{ $mou_tier === 'lite' ? 'border-indigo-500 bg-white dark:bg-slate-800 shadow-sm' : 'border-slate-200 dark:border-slate-700' }}">
                                    <input type="radio" wire:model.live="mou_tier" value="lite" class="mt-1">
                                    <div>
                                        <div class="text-sm font-bold text-slate-800 dark:text-white">Skema Ringan (≤ {{ $liteConfig['max_tickets'] }} Tiket)</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">Tanpa upload surat resmi, KTP, atau PDF MoU. Cukup isi rekening pencairan &amp; setujui syarat digital.</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer {{ $mou_tier === 'full' ? 'border-indigo-500 bg-white dark:bg-slate-800 shadow-sm' : 'border-slate-200 dark:border-slate-700' }}">
                                    <input type="radio" wire:model.live="mou_tier" value="full" class="mt-1">
                                    <div>
                                        <div class="text-sm font-bold text-slate-800 dark:text-white">Skema Reguler (Full MoU)</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">Kuota tiket tak terbatas. Wajib melengkapi dokumen legalitas &amp; Signed MoU PDF.</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Penyelenggara</label>
                            <x-admin.input wire:model="organizer_name" placeholder="Contoh: PT Event Nusantara" required />
                            @error('organizer_name') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Penanggung Jawab</label>
                            <x-admin.input wire:model="responsible_name" placeholder="Contoh: Sawalinto" required />
                            @error('responsible_name') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Jabatan Penanggung Jawab</label>
                            <x-admin.input wire:model="responsible_position" placeholder="Contoh: Project Manager" :required="$mou_tier !== \App\Models\Event::MOU_TIER_LITE" />
                            @error('responsible_position') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nomor HP</label>
                            <x-admin.input wire:model="phone" placeholder="08xxxxxxxxxx" required />
                            @error('phone') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Email</label>
                            <x-admin.input type="email" wire:model="email" placeholder="penyelenggara@example.com" required />
                            @error('email') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Alamat Penyelenggara</label>
                            <x-admin.input wire:model="address" placeholder="Alamat lengkap penyelenggara" :required="$mou_tier !== \App\Models\Event::MOU_TIER_LITE" />
                            @error('address') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                <section data-tour="event-schedule" class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Jadwal Event</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Pastikan urutan waktu penjualan dan pelaksanaan event sudah benar.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div wire:ignore>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Mulai Penjualan Tiket</label>
                            <div class="relative" x-data
                                x-init="flatpickr($refs.startSale, { enableTime: true, dateFormat: 'Y-m-d H:i', time_24hr: true })">
                                <x-admin.input x-ref="startSale" wire:model="start_sale" placeholder="YYYY-MM-DD HH:MM"
                                    icon="calendar" required />
                            </div>
                            @error('start_sale') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div wire:ignore>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Tanggal &amp; Waktu Mulai Event</label>
                            <div class="relative" x-data
                                x-init="flatpickr($refs.eventStart, { enableTime: true, dateFormat: 'Y-m-d H:i', time_24hr: true })">
                                <x-admin.input x-ref="eventStart" wire:model="event_start" placeholder="YYYY-MM-DD HH:MM"
                                    icon="calendar" required />
                            </div>
                            @error('event_start') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div wire:ignore>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Tanggal &amp; Waktu Selesai Event</label>
                            <div class="relative" x-data
                                x-init="flatpickr($refs.eventEnd, { enableTime: true, dateFormat: 'Y-m-d H:i', time_24hr: true })">
                                <x-admin.input x-ref="eventEnd" wire:model="event_end" placeholder="YYYY-MM-DD HH:MM"
                                    icon="calendar" required />
                            </div>
                            @error('event_end') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                <section data-tour="event-bank-account" class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Rekening Pencairan Event</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Rekening ini disimpan khusus untuk event yang sedang Anda buat atau edit.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Bank</label>
                            <x-admin.input wire:model="bank_name" placeholder="Contoh: Bank Central Asia" required />
                            @error('bank_name') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nomor Rekening</label>
                            <x-admin.input wire:model="account_number" placeholder="Contoh: 1234567890" required />
                            @error('account_number') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Pemilik Rekening</label>
                            <x-admin.input wire:model="account_holder_name" placeholder="Contoh: PT Event Nusantara" required />
                            @error('account_holder_name') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Buku Rekening</label>
                            <input type="file" wire:model="bank_book" accept=".pdf,image/jpeg,image/png"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                            @if ($existingBankBookOriginalName)
                                <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    File saat ini: {{ $existingBankBookOriginalName }}
                                </div>
                            @endif
                            <div wire:loading wire:target="bank_book" class="text-indigo-600 text-xs font-semibold mt-2">
                                Mengupload buku rekening...
                            </div>
                            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">Format yang diterima: PDF, JPG, JPEG, PNG. Maksimal 5 MB.</div>
                            @error('bank_book') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                @if ($mou_tier !== \App\Models\Event::MOU_TIER_LITE)
                <section data-tour="event-documents" class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Dokumen Penyelenggara</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Surat penyelenggara event atau seminar disimpan per event dan tetap private.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nomor Surat</label>
                            <x-admin.input wire:model="document_number" placeholder="Contoh: 001/SP-EVENT/VIII/2026" required />
                            @error('document_number') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div wire:ignore>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Tanggal Surat</label>
                            <div class="relative" x-data
                                x-init="flatpickr($refs.documentDate, { dateFormat: 'Y-m-d' })">
                                <x-admin.input x-ref="documentDate" wire:model="document_date" placeholder="YYYY-MM-DD"
                                    icon="calendar" required />
                            </div>
                            @error('document_date') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Surat Penyelenggara Event/Seminar</label>
                            <input type="file" wire:model="organizer_letter" accept=".pdf,image/jpeg,image/png"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                            @if ($existingOrganizerLetterOriginalName)
                                <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    File saat ini: {{ $existingOrganizerLetterOriginalName }}
                                </div>
                            @endif
                            <div wire:loading wire:target="organizer_letter" class="text-indigo-600 text-xs font-semibold mt-2">
                                Mengupload surat penyelenggara...
                            </div>
                            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">Format yang diterima: PDF, JPG, JPEG, PNG. Maksimal 5 MB.</div>
                            @error('organizer_letter') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">KTP / Identitas Penanggung Jawab</label>
                            <input type="file" wire:model="responsible_identity" accept=".pdf,image/jpeg,image/png"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                            @if ($existingResponsibleIdentityOriginalName)
                                <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    File saat ini: {{ $existingResponsibleIdentityOriginalName }}
                                </div>
                            @endif
                            <div wire:loading wire:target="responsible_identity" class="text-indigo-600 text-xs font-semibold mt-2">
                                Mengupload identitas penanggung jawab...
                            </div>
                            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">Format yang diterima: PDF, JPG, JPEG, PNG. Maksimal 5 MB.</div>
                            @error('responsible_identity') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>
                @endif

                <section data-tour="event-location" class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Lokasi Event</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Lengkapi lokasi mulai dari Provinsi, Kabupaten/Kota, Kecamatan, Kelurahan/Desa, hingga detail alamat venue agar data event tersusun rapi.</p>
                    </div>

                    @if ($venueProvinces->isNotEmpty())
                        @php
                            $venueNextStepKey = empty($venue_province_code)
                                ? 'province'
                                : (empty($venue_regency_code)
                                    ? 'regency'
                                    : (empty($venue_district_code)
                                        ? 'district'
                                        : (empty($venue_village_code) ? 'village' : null)));

                            $savedRegionSummary = collect([$venue_village, $venue_district, $venue_city, $venue_province])
                                ->filter(fn ($value) => filled($value))
                                ->implode(', ');

                            $venueRegionFields = [
                                [
                                    'step' => 1,
                                    'key' => 'province',
                                    'wireProp' => 'venue_province_code',
                                    'fallbackErrorProp' => 'venue_province',
                                    'wireKey' => 'venue-region-select-province',
                                    'label' => 'Provinsi',
                                    'helper' => 'Mulai di sini — pilih Provinsi untuk membuka Kabupaten/Kota.',
                                    'placeholder' => 'Cari & Pilih Provinsi...',
                                    'disabledPlaceholder' => 'Cari & Pilih Provinsi...',
                                    'searchPlaceholder' => 'Ketik nama provinsi (mis. Sumatera Utara)...',
                                    'disabled' => false,
                                    'selectedCode' => $venue_province_code,
                                    'options' => $venueProvinces->map(fn ($p) => ['code' => $p->code, 'name' => $p->name])->values()->all(),
                                ],
                                [
                                    'step' => 2,
                                    'key' => 'regency',
                                    'wireProp' => 'venue_regency_code',
                                    'fallbackErrorProp' => 'venue_city',
                                    'wireKey' => 'venue-region-select-regency-' . ($venue_province_code ?: 'none'),
                                    'label' => 'Kabupaten / Kota',
                                    'helper' => empty($venue_province_code) ? 'Terkunci — pilih Provinsi terlebih dahulu.' : count($venueRegencies) . ' kabupaten / kota tersedia.',
                                    'placeholder' => 'Cari & Pilih Kabupaten / Kota...',
                                    'disabledPlaceholder' => 'Menunggu Provinsi dipilih...',
                                    'searchPlaceholder' => 'Ketik nama kabupaten / kota...',
                                    'disabled' => empty($venue_province_code),
                                    'selectedCode' => $venue_regency_code,
                                    'options' => $venueRegencies->map(fn ($r) => ['code' => $r->code, 'name' => $r->name])->values()->all(),
                                ],
                                [
                                    'step' => 3,
                                    'key' => 'district',
                                    'wireProp' => 'venue_district_code',
                                    'fallbackErrorProp' => 'venue_district',
                                    'wireKey' => 'venue-region-select-district-' . ($venue_regency_code ?: 'none'),
                                    'label' => 'Kecamatan',
                                    'helper' => empty($venue_regency_code) ? 'Terkunci — pilih Kabupaten / Kota terlebih dahulu.' : count($venueDistricts) . ' kecamatan tersedia.',
                                    'placeholder' => 'Cari & Pilih Kecamatan...',
                                    'disabledPlaceholder' => 'Menunggu Kabupaten / Kota dipilih...',
                                    'searchPlaceholder' => 'Ketik nama kecamatan...',
                                    'disabled' => empty($venue_regency_code),
                                    'selectedCode' => $venue_district_code,
                                    'options' => $venueDistricts->map(fn ($d) => ['code' => $d->code, 'name' => $d->name])->values()->all(),
                                ],
                                [
                                    'step' => 4,
                                    'key' => 'village',
                                    'wireProp' => 'venue_village_code',
                                    'fallbackErrorProp' => 'venue_village',
                                    'wireKey' => 'venue-region-select-village-' . ($venue_district_code ?: 'none'),
                                    'label' => 'Kelurahan / Desa',
                                    'helper' => empty($venue_district_code) ? 'Terkunci — pilih Kecamatan terlebih dahulu.' : count($venueVillages) . ' kelurahan / desa tersedia.',
                                    'placeholder' => 'Cari & Pilih Kelurahan / Desa...',
                                    'disabledPlaceholder' => 'Menunggu Kecamatan dipilih...',
                                    'searchPlaceholder' => 'Ketik nama kelurahan / desa...',
                                    'disabled' => empty($venue_district_code),
                                    'selectedCode' => $venue_village_code,
                                    'options' => $venueVillages->map(fn ($v) => ['code' => $v->code, 'name' => $v->name])->values()->all(),
                                ],
                            ];
                        @endphp

                        <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/30 p-4 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-200 dark:border-slate-700">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                            <circle cx="12" cy="10" r="3"></circle>
                                        </svg>
                                        <span>Wilayah Lokasi Event</span>
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        Isi berurutan mulai dari <strong class="text-indigo-600 dark:text-indigo-400">1. Provinsi</strong> hingga Kelurahan / Desa.
                                    </p>
                                </div>
                                @if (filled($savedRegionSummary))
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 text-[11px] font-medium text-indigo-700 dark:text-indigo-300 max-w-full">
                                        <span class="shrink-0 text-indigo-500">Tersimpan:</span>
                                        <span class="truncate font-semibold">{{ $savedRegionSummary }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($venueRegionFields as $field)
                                    @php
                                        $fieldOptions = $field['options'];
                                        $selectedOption = collect($fieldOptions)->firstWhere('code', $field['selectedCode']);
                                        $isNextStep = $venueNextStepKey === $field['key'];
                                        $hasFieldError = $errors->has($field['wireProp']) || $errors->has($field['fallbackErrorProp']);
                                    @endphp
                                    <div class="w-full"
                                        wire:key="{{ $field['wireKey'] }}"
                                        x-data="{
                                            open: false,
                                            search: '',
                                            activeIndex: 0,
                                            disabled: @js($field['disabled']),
                                            selectedCode: @js($field['selectedCode']),
                                            selectedName: @js($selectedOption['name'] ?? ''),
                                            options: @js($fieldOptions),
                                            get filteredOptions() {
                                                const q = this.search.trim().toLowerCase();
                                                if (!q) return this.options;
                                                return this.options.filter((item) => item.name.toLowerCase().includes(q));
                                            },
                                            toggle() {
                                                if (this.disabled) return;
                                                this.open ? this.close() : this.showList();
                                            },
                                            showList() {
                                                this.open = true;
                                                this.activeIndex = Math.max(0, this.filteredOptions.findIndex((item) => item.code === this.selectedCode));
                                                this.$nextTick(() => {
                                                    this.$refs.searchInput?.focus();
                                                });
                                            },
                                            close() {
                                                this.open = false;
                                                this.search = '';
                                            },
                                            choose(item) {
                                                this.selectedCode = item ? item.code : null;
                                                this.selectedName = item ? item.name : '';
                                                this.close();
                                                this.$wire.set('{{ $field['wireProp'] }}', item ? item.code : null);
                                            },
                                            moveDown() {
                                                const list = this.filteredOptions;
                                                if (!list.length) return;
                                                this.activeIndex = (this.activeIndex + 1) % list.length;
                                            },
                                            moveUp() {
                                                const list = this.filteredOptions;
                                                if (!list.length) return;
                                                this.activeIndex = (this.activeIndex - 1 + list.length) % list.length;
                                            },
                                            chooseActive() {
                                                const list = this.filteredOptions;
                                                if (list[this.activeIndex]) {
                                                    this.choose(list[this.activeIndex]);
                                                }
                                            }
                                        }"
                                        x-on:click.outside="close()">
                                        <label class="flex items-center gap-2 text-xs font-semibold mb-1.5 uppercase tracking-wider {{ $isNextStep ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-600 dark:text-slate-400' }}">
                                            <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[11px] font-bold {{ !empty($field['selectedCode']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : ($isNextStep ? 'bg-indigo-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-400') }}">
                                                {{ $field['step'] }}
                                            </span>
                                            <span>{{ $field['label'] }}</span>
                                            @if ($isNextStep)
                                                <span class="ml-auto px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 normal-case tracking-normal">
                                                    Pilih sekarang
                                                </span>
                                            @endif
                                        </label>
                                        <div class="relative">
                                            <button type="button"
                                                x-on:click="toggle()"
                                                x-bind:disabled="disabled"
                                                x-bind:aria-expanded="open ? 'true' : 'false'"
                                                aria-haspopup="listbox"
                                                class="w-full px-4 py-2.5 rounded-xl border text-sm flex items-center justify-between gap-2 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 transition {{ $hasFieldError ? 'border-rose-500 ring-1 ring-rose-500 bg-white dark:bg-slate-700' : ($field['disabled'] ? 'border-slate-200 dark:border-slate-600 bg-slate-100 dark:bg-slate-800 opacity-60 cursor-not-allowed' : ($isNextStep ? 'border-indigo-300 dark:border-indigo-600 bg-white dark:bg-slate-700 cursor-pointer shadow-sm' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 cursor-pointer')) }}">
                                                <span class="truncate"
                                                    x-bind:class="selectedName ? 'text-slate-800 dark:text-slate-200 font-medium' : 'text-slate-400 dark:text-slate-400'"
                                                    x-text="selectedName || (disabled ? @js($field['disabledPlaceholder']) : @js($field['placeholder']))">
                                                    {{ $selectedOption['name'] ?? ($field['disabled'] ? $field['disabledPlaceholder'] : $field['placeholder']) }}
                                                </span>
                                                <svg class="w-4 h-4 shrink-0 transition-transform duration-150 {{ $isNextStep ? 'text-indigo-500' : 'text-slate-400' }}"
                                                    x-bind:class="open ? 'rotate-180 text-indigo-500' : ''"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="6 9 12 15 18 9"></polyline>
                                                </svg>
                                            </button>

                                            <div x-show="open && !disabled"
                                                x-cloak
                                                x-on:keydown.escape.stop.prevent="close()"
                                                role="listbox"
                                                class="absolute left-0 right-0 mt-2 z-50 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 shadow-xl overflow-hidden">
                                                <div class="p-2 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                                    <div class="relative flex items-center">
                                                        <svg class="w-4 h-4 text-slate-400 absolute pointer-events-none" style="left: 0.75rem;"
                                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <circle cx="11" cy="11" r="8"></circle>
                                                            <path d="m21 21-4.3-4.3"></path>
                                                        </svg>
                                                        <input type="text"
                                                            x-ref="searchInput"
                                                            x-model="search"
                                                            x-on:input="activeIndex = 0"
                                                            x-on:keydown.arrow-down.prevent="moveDown()"
                                                            x-on:keydown.arrow-up.prevent="moveUp()"
                                                            x-on:keydown.enter.prevent="chooseActive()"
                                                            placeholder="{{ $field['searchPlaceholder'] }}"
                                                            style="padding-left: 2.25rem; padding-right: 2rem;"
                                                            class="w-full py-2 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                        <button type="button"
                                                            x-show="search.length > 0"
                                                            x-on:click="search = ''; activeIndex = 0; $nextTick(() => $refs.searchInput?.focus())"
                                                            style="right: 0.5rem;"
                                                            class="absolute p-1 rounded text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
                                                            aria-label="Hapus pencarian">
                                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M18 6 6 18"></path>
                                                                <path d="m6 6 12 12"></path>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="overflow-y-auto py-1" style="max-height: 15rem;">
                                                    <template x-for="(item, idx) in filteredOptions" :key="item.code">
                                                        <button type="button"
                                                            role="option"
                                                            x-bind:aria-selected="selectedCode === item.code ? 'true' : 'false'"
                                                            x-on:click="choose(item)"
                                                            x-on:mouseenter="activeIndex = idx"
                                                            x-bind:class="{
                                                                'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 font-semibold': selectedCode === item.code,
                                                                'bg-slate-100 dark:bg-slate-700 text-slate-900 dark:text-white': selectedCode !== item.code && activeIndex === idx,
                                                                'text-slate-700 dark:text-slate-200': selectedCode !== item.code && activeIndex !== idx
                                                            }"
                                                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer">
                                                            <span class="truncate" x-text="item.name"></span>
                                                            <svg x-show="selectedCode === item.code" class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400"
                                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <polyline points="20 6 9 17 4 12"></polyline>
                                                            </svg>
                                                        </button>
                                                    </template>

                                                    <div x-show="filteredOptions.length === 0" class="py-6 px-3 text-center text-xs text-slate-400">
                                                        Data tidak ditemukan.
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <p class="mt-1 text-[11px] {{ $isNextStep ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-slate-400 dark:text-slate-500' }}">
                                            {{ $field['helper'] }}
                                        </p>
                                        @error($field['wireProp'])
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @else
                                            @error($field['fallbackErrorProp'])
                                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @if ($venueProvinces->isEmpty())
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Provinsi</label>
                                <x-admin.input wire:model="venue_province" placeholder="Contoh: DKI Jakarta" required />
                                @error('venue_province') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Kota/Kabupaten</label>
                                <x-admin.input wire:model="venue_city" placeholder="Contoh: Jakarta Pusat" required />
                                @error('venue_city') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Nama Venue</label>
                            <x-admin.input wire:model="venue_name" placeholder="Contoh: Istora Senayan" icon="map-pin" required />
                            @error('venue_name') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Alamat Lengkap Venue</label>
                            <x-admin.input wire:model="venue_address" placeholder="Contoh: Jl. Pintu Satu Senayan No. 1 (Jalan / Gedung / Patokan)" icon="map-pin" required />
                            @error('venue_address') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Link Google Maps</label>
                            <x-admin.input wire:model="map" placeholder="https://maps.google.com/..." icon="link" />
                            @error('map') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                <section class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Pajak</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Pajak ini dibebankan ke pembeli tiket dan tetap disimpan pada field pajak event existing.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Pajak Tiket (%)</label>
                            <div class="relative">
                                <x-admin.input type="number" wire:model="fee" min="0" max="100" placeholder="15" />
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                    <span class="text-slate-400 font-bold">%</span>
                                </div>
                            </div>
                            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">Pajak yang dibebankan ke pembeli.</div>
                            @error('fee') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                <section class="space-y-6 border-t border-slate-100 dark:border-slate-700 pt-8">
                    <div>
                        <h2 class="text-lg font-black text-slate-800 dark:text-white">Cover &amp; Deskripsi</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Lengkapi visual event dan deskripsi utama untuk halaman event.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Cover Event</label>
                            <div x-data="{ isDragging: false }" @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="isDragging = false; $refs.fileInput.files = $event.dataTransfer.files; $refs.fileInput.dispatchEvent(new Event('change'))"
                                class="relative w-full aspect-[16/5] border-2 border-dashed rounded-3xl flex flex-col items-center justify-center transition-all duration-300"
                                :class="isDragging ? 'border-indigo-500 bg-indigo-50/50' : 'border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50'">
                                @if ($cover)
                                    <img src="{{ $cover->temporaryUrl() }}"
                                        class="absolute inset-0 w-full h-full object-cover rounded-3xl">
                                    <div
                                        class="absolute inset-0 bg-black/40 rounded-3xl flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                        <x-admin.button type="button" @click="$refs.fileInput.click()" variant="secondary"
                                            size="sm">Change Image</x-admin.button>
                                    </div>
                                @elseif ($existingCover)
                                    <img src="{{ asset('storage/cover/' . $existingCover) }}"
                                        class="absolute inset-0 w-full h-full object-cover rounded-3xl">
                                    <div
                                        class="absolute inset-0 bg-black/40 rounded-3xl flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                        <x-admin.button type="button" @click="$refs.fileInput.click()" variant="secondary"
                                            size="sm">Change Image</x-admin.button>
                                    </div>
                                @else
                                    <div class="text-center p-8">
                                        <div
                                            class="w-16 h-16 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 flex items-center justify-center mx-auto mb-4">
                                            <i data-lucide="upload-cloud" class="w-8 h-8 text-indigo-600"></i>
                                        </div>
                                        <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-1">Click or drag and drop to upload</h3>
                                        <p class="text-sm text-slate-500">PNG, JPG or WEBP (Recommended 1600x900px)</p>
                                    </div>
                                @endif
                                <input type="file" x-ref="fileInput" wire:model="cover" accept="image/png,image/jpeg,image/webp"
                                    class="absolute inset-0 opacity-0 cursor-pointer">
                            </div>
                            <div wire:loading wire:target="cover" class="text-indigo-600 text-xs font-semibold mt-2">
                                Mengupload cover...
                            </div>
                            @error('cover') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.1em] mb-2">Deskripsi Event</label>
                            <div wire:ignore
                                class="event-quill-wrapper rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 overflow-hidden shadow-sm transition-all focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500"
                                x-data="{
                                    quill: null,
                                    initEditor(attempts = 0) {
                                        if (typeof Quill === 'undefined') {
                                            if (attempts < 40) {
                                                setTimeout(() => this.initEditor(attempts + 1), 50);
                                            }
                                            return;
                                        }
                                        if (this.quill) return;

                                        this.quill = new Quill(this.$refs.editor, {
                                            theme: 'snow',
                                            placeholder: 'Tulis deskripsi lengkap event, rundown, syarat & ketentuan pengunjung...',
                                            modules: {
                                                toolbar: [
                                                    [{ 'header': [2, 3, false] }],
                                                    ['bold', 'italic', 'underline', 'strike'],
                                                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                                                    ['blockquote', 'link', 'clean']
                                                ]
                                            }
                                        });

                                        const initialValue = (this.$refs.initialDeskripsi?.value || '').trim();
                                        if (initialValue !== '') {
                                            this.quill.clipboard.dangerouslyPasteHTML(initialValue);
                                        }

                                        const syncDeskripsi = () => {
                                            const isEmpty = this.quill.getText().trim() === ''
                                                && !this.quill.root.querySelector('img, video, iframe');
                                            const html = isEmpty ? '' : this.quill.root.innerHTML;
                                            if (this.$refs.initialDeskripsi) {
                                                this.$refs.initialDeskripsi.value = html;
                                            }
                                            this.$wire.set('deskripsi', html, false);
                                        };

                                        this.quill.on('text-change', syncDeskripsi);
                                    },
                                    init() {
                                        this.initEditor();
                                    }
                                }">
                                <textarea x-ref="initialDeskripsi" class="hidden" aria-hidden="true">{{ $deskripsi }}</textarea>
                                <div x-ref="editor" class="event-quill-editor"></div>
                            </div>
                            @error('deskripsi') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex items-center justify-end gap-4 pt-6 border-t border-slate-100 dark:border-slate-700"
                x-data="{
                    updated: false,
                    updatedTimer: null,
                    markUpdated() {
                        this.updated = true;
                        clearTimeout(this.updatedTimer);
                        this.updatedTimer = setTimeout(() => { this.updated = false; }, 1500);
                    }
                }"
                x-on:event-updated.window="markUpdated()">
                <x-admin.button type="button" onclick="history.back()" variant="ghost">Cancel</x-admin.button>
                <x-admin.button type="submit" variant="primary" icon="check-circle" loadingTarget="cover,save"
                    x-bind:style="updated ? 'background-color: #059669; border-color: #059669;' : ''"
                    class="shadow-lg shadow-indigo-200 dark:shadow-none">
                    @if ($editingEventUid)
                        <span x-show="!updated">Update Event</span>
                        <span x-show="updated" x-cloak>Berhasil Update!</span>
                    @else
                        Submit Event For Approval
                    @endif
                </x-admin.button>
            </div>
        </x-admin.card>
    </form>

    @if (auth()->user()?->role === 'penyewa' && $eventTourSteps !== [])
        <livewire:tutorials.interactive-tour tutorial-key="event.setup" :steps="$eventTourSteps" />
    @endif

    <!-- Quill Editor Assets -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <style>
        .event-quill-wrapper .ql-toolbar.ql-snow {
            border: 0 !important;
            border-bottom: 1px solid #e2e8f0 !important;
            background: #f8fafc;
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            font-family: inherit;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
            margin-right: 10px;
            padding-right: 10px;
            border-right: 1px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            gap: 2px;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow .ql-formats:last-child {
            margin-right: 0;
            padding-right: 0;
            border-right: 0;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow button,
        .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label {
            border-radius: 8px;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow button:hover,
        .event-quill-wrapper .ql-toolbar.ql-snow button.ql-active,
        .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label:hover,
        .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label.ql-active {
            background-color: rgba(79, 70, 229, 0.1);
            color: #4f46e5;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-stroke,
        .event-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-stroke,
        .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label:hover .ql-stroke,
        .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label.ql-active .ql-stroke {
            stroke: #4f46e5;
        }

        .event-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-fill,
        .event-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-fill {
            fill: #4f46e5;
        }

        .event-quill-wrapper .ql-container.ql-snow {
            border: 0 !important;
            font-family: inherit;
            font-size: 0.9375rem;
        }

        .event-quill-wrapper .ql-editor {
            min-height: 260px;
            padding: 18px 20px;
            line-height: 1.7;
            color: #1e293b;
        }

        .event-quill-wrapper .ql-editor.ql-blank::before {
            left: 20px;
            right: 20px;
            font-style: normal;
            color: #94a3b8;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow {
            background: rgba(15, 23, 42, 0.6);
            border-bottom-color: #334155 !important;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
            border-right-color: #334155;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow .ql-stroke {
            stroke: #cbd5e1;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow .ql-fill {
            fill: #cbd5e1;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker {
            color: #cbd5e1;
        }

        .dark .event-quill-wrapper .ql-toolbar.ql-snow .ql-picker-options {
            background-color: #1e293b;
            border-color: #334155;
            border-radius: 10px;
        }

        .dark .event-quill-wrapper .ql-editor {
            color: #f1f5f9;
        }

        .dark .event-quill-wrapper .ql-editor.ql-blank::before {
            color: #64748b;
        }
    </style>
</div>

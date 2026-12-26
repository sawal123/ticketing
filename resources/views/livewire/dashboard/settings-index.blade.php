<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Pengaturan Akun</h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm">Kelola profil, keamanan, dan rekening bank Anda.</p>
        </div>
    </div>

    <!-- Alert Session -->
    @if (session()->has('success'))
        <div class="bg-emerald-100 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl relative mb-6 flex items-center gap-3"
            role="alert">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span class="block sm:inline text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl relative mb-6 flex items-center gap-3"
            role="alert">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span class="block sm:inline text-sm font-medium">{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Sidebar Tabs -->
        <div class="lg:col-span-1 space-y-2">
            <button wire:click="setTab('profile')"
                class="w-full flex items-center cursor-pointer gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'profile' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="user" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Profil</span>
            </button>
            <button wire:click="setTab('security')"
                class="w-full flex items-center cursor-pointer gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'security' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="lock" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Keamanan</span>
            </button>
            <button wire:click="setTab('bank')"
                class="w-full flex items-center cursor-pointer gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'bank' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="credit-card" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Rekening Bank</span>
            </button>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-3 relative min-h-[400px]">
            <!-- Loading State -->
            <div wire:loading wire:target="setTab"
                class="absolute inset-0 z-50 bg-slate-50/50 dark:bg-slate-900/50 backdrop-blur-sm flex flex-col items-center justify-center rounded-2xl transition-all duration-300">
                <div class="flex flex-col items-center justify-center space-y-4">
                    <div class="relative">
                        <div class="w-12 h-12 border-4 border-indigo-100 dark:border-slate-700 rounded-full"></div>
                        <div
                            class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin absolute inset-0">
                        </div>
                    </div>
                    <p class="text-sm text-slate-500 dark:text-slate-400 font-medium animate-pulse">Menyiapkan
                        pengaturan...</p>
                </div>
            </div>

            <div wire:loading.remove wire:target="setTab">
                @if ($activeTab === 'profile')
                    <x-admin.card title="Informasi Profil" icon="user">
                        <form wire:submit.prevent="updateProfile" class="space-y-6">
                            <div class="flex flex-col md:flex-row items-center gap-6">
                                <div class="relative group">
                                    <div
                                        class="w-24 h-24 rounded-full overflow-hidden bg-slate-100 dark:bg-slate-700 border-2 border-slate-200 dark:border-slate-600">
                                        @if ($new_gambar)
                                            <img src="{{ $new_gambar->temporaryUrl() }}"
                                                class="w-full h-full object-cover">
                                        @elseif ($gambar)
                                            <img src="{{ asset('storage/user/' . $gambar) }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                <i data-lucide="user" class="w-10 h-10"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <label for="profile-photo"
                                        class="absolute bottom-0 right-0 w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center text-white cursor-pointer hover:bg-indigo-700 transition-colors shadow-lg">
                                        <i data-lucide="camera" class="w-4 h-4"></i>
                                        <input type="file" id="profile-photo" wire:model="new_gambar" class="hidden"
                                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    </label>
                                </div>
                                <div class="flex-1 text-center md:text-left">
                                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">{{ $name }}
                                    </h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $email }}</p>
                                    <p
                                        class="text-xs text-indigo-600 dark:text-indigo-400 mt-1 font-medium uppercase tracking-wider">
                                        {{ auth()->user()->role }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <x-admin.input label="Nama Lengkap" wire:model="name" placeholder="Nama Lengkap"
                                    error="{{ $errors->first('name') }}" />
                                <x-admin.input label="Alamat Email" wire:model="email" type="email"
                                    placeholder="email@example.com" readonly />
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <x-admin.input label="Nomor WhatsApp" wire:model="nomor" placeholder="08123456789"
                                    error="{{ $errors->first('nomor') }}" />
                                <x-admin.input label="Tanggal Lahir" wire:model="birthday" type="date"
                                    error="{{ $errors->first('birthday') }}" />
                                <div class="w-full">
                                    <label
                                        class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 uppercase tracking-wider">
                                        Jenis Kelamin
                                    </label>
                                    <select wire:model="gender"
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-200">
                                        <option value="">Pilih Jenis Kelamin</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                    @error('gender')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            @php
                                $nextStepKey = empty($province_code)
                                    ? 'province'
                                    : (empty($regency_code)
                                        ? 'regency'
                                        : (empty($district_code)
                                            ? 'district'
                                            : (empty($village_code) ? 'village' : null)));

                                $regionFields = [
                                    [
                                        'step' => 1,
                                        'key' => 'province',
                                        'wireProp' => 'province_code',
                                        'wireKey' => 'region-select-province',
                                        'label' => 'Provinsi',
                                        'helper' => 'Mulai di sini — pilih Provinsi untuk membuka Kabupaten/Kota.',
                                        'placeholder' => 'Cari & Pilih Provinsi...',
                                        'disabledPlaceholder' => 'Cari & Pilih Provinsi...',
                                        'searchPlaceholder' => 'Ketik nama provinsi (mis. Sumatera Utara)...',
                                        'disabled' => false,
                                        'selectedCode' => $province_code,
                                        'options' => $provinces->map(fn ($p) => ['code' => $p->code, 'name' => $p->name])->values()->all(),
                                    ],
                                    [
                                        'step' => 2,
                                        'key' => 'regency',
                                        'wireProp' => 'regency_code',
                                        'wireKey' => 'region-select-regency-' . ($province_code ?: 'none'),
                                        'label' => 'Kabupaten / Kota',
                                        'helper' => empty($province_code) ? 'Terkunci — pilih Provinsi terlebih dahulu.' : count($regencies) . ' kabupaten / kota tersedia.',
                                        'placeholder' => 'Cari & Pilih Kabupaten / Kota...',
                                        'disabledPlaceholder' => 'Menunggu Provinsi dipilih...',
                                        'searchPlaceholder' => 'Ketik nama kabupaten / kota...',
                                        'disabled' => empty($province_code),
                                        'selectedCode' => $regency_code,
                                        'options' => $regencies->map(fn ($r) => ['code' => $r->code, 'name' => $r->name])->values()->all(),
                                    ],
                                    [
                                        'step' => 3,
                                        'key' => 'district',
                                        'wireProp' => 'district_code',
                                        'wireKey' => 'region-select-district-' . ($regency_code ?: 'none'),
                                        'label' => 'Kecamatan',
                                        'helper' => empty($regency_code) ? 'Terkunci — pilih Kabupaten / Kota terlebih dahulu.' : count($districts) . ' kecamatan tersedia.',
                                        'placeholder' => 'Cari & Pilih Kecamatan...',
                                        'disabledPlaceholder' => 'Menunggu Kabupaten / Kota dipilih...',
                                        'searchPlaceholder' => 'Ketik nama kecamatan...',
                                        'disabled' => empty($regency_code),
                                        'selectedCode' => $district_code,
                                        'options' => $districts->map(fn ($d) => ['code' => $d->code, 'name' => $d->name])->values()->all(),
                                    ],
                                    [
                                        'step' => 4,
                                        'key' => 'village',
                                        'wireProp' => 'village_code',
                                        'wireKey' => 'region-select-village-' . ($district_code ?: 'none'),
                                        'label' => 'Kelurahan / Desa',
                                        'helper' => empty($district_code) ? 'Terkunci — pilih Kecamatan terlebih dahulu.' : count($villages) . ' kelurahan / desa tersedia.',
                                        'placeholder' => 'Cari & Pilih Kelurahan / Desa...',
                                        'disabledPlaceholder' => 'Menunggu Kecamatan dipilih...',
                                        'searchPlaceholder' => 'Ketik nama kelurahan / desa...',
                                        'disabled' => empty($district_code),
                                        'selectedCode' => $village_code,
                                        'options' => $villages->map(fn ($v) => ['code' => $v->code, 'name' => $v->name])->values()->all(),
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
                                            <span>Wilayah Domisili</span>
                                        </h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Isi berurutan mulai dari <strong class="text-indigo-600 dark:text-indigo-400">1. Provinsi</strong> hingga Kelurahan / Desa.
                                        </p>
                                    </div>
                                    @if (filled($kota) && $kota !== '-')
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 text-[11px] font-medium text-indigo-700 dark:text-indigo-300 max-w-full">
                                            <span class="shrink-0 text-indigo-500">Tersimpan:</span>
                                            <span class="truncate font-semibold">{{ $kota }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach ($regionFields as $field)
                                        @php
                                            $fieldOptions = $field['options'];
                                            $selectedOption = collect($fieldOptions)->firstWhere('code', $field['selectedCode']);
                                            $isNextStep = $nextStepKey === $field['key'];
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
                                                    class="w-full px-4 py-2.5 rounded-xl border text-sm flex items-center justify-between gap-2 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 transition {{ $errors->has($field['wireProp']) ? 'border-rose-500 ring-1 ring-rose-500 bg-white dark:bg-slate-700' : ($field['disabled'] ? 'border-slate-200 dark:border-slate-600 bg-slate-100 dark:bg-slate-800 opacity-60 cursor-not-allowed' : ($isNextStep ? 'border-indigo-300 dark:border-indigo-600 bg-white dark:bg-slate-700 cursor-pointer shadow-sm' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 cursor-pointer')) }}">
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
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="w-full">
                                <label
                                    class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 uppercase tracking-wider">
                                    Alamat Lengkap
                                </label>
                                <textarea wire:model="alamat" rows="3"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-200"
                                    placeholder="Alamat Lengkap..."></textarea>
                                @error('alamat')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end"
                                x-data="{
                                    saved: false,
                                    savedTimer: null,
                                    markSaved() {
                                        this.saved = true;
                                        clearTimeout(this.savedTimer);
                                        this.savedTimer = setTimeout(() => { this.saved = false; }, 1000);
                                    }
                                }"
                                x-on:profile-saved.window="markSaved()">
                                <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="updateProfile"
                                    x-bind:style="saved ? 'background-color: #059669; border-color: #059669;' : ''">
                                    <span wire:loading.remove wire:target="updateProfile" class="inline-flex items-center gap-1.5">
                                        <span x-show="!saved">Simpan Perubahan</span>
                                        <span x-show="saved" x-cloak class="inline-flex items-center gap-1.5">
                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            <span>Tersimpan</span>
                                        </span>
                                    </span>
                                    <span wire:loading.flex wire:target="updateProfile" class="items-center gap-2">
                                        <svg class="w-4 h-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 12a9 9 0 1 1-6.219-8.56"></path>
                                        </svg>
                                        <span>Memproses...</span>
                                    </span>
                                </x-admin.button>
                            </div>
                        </form>
                    </x-admin.card>
                @endif

                @if ($activeTab === 'security')
                    <x-admin.card title="Keamanan Akun" icon="lock">
                        <form wire:submit.prevent="updatePassword" class="space-y-6">
                            <div class="max-w-md space-y-4">
                                <x-admin.input label="Password Saat Ini" wire:model="current_password"
                                    type="password" revealable placeholder="••••••••"
                                    error="{{ $errors->first('current_password') }}" />
                                <hr class="border-slate-100 dark:border-slate-700 my-4">
                                <x-admin.input label="Password Baru" wire:model="new_password" type="password"
                                    revealable placeholder="••••••••" error="{{ $errors->first('new_password') }}" />
                                <x-admin.input label="Konfirmasi Password Baru" wire:model="new_password_confirmation"
                                    type="password" revealable placeholder="••••••••" />
                            </div>

                            <div class="flex justify-end">
                                <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                    <span wire:loading.remove>Update Password</span>
                                    <span wire:loading.flex class="items-center gap-2">
                                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                        Memproses...
                                    </span>
                                </x-admin.button>
                            </div>
                        </form>
                    </x-admin.card>
                @endif

                @if ($activeTab === 'bank')
                    <div class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Rekening Bank</h3>
                            <x-admin.button wire:click="openBankModal" icon="plus" variant="primary"
                                loading-target="openBankModal" :disabled="count($banks) >= 1"
                                title="{{ count($banks) >= 1 ? 'Maksimal 1 rekening diperbolehkan' : 'Tambah Bank' }}"
                                class="{{ count($banks) >= 1 ? 'opacity-50 cursor-not-allowed' : '' }}">
                                Tambah Bank
                            </x-admin.button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @forelse($banks as $bank)
                                <div
                                    class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 relative group overflow-hidden shadow-sm hover:shadow-md transition-all duration-300">
                                    <div
                                        class="absolute top-0 right-0 w-24 h-24 bg-indigo-50 dark:bg-indigo-900/10 rounded-bl-full -mr-10 -mt-10 transition-transform duration-500 group-hover:scale-110">
                                    </div>

                                    <div class="flex justify-between items-start relative z-10">
                                        <div class="space-y-1">
                                            <p
                                                class="text-xs font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-widest">
                                                {{ $bank->bank }}</p>
                                            <h4 class="text-xl font-mono font-bold text-slate-800 dark:text-white">
                                                {{ $bank->norek }}</h4>
                                            <p class="text-sm text-slate-500 dark:text-slate-400 font-medium">
                                                {{ $bank->nama }}</p>
                                        </div>
                                        <div class="flex gap-1">
                                            <button wire:click="openBankModal({{ $bank->id }})"
                                                class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded-xl transition-colors">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                                            </button>
                                            <x-admin.button wire:click="confirmDeleteBank({{ $bank->id }})"
                                                variant="ghost" size="sm" icon="trash-2"
                                                loading-target="confirmDeleteBank({{ $bank->id }})"
                                                class="!p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/20"
                                                title="Hapus Rekening" />
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div
                                    class="col-span-full py-12 flex flex-col items-center justify-center bg-slate-50 dark:bg-slate-800/50 rounded-3xl border-2 border-dashed border-slate-200 dark:border-slate-700">
                                    <div
                                        class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-2xl flex items-center justify-center text-slate-300 dark:text-slate-600 mb-4">
                                        <i data-lucide="credit-card" class="w-8 h-8"></i>
                                    </div>
                                    <h4 class="text-slate-800 dark:text-white font-bold">Belum Ada Rekening</h4>
                                    <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Tambahkan rekening bank
                                        Anda untuk melakukan penarikan saldo.</p>
                                    <x-admin.button wire:click="openBankModal" icon="plus" variant="primary"
                                        size="sm" loading-target="openBankModal" class="mt-5">
                                        Tambah Rekening
                                    </x-admin.button>
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bank Modal -->
    <x-admin.modal name="bank-modal" title="{{ $isEditBank ? 'Edit Rekening Bank' : 'Tambah Rekening Bank' }}"
        icon="credit-card">
        <form wire:submit.prevent="saveBank" class="space-y-4">
            @php
                $bankOptions = $available_banks
                    ->pluck('name')
                    ->map(fn ($name) => trim((string) $name))
                    ->filter()
                    ->unique(fn ($name) => mb_strtoupper($name))
                    ->values();

                if ($bankOptions->isEmpty()) {
                    $bankOptions = collect(['BCA', 'BNI', 'BRI', 'Mandiri', 'CIMB Niaga', 'Permata']);
                }

                if ($bank_name && ! $bankOptions->contains(fn ($name) => mb_strtoupper($name) === mb_strtoupper(trim((string) $bank_name)))) {
                    $bankOptions = collect([trim((string) $bank_name)])->merge($bankOptions)->values();
                }
            @endphp

            <div class="w-full"
                wire:key="settings-bank-combobox"
                x-data="{
                    open: false,
                    search: '',
                    activeIndex: 0,
                    selected: @entangle('bank_name'),
                    banks: @js($bankOptions->values()->all()),
                    get filteredBanks() {
                        const q = this.search.trim().toLowerCase();
                        if (!q) return this.banks;
                        return this.banks.filter((b) => b.toLowerCase().includes(q));
                    },
                    toggle() {
                        this.open ? this.close() : this.showList();
                    },
                    showList() {
                        this.open = true;
                        this.activeIndex = Math.max(0, this.filteredBanks.indexOf(this.selected));
                        this.$nextTick(() => {
                            this.$refs.bankSearchInput?.focus();
                        });
                    },
                    close() {
                        this.open = false;
                        this.search = '';
                    },
                    selectBank(bank) {
                        this.selected = bank;
                        this.close();
                    },
                    moveDown() {
                        const list = this.filteredBanks;
                        if (!list.length) return;
                        this.activeIndex = (this.activeIndex + 1) % list.length;
                    },
                    moveUp() {
                        const list = this.filteredBanks;
                        if (!list.length) return;
                        this.activeIndex = (this.activeIndex - 1 + list.length) % list.length;
                    },
                    selectActive() {
                        const list = this.filteredBanks;
                        if (list[this.activeIndex]) {
                            this.selectBank(list[this.activeIndex]);
                        }
                    }
                }"
                x-on:open-modal.window="if (($event.detail?.name || $event.detail?.[0]?.name) === 'bank-modal') { open = false; search = ''; activeIndex = 0; }"
                x-on:click.outside="close()">
                <label
                    class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 uppercase tracking-wider">
                    Nama Bank
                </label>

                <div class="relative">
                    <button type="button"
                        x-on:click="toggle()"
                        x-bind:aria-expanded="open ? 'true' : 'false'"
                        aria-haspopup="listbox"
                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('bank_name') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-200 dark:border-slate-600' }} bg-slate-50 dark:bg-slate-700 text-sm flex items-center justify-between gap-2 text-left cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <span class="truncate"
                            x-bind:class="selected ? 'text-slate-800 dark:text-slate-200 font-medium' : 'text-slate-400 dark:text-slate-400'"
                            x-text="selected || 'Pilih Bank'">
                            {{ $bank_name ?: 'Pilih Bank' }}
                        </span>
                        <svg class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-150"
                            x-bind:class="open ? 'rotate-180 text-indigo-500' : ''"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>

                    <div x-show="open"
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
                                    x-ref="bankSearchInput"
                                    x-model="search"
                                    x-on:input="activeIndex = 0"
                                    x-on:keydown.arrow-down.prevent="moveDown()"
                                    x-on:keydown.arrow-up.prevent="moveUp()"
                                    x-on:keydown.enter.prevent="selectActive()"
                                    placeholder="Cari nama bank (mis. BCA, Mandiri, BRI)..."
                                    style="padding-left: 2.25rem; padding-right: 2rem;"
                                    class="w-full py-2 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <button type="button"
                                    x-show="search.length > 0"
                                    x-on:click="search = ''; activeIndex = 0; $nextTick(() => $refs.bankSearchInput?.focus())"
                                    style="right: 0.5rem;"
                                    class="absolute p-1 rounded text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                                    aria-label="Hapus pencarian">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-y-auto py-1" style="max-height: 15rem;">
                            <template x-for="(bank, idx) in filteredBanks" :key="bank">
                                <button type="button"
                                    role="option"
                                    x-bind:aria-selected="selected === bank ? 'true' : 'false'"
                                    x-on:click="selectBank(bank)"
                                    x-on:mouseenter="activeIndex = idx"
                                    x-bind:class="{
                                        'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 font-semibold': selected === bank,
                                        'bg-slate-100 dark:bg-slate-700 text-slate-900 dark:text-white': selected !== bank && activeIndex === idx,
                                        'text-slate-700 dark:text-slate-200': selected !== bank && activeIndex !== idx
                                    }"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer">
                                    <span class="truncate" x-text="bank"></span>
                                    <svg x-show="selected === bank" class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </button>
                            </template>

                            <div x-show="filteredBanks.length === 0" class="py-6 px-3 text-center text-xs text-slate-400">
                                Bank tidak ditemukan.
                            </div>
                        </div>
                    </div>
                </div>

                @error('bank_name')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <x-admin.input label="Nomor Rekening" wire:model="nomor_rekening" placeholder="Contoh: 1234567890"
                error="{{ $errors->first('nomor_rekening') }}" />
            <x-admin.input label="Nama Pemilik Rekening" wire:model="nama_rekening" placeholder="Contoh: Jhon Doe"
                error="{{ $errors->first('nama_rekening') }}" />
            <x-admin.input label="Password Saat Ini" wire:model="bank_current_password" type="password" revealable
                placeholder="Konfirmasi password akun" error="{{ $errors->first('bank_current_password') }}" />

            <div class="flex justify-end gap-3 pt-4">
                <x-admin.button type="button" variant="secondary" x-on:click="show = false">
                    Batal
                </x-admin.button>
                <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove>
                        {{ $isEditBank ? 'Simpan Perubahan' : 'Tambah Rekening' }}
                    </span>
                    <span wire:loading.flex class="items-center gap-2">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                        Memproses...
                    </span>
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Delete Bank Confirmation Modal -->
    <x-admin.modal-delete name="delete-bank-modal" title="Hapus Rekening Bank?"
        message="Rekening bank ini akan dihapus dari akun Anda. Anda perlu menambahkan rekening kembali sebelum mengajukan penarikan saldo.">
        <div class="mb-4">
            <label
                class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Masukkan
                password saat ini untuk menghapus rekening</label>
            <x-admin.input wire:model.defer="deleteBankPassword" type="password" placeholder="Password saat ini"
                error="{{ $errors->first('deleteBankPassword') }}" />
            @error('deleteBankPassword')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>
        <x-admin.button wire:click="deleteBank" variant="danger" icon="trash-2" loading-target="deleteBank"
            class="w-full !py-3">
            Ya, Hapus Rekening
        </x-admin.button>
    </x-admin.modal-delete>
</div>

<div>
    <!-- Flatpickr Integration -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    @php
        $helpContext = match ($activeTab) {
            'tiket' => 'event-ticket',
            'mou' => 'event-mou',
            'transaksi' => 'event-transaction',
            default => 'event-detail',
        };
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex text-sm text-slate-500 mb-1" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2">
                    <li><a href="{{ route('dashboard.event') }}" wire:navigate class="hover:text-indigo-600">Event</a>
                    </li>
                    <li><i data-lucide="chevron-right" class="w-3 h-3"></i></li>
                    <li class="text-slate-800 dark:text-white font-medium">Detail</li>
                </ol>
            </nav>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $event->event }}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <x-dashboard.contextual-help :context="$helpContext" />
            @if (auth()->user()?->role === 'penyewa' && $activeTab === 'tiket')
                <x-admin.button type="button" variant="secondary" x-on:click="$dispatch('replay-tour', { tutorialKey: 'event.tickets' })" title="Mulai tur manajemen tiket">
                    Tur Tiket
                </x-admin.button>
            @endif
            @if (auth()->user()?->role === 'penyewa' && $activeTab === 'transaksi')
                <x-admin.button type="button" variant="secondary" x-on:click="$dispatch('replay-tour', { tutorialKey: 'event.transactions' })" title="Mulai tur transaksi">
                    Tur Transaksi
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
        <button wire:click="setTab('umum')"
            class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'umum' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="info" class="w-4 h-4"></i>
            Informasi & Talent
        </button>
        <button data-tour="ticket-tab" wire:click="setTab('tiket')"
            class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'tiket' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="ticket" class="w-4 h-4"></i>
            Manajemen Tiket
        </button>
        <button wire:click="setTab('seat-map')"
            class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'seat-map' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="armchair" class="w-4 h-4"></i>
            Denah Kursi
            @if ($event->seat_map_enabled)
                <span class="px-1.5 py-0.5 text-[10px] font-bold rounded {{ $activeTab === 'seat-map' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' }}">ON</span>
            @endif
        </button>
        @if (in_array($event->registration_mode, [\App\Models\Event::REGISTRATION_MODE_INDIVIDUAL, \App\Models\Event::REGISTRATION_MODE_TEAM], true))
            <button wire:click="setTab('form-pendaftaran')"
                class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'form-pendaftaran' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
                <i data-lucide="list-plus" class="w-4 h-4"></i>
                Form Pendaftaran
            </button>
        @endif
        @if (in_array($event->registration_mode, [\App\Models\Event::REGISTRATION_MODE_INDIVIDUAL, \App\Models\Event::REGISTRATION_MODE_TEAM], true))
            <button wire:click="setTab('peserta')"
                class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'peserta' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
                <i data-lucide="users" class="w-4 h-4"></i>
                Peserta
            </button>
        @endif
        <button wire:click="setTab('mou')"
            class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'mou' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="file-badge" class="w-4 h-4"></i>
            MOU
        </button>
        <button data-tour="transaction-tab" wire:click="setTab('transaksi')"
            class="flex items-center gap-2 cursor-pointer px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'transaksi' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <i data-lucide="shopping-cart" class="w-4 h-4"></i>
            Transaksi
        </button>
    </div>

    <div class="space-y-6 relative min-h-[400px]">
        <!-- Global Loading State for Tab Switching ONLY -->
        <div wire:loading wire:target="setTab"
            class="absolute inset-0 z-50 bg-slate-50/50 dark:bg-slate-900/50 backdrop-blur-sm flex flex-col items-center justify-center rounded-2xl transition-all duration-300">
            <div
                class="flex flex-col items-center justify-center space-y-4 bg-white dark:bg-slate-800 p-8 rounded-3xl shadow-2xl border border-slate-100 dark:border-slate-700">
                <div class="relative">
                    <div class="w-16 h-16 border-4 border-indigo-100 dark:border-slate-700 rounded-full"></div>
                    <div
                        class="w-16 h-16 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin absolute inset-0">
                    </div>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-slate-800 dark:text-white">Memuat Halaman</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Sedang menyiapkan data...</p>
                </div>
            </div>
        </div>

        <div wire:loading.remove wire:target="setTab">
            @if ($activeTab === 'umum')
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <x-admin.card title="Informasi Event">
                            <x-slot name="headerAction">
                                <a href="{{ route('dashboard.event.edit', $event->uid) }}" wire:navigate
                                    class="flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-indigo-600 hover:text-indigo-700 transition-colors bg-indigo-50 dark:bg-indigo-900/30 px-3 py-1.5 rounded-lg border border-indigo-100 dark:border-indigo-800">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    Edit Event
                                </a>
                            </x-slot>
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
                                        @if ($showFullDescription)
                                            {!! $event->deskripsi !!}
                                            <button wire:click="toggleDescription"
                                                class="text-indigo-600 hover:text-indigo-700 font-semibold text-sm mt-2 flex items-center gap-1">
                                                Sembunyikan <i data-lucide="chevron-up" class="w-4 h-4"></i>
                                            </button>
                                        @else
                                            {!! Str::limit(strip_tags($event->deskripsi), 300) !!}
                                            @if (strlen(strip_tags($event->deskripsi)) > 300)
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
                            <x-slot name="headerAction">
                                <x-admin.button variant="primary" size="md" icon="plus"
                                    wire:click="openAddTalentModal" loading-target="openAddTalentModal">
                                    Tambah Talent
                                </x-admin.button>

                            </x-slot>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                @forelse($event->talents as $talent)
                                    <div wire:key="talent-{{ $talent->id }}"
                                        class="bg-slate-50 dark:bg-slate-700/30 border border-slate-100 dark:border-slate-700 rounded-3xl p-4 flex flex-col items-center text-center group hover:bg-white dark:hover:bg-slate-800 hover:shadow-xl hover:shadow-indigo-500/5 hover:-translate-y-1 transition-all duration-300">
                                        <div
                                            class="w-20 h-20 rounded-full overflow-hidden mb-3 ring-4 ring-white dark:ring-slate-700 shadow-md group-hover:ring-indigo-100 dark:group-hover:ring-indigo-900/30 transition-all">
                                            <img src="{{ asset('storage/talent/' . $talent->gambar) }}"
                                                alt="{{ $talent->talent }}" class="w-full h-full object-cover"
                                                onerror="this.src='https://placehold.co/150x150?text=User'">
                                        </div>
                                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4 line-clamp-1">
                                            {{ $talent->talent }}</h4>

                                        <div class="flex items-center gap-2 w-full mt-auto">
                                            <x-admin.button wire:click="editTalent({{ $talent->id }})"
                                                variant="secondary" size="sm" icon="pencil"
                                                class="flex-1 !py-2 text-[11px] font-bold uppercase tracking-wider"
                                                loading-target="editTalent({{ $talent->id }})">
                                                Edit
                                            </x-admin.button>
                                            <x-admin.button wire:click="confirmDeleteTalent({{ $talent->id }})"
                                                variant="secondary" size="sm" icon="trash-2"
                                                class="flex-1 !py-2 text-[11px] font-bold uppercase tracking-wider !text-rose-600 !bg-rose-50 hover:!bg-rose-100 border-rose-100 dark:!bg-rose-900/20 dark:border-rose-900/30"
                                                loading-target="confirmDeleteTalent({{ $talent->id }})">
                                                Hapus
                                            </x-admin.button>
                                        </div>
                                    </div>
                                @empty
                                    <div
                                        class="col-span-full text-center py-12 bg-slate-50 dark:bg-slate-800/50 rounded-3xl border-2 border-dashed border-slate-200 dark:border-slate-700">
                                        <i data-lucide="users" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                                        <p class="text-slate-400 font-medium">Belum ada talent yang ditambahkan.</p>
                                    </div>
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
                                        <i data-lucide="calendar"
                                            class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i>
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
                                        <i data-lucide="map-pin"
                                            class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500">Lokasi</p>
                                        <p class="text-sm font-semibold text-slate-800 dark:text-white">
                                            {{ $event->alamat }}</p>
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
                            </div>
                        </x-admin.card>
                    </div>
                </div>
            @elseif($activeTab === 'form-pendaftaran')
                @if ($event->registration_mode === \App\Models\Event::REGISTRATION_MODE_TEAM)
                    <x-admin.card title="Pengaturan Tim">
                        <form wire:submit="saveTeamSettings" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-admin.input label="Minimum Anggota" type="number" min="1" wire:model="team_min_members" :error="$errors->first('team_min_members')" />
                                </div>
                                <div>
                                    <x-admin.input label="Maksimum Anggota" type="number" min="1" wire:model="team_max_members" :error="$errors->first('team_max_members')" />
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-admin.button type="submit" variant="primary" icon="save">Simpan</x-admin.button>
                                @if ($event->team_min_members !== null && $event->team_max_members !== null)
                                    <span class="text-sm text-slate-500 dark:text-slate-400">
                                        Saat ini: {{ $event->team_min_members }} - {{ $event->team_max_members }} anggota per tim.
                                    </span>
                                @endif
                            </div>
                        </form>
                    </x-admin.card>
                @endif
                <x-admin.table title="Field Form Pendaftaran" :headers="['Label', 'Tipe', 'Scope', 'Status', 'Urutan', 'Aksi']" :count="$event->registrationFields->count()">
                    <x-slot name="headerAction">
                        <x-admin.button variant="primary" icon="plus" wire:click="openAddRegistrationFieldModal">Tambah Field</x-admin.button>
                    </x-slot>
                    @forelse($event->registrationFields as $field)
                        <tr wire:key="registration-field-{{ $field->id }}">
                            <td class="px-5 py-4 font-semibold">{{ $field->label }}</td>
                            <td class="px-5 py-4">{{ $field->type }}</td>
                            <td class="px-5 py-4">{{ $field->scope }}</td>
                            <td class="px-5 py-4">{{ $field->is_required ? 'Required' : 'Optional' }}</td>
                            <td class="px-5 py-4">{{ $field->sort_order }}</td>
                            <td class="px-5 py-4"><div class="flex gap-1 justify-center">
                                <x-admin.button wire:click="moveRegistrationField({{ $field->id }}, 'up')" variant="ghost" size="sm" icon="chevron-up" title="Naik" />
                                <x-admin.button wire:click="moveRegistrationField({{ $field->id }}, 'down')" variant="ghost" size="sm" icon="chevron-down" title="Turun" />
                                <x-admin.button wire:click="editRegistrationField({{ $field->id }})" variant="ghost" size="sm" icon="pencil" title="Edit" />
                                <x-admin.button wire:click="deleteRegistrationField({{ $field->id }})" variant="ghost" size="sm" icon="trash-2" class="text-rose-600" title="Hapus" />
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada field pendaftaran.</td></tr>
                    @endforelse
                </x-admin.table>
            @elseif($activeTab === 'peserta')
                <p class="mb-4 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0"></i>
                    Daftar peserta pendaftaran event ini bersifat read-only.
                </p>

                <div class="space-y-4">
                    <x-admin.card padding="p-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Status</label>
                                <select wire:model.live="filterParticipantStatus"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                                    <option value="all">Semua Status</option>
                                    <option value="PENDING">PENDING</option>
                                    <option value="SUCCESS">SUCCESS</option>
                                    <option value="CANCELLED">CANCELLED</option>
                                    <option value="EXPIRED">EXPIRED</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-2 md:col-span-2">
                                <div class="flex-1">
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Cari Peserta</label>
                                    <x-admin.input wire:model.live.debounce.300ms="searchParticipant"
                                        placeholder="UID / Invoice / Nama Tim / Nama / Email..." icon="search" />
                                </div>
                                <div class="w-24">
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Per Hal.</label>
                                    <select wire:model.live="perPageParticipant"
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                                <x-admin.button variant="ghost" icon="rotate-ccw" wire:click="resetParticipantFilters"
                                    class="mb-0.5" title="Reset Filter"></x-admin.button>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-4">
                            <div class="text-xs text-slate-500 font-medium">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline mr-1 opacity-50"></i>
                                Export akan mengikuti filter yang aktif di atas.
                            </div>
                            <div class="flex items-center gap-2">
                                <x-admin.button wire:click="exportParticipants" wire:loading.attr="disabled"
                                    variant="secondary" size="sm" icon="file-spreadsheet">
                                    <span wire:loading.remove wire:target="exportParticipants">Export Peserta</span>
                                    <span wire:loading wire:target="exportParticipants">Memproses...</span>
                                </x-admin.button>
                                @if ($event->registration_mode === \App\Models\Event::REGISTRATION_MODE_TEAM)
                                    <x-admin.button wire:click="exportRoster" wire:loading.attr="disabled"
                                        variant="secondary" size="sm" icon="users">
                                        <span wire:loading.remove wire:target="exportRoster">Export Roster</span>
                                        <span wire:loading wire:target="exportRoster">Memproses...</span>
                                    </x-admin.button>
                                @endif
                            </div>
                        </div>
                    </x-admin.card>

                    <div class="relative min-h-[300px]">
                        <div wire:loading
                            wire:target="perPageParticipant, gotoPage, nextPage, previousPage, filterParticipantStatus, searchParticipant"
                            class="absolute inset-0 z-10 bg-white/60 dark:bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center rounded-3xl transition-all">
                            <div class="flex flex-col items-center gap-3">
                                <div
                                    class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin">
                                </div>
                                <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 animate-pulse">
                                    Memperbarui Daftar...</p>
                            </div>
                        </div>

                        <x-admin.table title="Daftar Peserta" :headers="['Peserta / Tim', 'Akun Pendaftar', 'Kapten', 'Invoice', 'Anggota', 'Pembayaran', 'Status', 'Tanggal', 'Aksi']" :count="$participants->total()">
                            @forelse($participants as $registration)
                                @php
                                    $regUser = $registration->user;
                                    $regCart = $registration->cart;
                                    $regIsTeam = $registration->registration_mode === \App\Models\Event::REGISTRATION_MODE_TEAM;
                                    $regMemberCount = $regIsTeam ? $registration->members->count() : null;
                                    $regAccountName = $regUser?->name ?? 'Akun tidak ditemukan';
                                    $regAccountEmail = $regUser?->email ?? '';
                                    $regCaptain = $regIsTeam ? $registration->members->firstWhere('is_captain', true) : null;
                                    $regCaptainLabel = null;
                                    $regCaptainSummary = null;
                                    if ($regCaptain) {
                                        $regCaptainIndex = $registration->members->search(fn ($member) => $member->uid === $regCaptain->uid);
                                        $regCaptainLabel = 'Kapten: Anggota '.((int) $regCaptainIndex + 1);
                                        $captainBits = [];
                                        foreach ($event->registrationFields->where('scope', 'member') as $captainField) {
                                            $captainValue = $regCaptain->answers[$captainField->id] ?? null;
                                            if (is_scalar($captainValue) && filled($captainValue)) {
                                                $captainBits[] = $captainField->label.': '.$captainValue;
                                            }
                                        }
                                        $regCaptainSummary = $captainBits ? implode(' • ', $captainBits) : null;
                                    }
                                    if (! $regCart) {
                                        $regPaymentLabel = '-';
                                    } elseif ($regCart->payment_type === 'cash') {
                                        $regPaymentLabel = 'Cash';
                                    } elseif ($regCart->paymentGateway) {
                                        $regPaymentLabel = $regCart->paymentGateway->payment;
                                    } elseif (filled($regCart->payment_type)) {
                                        $regPaymentLabel = ucwords(str_replace('_', ' ', (string) $regCart->payment_type));
                                    } else {
                                        $regPaymentLabel = '-';
                                    }
                                @endphp
                                <tr class="table-row-hover transition-colors">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @if ($regIsTeam)
                                            <div class="flex flex-col">
                                                <span class="font-bold text-slate-800 dark:text-white">{{ $registration->team_name ?: 'Tim tanpa nama' }}</span>
                                                <span class="text-xs text-slate-500">{{ $regMemberCount }} anggota</span>
                                            </div>
                                        @else
                                            <div class="flex flex-col">
                                                <span class="font-medium text-slate-800 dark:text-white">{{ $regAccountName }}</span>
                                                <span class="text-xs text-slate-500">Peserta individu</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-indigo-50 flex items-center justify-center text-xs font-bold text-indigo-600">
                                                {{ mb_substr($regAccountName, 0, 1) }}
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-medium text-slate-800 dark:text-white">{{ $regAccountName }}</span>
                                                <span class="text-xs text-slate-500">{{ $regAccountEmail }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap" data-captain="{{ $regCaptain ? 'member' : 'none' }}">
                                        @if ($regCaptain)
                                            <div class="flex flex-col gap-1">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">
                                                    <i data-lucide="star" class="w-3 h-3"></i>
                                                    {{ $regCaptainLabel }}
                                                </span>
                                                @if ($regCaptainSummary)
                                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 max-w-[16rem] truncate">{{ $regCaptainSummary }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-xs font-mono font-bold bg-slate-100 dark:bg-slate-700 px-2 py-1 rounded text-slate-700 dark:text-slate-300">
                                            {{ $registration->invoice ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-sm font-bold text-slate-800 dark:text-white">
                                            {{ $regMemberCount !== null ? $regMemberCount.' Anggota' : '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">
                                        {{ $regPaymentLabel }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($registration->status === \App\Models\EventRegistration::STATUS_SUCCESS)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700">
                                                <i data-lucide="check-circle" class="w-3 h-3"></i>
                                                {{ $registration->status }}
                                            </span>
                                        @elseif ($registration->status === \App\Models\EventRegistration::STATUS_CANCELLED)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-700">
                                                <i data-lucide="x-circle" class="w-3 h-3"></i>
                                                {{ $registration->status }}
                                            </span>
                                        @elseif ($registration->status === \App\Models\EventRegistration::STATUS_EXPIRED)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                {{ $registration->status }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                {{ $registration->status ?: 'PENDING' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">
                                        {{ $registration->created_at?->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <x-admin.button
                                            x-on:click="$dispatch('open-modal', {name: 'participant-detail-modal'}); $wire.showParticipantDetail('{{ $registration->uid }}')"
                                            variant="ghost" size="sm" icon="eye"
                                            class="text-indigo-600" title="Lihat Detail" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-slate-400">
                                            <i data-lucide="users" class="w-12 h-12 mb-2 opacity-20"></i>
                                            <p>Tidak ada peserta yang sesuai dengan filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse

                            <x-slot name="pagination">
                                {{ $participants->links('components.admin.pagination') }}
                            </x-slot>
                        </x-admin.table>
                    </div>
                </div>
            @elseif($activeTab === 'tiket')
                <x-admin.table data-tour="ticket-list" title="Kategori Tiket & Harga" :headers="['Kategori', 'Stok', 'Terjual', 'Harga', 'Status', 'Aksi']" :count="$event->hargas->count()">
                    <x-slot name="headerAction">
                        <x-admin.button variant="primary" size="md" icon="plus"
                            data-tour="ticket-add" wire:click="openAddTicketModal" loading-target="openAddTicketModal">
                            Tambah Tiket
                        </x-admin.button>
                    </x-slot>

                    @forelse($event->hargas as $harga)
                        <tr class="table-row-hover transition-colors">
                            <td class="px-5 py-4 font-bold text-slate-800 dark:text-white">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span>{{ $harga->kategori }}</span>
                                    @if ($harga->isBundlePackage())
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 text-[10px] font-extrabold">
                                            BUNDLING {{ $harga->bundleSize() }}x
                                        </span>
                                    @endif
                                    @if ($harga->hasActiveFlashSale())
                                        <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold">
                                            FLASH SALE AKTIF
                                        </span>
                                    @elseif ($harga->hasUpcomingFlashSale())
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300 text-[10px] font-extrabold">
                                            FLASH SALE TERJADWAL
                                        </span>
                                    @endif
                                    @if ($harga->hasActiveEarlyBird())
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 text-[10px] font-extrabold">
                                            EARLY BIRD AKTIF
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600 dark:text-slate-400">
                                {{ number_format($harga->qty) }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-col">
                                    <span
                                        class="font-bold text-emerald-600">{{ number_format($harga->sold_count) }}</span>
                                    <div class="w-20 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                                        <div class="h-full bg-emerald-500"
                                            style="width: {{ min(100, ($harga->sold_count / max(1, $harga->qty)) * 100) }}%">
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @php
                                    $comparePrice = $harga->comparisonPrice();
                                    $discountPct = $harga->discountPercent();
                                @endphp
                                @if ($comparePrice !== null && $discountPct > 0)
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs text-slate-400 line-through">
                                                Rp {{ number_format($comparePrice, 0, ',', '.') }}
                                            </span>
                                            <span class="px-1.5 py-0.5 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 text-[10px] font-extrabold">
                                                -{{ $discountPct }}%
                                            </span>
                                        </div>
                                        <span class="text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                                            Rp {{ number_format($harga->effectivePrice(), 0, ',', '.') }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                                        Rp {{ number_format($harga->harga, 0, ',', '.') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4" x-data="{ active: @js($harga->status === 'active') }">
                                <!-- Toggle Status (Optimistic UI with Alpine) -->
                                <button x-on:click="active = !active; $wire.toggleTicketStatus({{ $harga->id }})"
                                    class="cursor-pointer relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none"
                                    :class="active ? 'bg-emerald-500' : 'bg-slate-300'">
                                    <span
                                        class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                                        :class="active ? 'translate-x-6' : 'translate-x-1'"></span>
                                </button>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <x-admin.button wire:click="editTicket({{ $harga->id }})" variant="ghost"
                                        size="sm" icon="pencil" class="text-indigo-600" title="Edit Tiket"
                                        loading-target="editTicket({{ $harga->id }})" />
                                    <x-admin.button wire:click="confirmDeleteTicket({{ $harga->id }})"
                                        variant="ghost" size="sm" icon="trash-2" class="text-rose-600"
                                        title="Hapus Tiket"
                                        loading-target="confirmDeleteTicket({{ $harga->id }})" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada kategori tiket.
                            </td>
                        </tr>
                    @endforelse
                </x-admin.table>
                @if (auth()->user()?->role === 'penyewa' && $ticketTourSteps !== [])
                    <livewire:tutorials.interactive-tour tutorial-key="event.tickets" :steps="$ticketTourSteps" />
                @endif
            @elseif($activeTab === 'mou')
                <div class="space-y-4">
                    @if ($event->isLiteMou())
                        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-6 shadow-sm dark:border-indigo-700/50 dark:bg-indigo-900/20">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <span class="inline-flex items-center rounded-full bg-indigo-600 px-3 py-1 text-xs font-bold uppercase text-white">
                                        Skema MoU Ringan (Lite)
                                    </span>
                                    <h4 class="mt-2 text-lg font-bold text-slate-800 dark:text-white">
                                        Aktivasi Cepat Tanpa Upload PDF MoU (Maks. {{ $event->effectiveLiteMaxTickets() }} Tiket)
                                    </h4>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        Kuota aktif saat ini: <strong>{{ $event->totalActiveTicketQuota() }} / {{ $event->effectiveLiteMaxTickets() }} tiket</strong>.
                                        Cukup lengkapi rekening pencairan dan setujui perjanjian digital di bawah ini.
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @if ($event->lite_agreement_accepted_at)
                                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-100 px-4 py-2 text-xs font-bold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            ✓ Disetujui {{ $event->lite_agreement_accepted_at->format('d M Y H:i') }}
                                        </span>
                                    @else
                                        <x-admin.button type="button" variant="primary" wire:click="acceptLiteAgreement" loadingTarget="acceptLiteAgreement">
                                            ✓ Setujui MoU Ringan
                                        </x-admin.button>
                                    @endif
                                    <x-admin.button type="button" variant="secondary" wire:click="upgradeToFullMou" loadingTarget="upgradeToFullMou">
                                        Upgrade ke Full MoU
                                    </x-admin.button>
                                </div>
                            </div>
                        </div>
                    @endif
                    {{-- History Tabel Agreement --}}
                    @if (!empty($agreementsHistory) && $agreementsHistory->count() > 0)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                            <h4 class="mb-4 text-sm font-black uppercase tracking-[0.2em] text-slate-700 dark:text-white">Riwayat Agreement & Addendum</h4>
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
                                                        <a href="{{ route('dashboard.event.mou.unsigned', ['uid' => $event->uid, 'agreementUid' => $historyItem->uid]) }}" target="_blank" rel="noopener"
                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline">
                                                            <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Unsigned
                                                        </a>
                                                    @endif
                                                    @if (filled($historyItem->signed_pdf_path))
                                                        <a href="{{ route('dashboard.event.mou.signed', ['uid' => $event->uid, 'agreementUid' => $historyItem->uid]) }}" target="_blank" rel="noopener"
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
                        </div>
                    @endif

                    @if ($mouAgreement?->isReady() || $mouAgreement?->isCompleted())
                        @php
                            $docTypeLabel = $mouAgreement->type === \App\Models\Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU';
                        @endphp
                        <div class="rounded-2xl border px-5 py-4 shadow-sm {{ $mouSignedRejected ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }}">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide
                                    {{ $mouSignedRejected ? 'bg-rose-100 text-rose-800' : ($mouCompleted ? 'bg-emerald-100 text-emerald-800' : ($mouSignedAwaitingReview ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800')) }}">
                                    {{ $mouCompleted ? ($docTypeLabel . ' Terverifikasi/Selesai') : ($mouSignedRejected ? ($docTypeLabel . ' ditolak') : ($mouSignedAwaitingReview ? 'Menunggu verifikasi admin' : 'Menunggu tanda tangan')) }}
                                </span>
                            </div>
                            <h3 class="mt-2 text-base font-bold {{ $mouSignedRejected ? 'text-rose-800' : 'text-emerald-800' }}">
                                {{ $mouCompleted
                                    ? ($docTypeLabel . ' Terverifikasi/Selesai')
                                    : ($mouSignedRejected
                                        ? ($docTypeLabel . ' ditolak')
                                        : ($mouSignedAwaitingReview
                                            ? 'Dokumen sudah diterima dan sedang menunggu verifikasi admin.'
                                            : ($docTypeLabel . ' Siap Ditandatangani'))) }}
                            </h3>
                            <p class="mt-1 text-sm {{ $mouSignedRejected ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $mouCompleted
                                    ? ('Dokumen ' . $docTypeLabel . ' bertanda tangan Anda telah diverifikasi admin.')
                                    : ($mouSignedRejected
                                        ? ('Admin menolak dokumen ' . $docTypeLabel . ' bertanda tangan Anda. Silakan perbaiki dan upload ulang.')
                                        : ($mouSignedAwaitingReview
                                            ? ('Admin akan memverifikasi dokumen ' . $docTypeLabel . ' bertanda tangan Anda.')
                                            : ('Lakukan tanda tangan ' . $docTypeLabel . ', lalu unggah kembali hasilnya ke Gotik.'))) }}
                            </p>
                            @if ($mouSignedRejected && $mouAgreement->signed_rejection_reason)
                                <div class="mt-3 rounded-xl border border-rose-200 bg-white/70 px-4 py-3 text-sm text-rose-700 dark:bg-slate-800 dark:text-rose-200">
                                    <p class="text-xs font-black uppercase tracking-[0.1em] text-rose-500">Alasan penolakan</p>
                                    <p class="mt-1">{{ $mouAgreement->signed_rejection_reason }}</p>
                                </div>
                            @endif
                            @if ($mouCompleted && $mouAgreement->signed_verified_at)
                                <p class="mt-3 text-sm text-emerald-700">
                                    Diverifikasi pada {{ $mouAgreement->signed_verified_at->format('d M Y H:i') }}
                                </p>
                            @endif
                        </div>

                        @if ($mouAgreement->isReady() && ! $mouSignedAvailable)
                            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <ol class="list-decimal list-inside space-y-1.5">
                                    <li>Download PDF {{ $docTypeLabel }}.</li>
                                    <li>Login Privy Anda sendiri.</li>
                                    <li>Tanda tangani {{ $docTypeLabel }} di Privy.</li>
                                    <li>Download hasil signed dari Privy.</li>
                                    <li>Upload kembali PDF signed ke Gotik.</li>
                                </ol>
                            </div>
                        @endif

                        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex flex-wrap items-center gap-3">
                                @if ($mouUnsignedAvailable)
                                    <a href="{{ route('dashboard.event.mou.unsigned', ['uid' => $event->uid, 'agreementUid' => $mouAgreement->uid]) }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                                        <i data-lucide="download" class="h-4 w-4"></i>
                                    {{ $mouSignedAvailable ? "Lihat {$docTypeLabel} Unsigned" : "Download {$docTypeLabel} Unsigned" }}
                                    </a>
                                @endif

                                @if ($mouSignedAvailable)
                                    <a href="{{ route('dashboard.event.mou.signed', ['uid' => $event->uid, 'agreementUid' => $mouAgreement->uid]) }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                        <i data-lucide="file-check" class="h-4 w-4"></i>
                                        Lihat {{ $docTypeLabel }} Bertanda Tangan
                                    </a>
                                @endif
                            </div>

                            @if ($mouUploadAvailable)
                                <form wire:submit="uploadSignedMou" class="mt-4 space-y-3">
                                    <div>
                                        <label class="mb-2 block text-[11px] font-black uppercase tracking-[0.1em] text-slate-400 dark:text-slate-300">
                                            {{ $mouSignedAvailable ? "Upload Ulang {$docTypeLabel} Bertanda Tangan" : "Upload {$docTypeLabel} Bertanda Tangan" }}
                                        </label>
                                        <input type="file" wire:model="signedMou" accept=".pdf,application/pdf"
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                                        <div wire:loading wire:target="signedMou" class="text-indigo-600 text-xs font-semibold mt-2">
                                            Mengunggah dokumen...
                                        </div>
                                        <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">Format: PDF. Maksimal 10 MB.</div>
                                        @error('signedMou') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <x-admin.button type="submit" variant="primary" icon="upload" loadingTarget="uploadSignedMou"
                                        class="inline-flex min-w-[15rem] bg-indigo-600 text-white shadow-indigo-200 hover:bg-indigo-700 dark:shadow-none">
                                        {{ $mouSignedAvailable ? 'Upload Ulang Dokumen Signed' : "Upload {$docTypeLabel} Bertanda Tangan" }}
                                    </x-admin.button>
                                </form>
                            @endif
                        </div>
                    @elseif ($addendumPreview)
                        @include('agreements.addendum-preview', ['preview' => $addendumPreview])
                    @elseif ($mouPreview)
                        @php
                            $usesMouV2Preview = ($mouPreview['agreement']['template_version'] ?? null) === \App\Services\Agreements\AgreementFinalizationService::TEMPLATE_VERSION;
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-500 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Preview MOU pada tahap ini bersifat read-only, mengikuti template agreement aktif, dan tidak mengubah file PDF historis.
                        </div>
                        @if ($usesMouV2Preview)
                            @include('agreements.mou-v2-preview', ['payload' => $mouPreview])
                        @else
                            @include('agreements.mou-preview', ['preview' => $mouPreview])
                        @endif
                    @else
                        <div class="rounded-[2rem] border-2 border-dashed border-slate-200 bg-white px-8 py-14 text-center shadow-sm dark:border-slate-700 dark:bg-slate-800">
                            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                                <i data-lucide="file-search" class="h-8 w-8"></i>
                            </div>
                            <h3 class="mt-5 text-lg font-bold text-slate-900 dark:text-white">MOU belum tersedia untuk event ini.</h3>
                            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                Event lama tanpa agreement tetap aman dibuka, tetapi belum memiliki preview MOU.
                            </p>
                        </div>
                    @endif
                </div>
            @elseif($activeTab === 'transaksi')
                @if (auth()->user()->role !== 'admin' && ($metrics['total_cash_fee_unsettled'] ?? 0) > 0)
                    <div class="mb-6 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-300 flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-400 shrink-0 mt-0.5"></i>
                        <div class="text-xs space-y-1">
                            <p class="font-bold text-amber-400 text-sm">Kewajiban Pembayaran Biaya Layanan Tunai (Cash Fee) ke Admin</p>
                            <p class="text-slate-300">
                                Total fee dari transaksi cash yang harus dibayar ke Admin: <strong class="text-amber-300">Rp {{ number_format($metrics['total_cash_fee_unsettled'], 0, ',', '.') }}</strong>.
                                Tiket transaksi tunai belum dapat digunakan untuk scan tiket di pintu masuk sampai fee disetorkan dan izin scan diaktifkan oleh Admin.
                            </p>
                        </div>
                    </div>
                @endif
                <p class="mb-4 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0"></i>
                    Ringkasan berdasarkan transaksi SUCCESS dan mengikuti filter transaksi yang aktif.
                </p>
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center shrink-0">
                            <i data-lucide="ticket" class="w-6 h-6 text-indigo-600 dark:text-indigo-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tiket Terjual</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">
                                {{ number_format($metrics['total_tickets']) }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Tiket dari
                                transaksi berhasil</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                            <i data-lucide="wallet" class="w-6 h-6 text-emerald-600 dark:text-emerald-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Omzet</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                {{ number_format($metrics['total_revenue'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Omzet setelah
                                diskon, sudah termasuk pajak</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                            <i data-lucide="credit-card" class="w-6 h-6 text-sky-600 dark:text-sky-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Omzet Online</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                {{ number_format($metrics['online_revenue'] ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Omzet transaksi
                                non-tunai (online)</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                            <i data-lucide="banknote" class="w-6 h-6 text-emerald-600 dark:text-emerald-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Omzet Cash</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                {{ number_format($metrics['cash_revenue'] ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Omzet transaksi
                                tunai (POS)</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center">
                            <i data-lucide="shopping-cart" class="w-6 h-6 text-amber-600 dark:text-amber-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Transaksi Berhasil</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">
                                {{ number_format($metrics['total_transactions']) }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Jumlah transaksi
                                berstatus SUCCESS</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-rose-50 dark:bg-rose-900/30 flex items-center justify-center">
                            <i data-lucide="percent" class="w-6 h-6 text-rose-600 dark:text-rose-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Diskon</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                {{ number_format($metrics['total_discount'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Total potongan
                                yang diberikan</p>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-fuchsia-50 dark:bg-fuchsia-900/30 flex items-center justify-center">
                            <i data-lucide="pie-chart" class="w-6 h-6 text-fuchsia-600 dark:text-fuchsia-400"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pajak</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                {{ number_format($metrics['total_pajak'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Pajak sudah
                                termasuk dalam Total Omzet</p>
                        </div>
                    </div>
                    @if (auth()->user()->role !== 'admin')
                        <div
                            class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                            <div
                                class="w-12 h-12 rounded-xl {{ ($metrics['total_cash_fee_unsettled'] ?? 0) > 0 ? 'bg-amber-50 dark:bg-amber-900/30' : 'bg-emerald-50 dark:bg-emerald-900/30' }} flex items-center justify-center">
                                <i data-lucide="wallet" class="w-6 h-6 {{ ($metrics['total_cash_fee_unsettled'] ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Fee Cash Harus Dibayar</p>
                                <p class="text-2xl font-extrabold {{ ($metrics['total_cash_fee_unsettled'] ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-white' }}">
                                    Rp {{ number_format($metrics['total_cash_fee_unsettled'] ?? 0, 0, ',', '.') }}</p>
                                <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    @if (($metrics['total_cash_fee_unsettled'] ?? 0) > 0)
                                        Perlu disetor ke Admin (Total: Rp {{ number_format($metrics['total_cash_fee'] ?? 0, 0, ',', '.') }})
                                    @else
                                        Semua fee tunai lunas (Total: Rp {{ number_format($metrics['total_cash_fee'] ?? 0, 0, ',', '.') }})
                                    @endif
                                </p>
                            </div>
                        </div>
                    @else
                        <div
                            class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                            <div
                                class="w-12 h-12 rounded-xl bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center">
                                <i data-lucide="wifi" class="w-6 h-6 text-sky-600 dark:text-sky-400"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Fee Online (Int. Fee)</p>
                                <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                    {{ number_format($metrics['total_internet_fee'] ?? 0, 0, ',', '.') }}</p>
                                <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">Fee transaksi non-tunai</p>
                            </div>
                        </div>
                        <div
                            class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 flex items-center gap-4">
                            <div
                                class="w-12 h-12 rounded-xl {{ ($metrics['total_cash_fee_unsettled'] ?? 0) > 0 ? 'bg-amber-50 dark:bg-amber-900/30' : 'bg-emerald-50 dark:bg-emerald-900/30' }} flex items-center justify-center">
                                <i data-lucide="banknote" class="w-6 h-6 {{ ($metrics['total_cash_fee_unsettled'] ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Fee Tunai (Cash POS)</p>
                                <p class="text-2xl font-extrabold text-slate-800 dark:text-white">Rp
                                    {{ number_format($metrics['total_cash_fee'] ?? 0, 0, ',', '.') }}</p>
                                <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    Tertahan: <span class="font-semibold text-amber-600 dark:text-amber-400">Rp {{ number_format($metrics['total_cash_fee_unsettled'] ?? 0, 0, ',', '.') }}</span>
                                    • Lunas: <span class="font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($metrics['total_cash_fee_settled'] ?? 0, 0, ',', '.') }}</span>
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <!-- Filters UI -->
                    <x-admin.card data-tour="transaction-filters" padding="p-4">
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
                                    })"
                                        placeholder="Pilih rentang tanggal..."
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
                                <div class="w-24">
                                    <label
                                        class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Per
                                        Hal.</label>
                                    <select wire:model.live="perPage"
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                                <x-admin.button variant="ghost" icon="rotate-ccw" wire:click="resetFilters"
                                    class="mb-0.5" title="Reset Filter"></x-admin.button>
                            </div>
                        </div>

                        <!-- Export Actions -->
                        <div data-tour="transaction-export"
                            class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-4">
                            <div class="text-xs text-slate-500 font-medium">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline mr-1 opacity-50"></i>
                                Export akan mengikuti filter yang aktif di atas.
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <x-admin.button wire:click="exportXlsx" wire:loading.attr="disabled"
                                    variant="secondary" size="sm" icon="file-spreadsheet">
                                    <span wire:loading.remove wire:target="exportXlsx">Export Excel (.xlsx)</span>
                                    <span wire:loading wire:target="exportXlsx">Memproses...</span>
                                </x-admin.button>
                                <x-admin.button wire:click="exportExcel" wire:loading.attr="disabled"
                                    variant="secondary" size="sm" icon="file-text">
                                    <span wire:loading.remove wire:target="exportExcel">Export CSV</span>
                                    <span wire:loading wire:target="exportExcel">Memproses...</span>
                                </x-admin.button>
                                <x-admin.button :href="route('event.transactions.pdf', [
                                    'uid' => $eventUid,
                                    'payment' => $filterPayment,
                                    'range' => $filterRange,
                                    'search' => $searchTransaction,
                                ])" target="_blank" rel="noopener" variant="secondary"
                                    size="sm" icon="file-text">
                                    Export PDF
                                </x-admin.button>
                            </div>
                        </div>
                    </x-admin.card>

                    <div data-tour="transaction-list" class="relative min-h-[300px]">
                        <!-- Localized Loading for Table (Pagination/Filters) -->
                        <div wire:loading
                            wire:target="perPage, gotoPage, nextPage, previousPage, filterRange, filterPayment, searchTransaction"
                            class="absolute inset-0 z-10 bg-white/60 dark:bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center rounded-3xl transition-all">
                            <div class="flex flex-col items-center gap-3">
                                <div
                                    class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin">
                                </div>
                                <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 animate-pulse">
                                    Memperbarui Tabel...</p>
                            </div>
                        </div>

                        <x-admin.table title="Daftar Transaksi Terfilter" :headers="['User', 'Invoice', 'Qty', 'Status', 'Tanggal', 'Aksi']" :count="$transactions->total()">
                            @forelse($transactions as $trx)
                                @php
                                    $isCash = strtolower((string) $trx->payment_type) === 'cash';
                                    $buyer = $isCash ? $trx->cashBuyer : $trx->users;
                                    $buyerName =
                                        $isCash
                                            ? ($buyer->name ?? 'Data Pembeli Tidak Ditemukan')
                                            : ($trx->buyerName() ?: ($buyer->name ?? 'Guest'));
                                    $buyerEmail =
                                        $isCash ? ($buyer->email ?? '-') : ($trx->buyerEmail() ?: ($buyer->email ?? ''));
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
                                        <span class="text-sm font-bold text-slate-800 dark:text-white">
                                            {{ $trx->total_qty ?? 0 }} Tiket
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-col gap-1 items-start">
                                            @if ($trx->konfirmasi == '1')
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700">
                                                    <i data-lucide="check-circle" class="w-3 h-3"></i>
                                                    Hadir
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest border bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700">
                                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                                    Belum Hadir
                                                </span>
                                            @endif

                                            @if ($isCash && $trx->konfirmasi != '1')
                                                @if ((int) ($trx->cash_fee_amount ?? 0) <= 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-700" title="Transaksi tunai tanpa fee otomatis aktif untuk scan">
                                                        <i data-lucide="check" class="w-2.5 h-2.5"></i>
                                                        Scan Aktif (Bebas Fee)
                                                    </span>
                                                @elseif ($trx->isCashScanAllowed())
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-700" title="Admin telah menyetujui izin scan transaksi ini">
                                                        <i data-lucide="check-check" class="w-2.5 h-2.5"></i>
                                                        Scan Diizinkan Admin
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-700" title="Fee cash belum disetor ke Admin, scan tiket terkunci">
                                                        <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                                                        Scan Terkunci (Fee Belum Disetor)
                                                    </span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">
                                        {{ $trx->created_at->format('d M Y, H:i') }}
                                    </td>
                                    @php
                                        $rowSubtotal = (int) $trx->hargaCarts->sum(fn ($i) => (int) $i->quantity * (int) $i->harga_ticket);
                                        $rowDiscount = (int) $trx->hargaCarts->sum(fn ($i) => (int) ($i->disc ?? 0));
                                        $rowVoucher = $trx->hargaCarts->first(fn ($i) => filled($i->voucher))?->voucher;
                                        $rowPajak = (int) ($trx->pajak ?? 0);
                                        $rowInternetFee = (int) ($trx->internet_fee ?? 0);
                                        $rowCashFee = (int) ($trx->cash_fee_amount ?? 0);
                                        $dashboardDetailPayload = [
                                            'invoice' => $trx->invoice ?? '-',
                                            'status' => $trx->status ?? 'SUCCESS',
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
                                            'internetFee' => $isCash ? 0 : $rowInternetFee,
                                            'cashFee' => $isCash ? $rowCashFee : 0,
                                            'pajak' => $rowPajak,
                                            'pajakPersen' => (int) ($trx->pajak_persen ?? 0),
                                            'paymentType' => strtoupper((string) ($trx->payment_type ?? 'N/A')),
                                            'totalBayar' => $rowSubtotal - $rowDiscount + $rowPajak + ($isCash ? $rowCashFee : $rowInternetFee),
                                            'invoiceUrl' => url('/invoice/'.$trx->uid),
                                        ];
                                    @endphp
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <x-admin.button type="button"
                                                data-detail-trx="{{ base64_encode(json_encode($dashboardDetailPayload)) }}"
                                                x-on:click="$dispatch('open-dashboard-trx-detail', $el.dataset.detailTrx)"
                                                variant="ghost" size="sm" icon="eye"
                                                class="text-indigo-600" title="Lihat Detail" />
                                            @if (auth()->user()->role === 'admin')
                                                <x-admin.button type="button"
                                                    x-on:click="$dispatch('open-modal', {name: 'resend-email-modal'})"
                                                    wire:click="confirmResendEmail('{{ $trx->uid }}')"
                                                    variant="ghost" size="sm" icon="mail"
                                                    class="text-emerald-600" title="Kirim Ulang Email" />
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center">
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
                </div>
                @if (auth()->user()?->role === 'penyewa' && $transactionTourSteps !== [])
                    <livewire:tutorials.interactive-tour tutorial-key="event.transactions" :steps="$transactionTourSteps" />
                @endif
            @endif

            @if ($activeTab === 'seat-map')
                <div class="space-y-6">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Denah Kursi Interaktif (Opsional)</h3>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $event->seat_map_enabled ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                    {{ $event->seat_map_enabled ? 'Aktif untuk Pembeli' : 'Nonaktif' }}
                                </span>
                                @if ($seatMapToggleLocked)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                        </svg>
                                        Terkunci (Sudah Ada Transaksi)
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                Mode Hybrid per kategori: kategori yang dibuatkan kursinya akan muncul sebagai denah kursi interaktif untuk pembeli, sedangkan kategori tanpa kursi tetap tampil dengan pemilih jumlah (+ / -) biasa.
                            </p>
                            @if ($seatMapToggleLocked)
                                <p class="text-xs font-medium text-amber-700 dark:text-amber-300 mt-1.5">
                                    Denah kursi tidak dapat dinonaktifkan kembali menjadi tiket biasa karena sudah memiliki transaksi.
                                </p>
                            @endif
                        </div>
                        <div wire:key="seat-map-toggle-{{ $event->seat_map_enabled ? '1' : '0' }}-{{ $seatMapToggleLocked ? 'locked' : 'open' }}"
                            class="flex items-center gap-2.5 flex-shrink-0"
                            x-data="{ active: @js((bool) $event->seat_map_enabled), locked: @js((bool) $seatMapToggleLocked) }">
                            <button type="button"
                                @if ($seatMapToggleLocked)
                                    disabled
                                @else
                                    x-on:click="if (!locked) { active = !active; $wire.toggleSeatMapEnabled(); }"
                                @endif
                                role="switch"
                                :aria-checked="active ? 'true' : 'false'"
                                aria-label="{{ $seatMapToggleLocked ? 'Denah Kursi terkunci karena sudah ada transaksi' : ($event->seat_map_enabled ? 'Nonaktifkan Denah Kursi' : 'Aktifkan Denah Kursi') }}"
                                title="{{ $seatMapToggleLocked ? 'Terkunci: sudah ada transaksi pada denah kursi' : ($event->seat_map_enabled ? 'Nonaktifkan Denah Kursi' : 'Aktifkan Denah Kursi') }}"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none {{ $seatMapToggleLocked ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}"
                                :class="active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'">
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                                    :class="active ? 'translate-x-6' : 'translate-x-1'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Generate Zona & Baris Kursi</h4>
                        @if ($seatHargaOptions->isEmpty())
                            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-sm text-amber-700 dark:text-amber-300">
                                Tambahkan minimal 1 kategori tiket di tab <strong>Manajemen Tiket</strong> terlebih dahulu sebelum membuat denah kursi.
                            </div>
                        @else
                            <form wire:submit="generateSeatMapSection" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kategori Tiket</label>
                                    <select wire:model="seatHargaId"
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        @foreach ($seatHargaOptions as $hargaOption)
                                            <option value="{{ $hargaOption->id }}">
                                                {{ $hargaOption->kategori }} (Rp {{ number_format($hargaOption->effectivePrice(), 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('seatHargaId') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Zona / Section</label>
                                    <x-admin.input wire:model="seatSection" placeholder="VIP / CAT 1 / TRIBUN" required :error="$errors->first('seatSection')" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Baris (pisahkan koma)</label>
                                    <x-admin.input wire:model="seatRows" placeholder="A,B,C" required :error="$errors->first('seatRows')" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kursi per Baris (angka atau koma)</label>
                                    <x-admin.input type="text" wire:model="seatsPerRow" placeholder="Contoh: 10 atau 5,10" required :error="$errors->first('seatsPerRow')" />
                                </div>
                                <div class="md:col-span-2 flex justify-end pt-1">
                                    <x-admin.button type="submit" variant="primary" class="w-full md:w-auto justify-center">
                                        Generate Kursi
                                    </x-admin.button>
                                </div>
                            </form>
                        @endif
                    </div>

                    <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-700 pb-4">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Preview Denah Kursi</h4>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-300">
                                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded" style="background-color: #10b981;"></span> Tersedia (klik untuk blokir)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded" style="background-color: #2563eb;"></span> Direservasi (klik lihat info)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded" style="background-color: #cbd5e1;"></span> Terjual via GoTik (klik lihat pembeli)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded border border-slate-300" style="background-color: #e2e8f0;"></span> Dinonaktifkan Offline</span>
                            </div>
                        </div>

                        @if ($seatSections->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">
                                Belum ada kursi yang dibuat untuk event ini.
                            </p>
                        @else
                            <div class="p-2.5 rounded-xl bg-slate-900 dark:bg-slate-950 text-white text-center text-xs font-bold tracking-[0.25em] uppercase">
                                PANGGUNG / STAGE
                            </div>
                            <div class="space-y-6">
                                @foreach ($seatSections as $sectionName => $sectionSeats)
                                    @php
                                        $sectionHarga = $sectionSeats->first()?->harga;
                                        $rowsGrouped = $sectionSeats->groupBy('row_label');
                                    @endphp
                                    <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <span class="font-bold text-slate-900 dark:text-white">{{ $sectionName }}</span>
                                                @if ($sectionHarga)
                                                    <span class="ml-2 text-xs text-indigo-600 dark:text-indigo-400 font-semibold">
                                                        {{ $sectionHarga->kategori }} · Rp {{ number_format($sectionHarga->effectivePrice(), 0, ',', '.') }}
                                                    </span>
                                                @endif
                                                <span class="ml-2 text-xs text-slate-500">({{ $sectionSeats->where('status', 'available')->count() }}/{{ $sectionSeats->count() }} tersedia)</span>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <x-admin.button wire:click="editSeatSection('{{ $sectionName }}')" variant="ghost"
                                                    size="sm" icon="pencil" class="text-indigo-600" title="Edit Zona"
                                                    loading-target="editSeatSection('{{ $sectionName }}')" />
                                                <x-admin.button wire:click="confirmClearSeatSection('{{ $sectionName }}')" variant="ghost"
                                                    size="sm" icon="trash-2" class="text-rose-600" title="Hapus Zona"
                                                    loading-target="confirmClearSeatSection('{{ $sectionName }}')" />
                                            </div>
                                        </div>

                                        <div class="space-y-2 overflow-x-auto pb-1">
                                            @foreach ($rowsGrouped as $rowLabel => $rowSeats)
                                                <div class="flex items-center gap-2">
                                                    <span class="w-8 shrink-0 text-xs font-bold text-slate-500 dark:text-slate-400">{{ $rowLabel }}</span>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach ($rowSeats as $seat)
                                                            @php
                                                                $isBookedOnline = in_array($seat->status, ['reserved', 'sold'], true);
                                                                $seatClass = match ($seat->status) {
                                                                    'available' => 'cursor-pointer hover:brightness-95',
                                                                    'reserved' => 'cursor-pointer hover:opacity-90',
                                                                    'sold' => 'cursor-pointer hover:opacity-90',
                                                                    'disabled' => 'cursor-pointer opacity-70 hover:opacity-90',
                                                                    default => '',
                                                                };
                                                                $seatStyle = match ($seat->status) {
                                                                    'available' => 'background-color: #10b981; border-color: #059669; color: #ffffff;',
                                                                    'reserved' => 'background-color: #2563eb; border-color: #1d4ed8; color: #ffffff;',
                                                                    'sold' => 'background-color: #cbd5e1; border-color: #94a3b8; color: #334155;',
                                                                    'disabled' => 'background-color: #e2e8f0; border-color: #cbd5e1; color: #64748b; text-decoration: line-through;',
                                                                    default => 'background-color: #e2e8f0; border-color: #cbd5e1; color: #64748b;',
                                                                };
                                                                $seatTitle = match ($seat->status) {
                                                                    'sold' => $seat->seat_code.' (Sudah dibeli via GoTik — klik untuk info pembeli)',
                                                                    'reserved' => $seat->seat_code.' (Sedang checkout di GoTik — klik untuk info)',
                                                                    'disabled' => $seat->seat_code.' (Dinonaktifkan offline — klik untuk buka lagi)',
                                                                    default => $seat->seat_code.' (Tersedia — klik untuk blokir offline)',
                                                                };
                                                            @endphp
                                                            <button type="button"
                                                                wire:click="{{ $isBookedOnline ? 'inspectSeat('.$seat->id.')' : 'toggleSeatDisabled('.$seat->id.')' }}"
                                                                title="{{ $seatTitle }}"
                                                                style="{{ $seatStyle }}"
                                                                class="min-w-[44px] px-2 py-1 text-[11px] font-bold rounded-lg border inline-flex items-center justify-center gap-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 transition {{ $seatClass }}">
                                                                @if ($seat->status === 'sold')
                                                                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                                                    </svg>
                                                                @endif
                                                                <span>{{ $rowLabel }}{{ $seat->seat_number }}</span>
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-admin.modal name="registration-field-modal" title="Field Pendaftaran" icon="list-plus">
        <form wire:submit="saveRegistrationField" class="space-y-4">
            <div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Label</label><x-admin.input wire:model="registrationField.label" required :error="$errors->first('registrationField.label')" /></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tipe</label><select wire:model.live="registrationField.type" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500"><option value="text">Text</option><option value="number">Number</option><option value="select">Select</option><option value="textarea">Textarea</option></select></div>
                <div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Scope</label><select wire:model="registrationField.scope" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500"><option value="registration">Registration</option>@if($event->registration_mode === \App\Models\Event::REGISTRATION_MODE_TEAM)<option value="member">Member</option>@endif</select></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="registrationField.is_required"> Required</label>
            @if($registrationField['type'] === 'select')<div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Options (satu per baris)</label><textarea wire:model="registrationField.options" rows="5" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>@error('registrationField.options')<p class="text-xs text-rose-500">{{ $message }}</p>@enderror</div>@endif
            <div class="flex justify-end gap-3"><x-admin.button type="button" x-on:click="show = false" variant="ghost">Batal</x-admin.button><x-admin.button type="submit" variant="primary">Simpan Field</x-admin.button></div>
        </form>
    </x-admin.modal>

    <!-- Add Ticket Modal -->
    <x-admin.modal name="add-ticket-modal" title="Tambah Kategori Tiket" icon="plus" maxWidth="3xl" :viewportScroll="true">
        <form wire:submit="addTicket" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama
                    Kategori</label>
                <x-admin.input wire:model="newHarga.kategori" placeholder="Contoh: VIP, Reguler..." required
                    :error="$errors->first('newHarga.kategori')" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Stok
                        (Qty)</label>
                    <x-admin.input type="number" wire:model="newHarga.qty" min="0" required
                        :error="$errors->first('newHarga.qty')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Harga
                        (Rp)</label>
                    <x-admin.input type="number" wire:model="newHarga.harga" min="0" required
                        :error="$errors->first('newHarga.harga')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Maksimal per
                        Pemesanan</label>
                    <x-admin.input type="number" wire:model="newHarga.max_order_qty" min="1" required
                        :error="$errors->first('newHarga.max_order_qty')" />
                </div>
            </div>
            @include('livewire.partials.ticket-promo-fields', ['modelPrefix' => 'newHarga'])
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Deskripsi
                    Tiket</label>
                <textarea wire:model="newHarga.description" rows="2" placeholder="Deskripsi kategori tiket (opsional)"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"></textarea>
                @error('newHarga.description')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 mt-6">
                <x-admin.button type="button" x-on:click="close()" variant="ghost">Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" icon="save" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="addTicket">Simpan Tiket</span>
                    <span wire:loading wire:target="addTicket">Memproses...</span>
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Seat Buyer Info Modal -->
    <x-admin.modal name="seat-info-modal" title="Informasi Kursi Terkunci" icon="lock" maxWidth="lg">
        @if ($inspectedSeat)
            @php
                $seatCart = $inspectedSeat->cart;
                $isSoldSeat = $inspectedSeat->status === \App\Models\EventSeat::STATUS_SOLD;
            @endphp
            <div class="space-y-4">
                <div class="p-3.5 rounded-xl border text-xs leading-relaxed flex items-start gap-2.5 {{ $isSoldSeat ? 'bg-slate-50 dark:bg-slate-800/70 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200' : 'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200' }}">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 {{ $isSoldSeat ? 'text-slate-600 dark:text-slate-300' : 'text-blue-600 dark:text-blue-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <div>
                        @if ($isSoldSeat)
                            <p class="font-bold">Kursi sudah dibeli dari sistem GoTik.</p>
                            <p class="mt-0.5 text-slate-500 dark:text-slate-400">Ketersediaan kursi yang sudah dibeli user terkunci permanen dan tidak dapat dibuka secara manual.</p>
                        @else
                            <p class="font-bold">Kursi sedang dipesan (proses pembayaran) di GoTik.</p>
                            <p class="mt-0.5 opacity-85">Kursi terkunci sementara hingga batas waktu pembayaran pembeli berakhir.</p>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 dark:border-slate-700 divide-y divide-slate-100 dark:divide-slate-700 text-sm">
                    <div class="px-4 py-3 flex items-center justify-between gap-4">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Nomor Kursi</span>
                        <span class="font-extrabold text-slate-900 dark:text-white">
                            {{ $inspectedSeat->seat_code }} · {{ $inspectedSeat->section }}
                            @if ($inspectedSeat->harga)
                                <span class="text-indigo-600 dark:text-indigo-400 font-semibold">({{ $inspectedSeat->harga->kategori }})</span>
                            @endif
                        </span>
                    </div>

                    <div class="px-4 py-3 flex items-center justify-between gap-4">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Status</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $isSoldSeat ? 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' }}">
                            {{ $isSoldSeat ? 'Terjual via GoTik' : 'Direservasi (Checkout)' }}
                        </span>
                    </div>

                    @if ($seatCart)
                        <div class="px-4 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Pembeli</span>
                            <span class="font-bold text-slate-800 dark:text-slate-100 text-right">
                                {{ $seatCart->buyerName() }}
                                @if ($seatCart->isGuest())
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[10px] font-bold text-slate-600 dark:text-slate-300">GUEST</span>
                                @endif
                            </span>
                        </div>

                        <div class="px-4 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Email</span>
                            <span class="text-slate-700 dark:text-slate-200 text-right break-all">{{ $seatCart->buyerEmail() ?: '-' }}</span>
                        </div>

                        <div class="px-4 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">No. WhatsApp</span>
                            <span class="text-slate-700 dark:text-slate-200 text-right">{{ $seatCart->buyerPhone() ?: '-' }}</span>
                        </div>

                        <div class="px-4 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Invoice</span>
                            <span class="font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $seatCart->invoice ?: '-' }}</span>
                        </div>

                        <div class="px-4 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Metode &amp; Waktu</span>
                            <span class="text-xs text-slate-600 dark:text-slate-300 text-right">
                                {{ strtoupper((string) ($seatCart->payment_type ?: 'Belum dipilih')) }}
                                @if ($seatCart->paid_at)
                                    · {{ $seatCart->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                @elseif ($seatCart->expires_at)
                                    · Batas bayar {{ $seatCart->expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                @endif
                            </span>
                        </div>
                    @else
                        <div class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                            Detail transaksi pembeli untuk kursi ini tidak ditemukan.
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-admin.button type="button" x-on:click="show = false" variant="ghost">Tutup</x-admin.button>
                    @if ($isSoldSeat && $seatCart && strtoupper((string) $seatCart->status) === \App\Models\Cart::STATUS_SUCCESS)
                        <x-admin.button type="button"
                            wire:click="openTransactionFromSeat('{{ $seatCart->uid }}')"
                            variant="primary"
                            icon="receipt"
                            loading-target="openTransactionFromSeat('{{ $seatCart->uid }}')">
                            Lihat Detail Transaksi
                        </x-admin.button>
                    @endif
                </div>
            </div>
        @endif
    </x-admin.modal>

    <!-- Edit Ticket Modal -->
    <x-admin.modal name="edit-ticket-modal" title="Edit Kategori Tiket" icon="pencil" maxWidth="3xl" :viewportScroll="true">
        <form wire:submit="updateTicket" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama
                    Kategori</label>
                <x-admin.input wire:model="editingHarga.kategori" placeholder="Contoh: VIP, Reguler..." required
                    :error="$errors->first('editingHarga.kategori')" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Stok
                        (Qty)</label>
                    <x-admin.input type="number" wire:model="editingHarga.qty" min="0" required
                        :error="$errors->first('editingHarga.qty')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Harga
                        (Rp)</label>
                    <x-admin.input type="number" wire:model="editingHarga.harga" min="0" required
                        :error="$errors->first('editingHarga.harga')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Maksimal per
                        Pemesanan</label>
                    <x-admin.input type="number" wire:model="editingHarga.max_order_qty" min="1" required
                        :error="$errors->first('editingHarga.max_order_qty')" />
                </div>
            </div>
            @include('livewire.partials.ticket-promo-fields', ['modelPrefix' => 'editingHarga'])
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Deskripsi
                    Tiket</label>
                <textarea wire:model="editingHarga.description" rows="2" placeholder="Deskripsi kategori tiket (opsional)"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"></textarea>
                @error('editingHarga.description')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 mt-6">
                <x-admin.button type="button" x-on:click="close()" variant="ghost">Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" icon="save">Simpan Perubahan</x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Delete Confirmation Modal -->
    <x-admin.modal-delete name="delete-ticket-modal" title="Hapus Kategori Tiket?"
        message="Data tiket akan dihapus permanen dari sistem. Pastikan Anda sudah memeriksa laporan penjualan sebelum melanjutkan.">
        <x-admin.button wire:click="deleteTicket" variant="primary"
            class="w-full !bg-rose-600 hover:!bg-rose-700 !py-3 shadow-lg shadow-rose-200" icon="trash-2">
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
    @if ($activeTab === 'transaksi' || $selectedTransaction)
        @include('livewire.dashboard.partials.transaction-detail-modal')
    @endif

    <!-- Participant Detail Modal -->
    @if (in_array($event->registration_mode, [\App\Models\Event::REGISTRATION_MODE_INDIVIDUAL, \App\Models\Event::REGISTRATION_MODE_TEAM], true))
        <x-admin.modal name="participant-detail-modal" title="Detail Peserta" icon="users" maxWidth="lg">
        <div wire:loading wire:target="showParticipantDetail" class="w-full py-12">
            <div class="flex flex-col items-center justify-center space-y-4">
                <div class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-sm text-slate-500 font-medium animate-pulse">Mengambil data peserta...</p>
            </div>
        </div>

        <div wire:loading.remove wire:target="showParticipantDetail">
            @if ($selectedRegistration)
                @php
                    $detailReg = $selectedRegistration;
                    $detailUser = $detailReg->user;
                    $detailCart = $detailReg->cart;
                    $detailIsTeam = $detailReg->registration_mode === \App\Models\Event::REGISTRATION_MODE_TEAM;
                    $detailAnswers = $detailReg->answers ?? [];
                    $detailRegFields = $event->registrationFields->where('scope', 'registration')->values();
                    $detailMemberFields = $event->registrationFields->where('scope', 'member')->values();
                    $detailAccountName = $detailUser?->name ?? 'Akun tidak ditemukan';
                    $detailAccountEmail = $detailUser?->email ?? '';
                    if (! $detailCart) {
                        $detailPaymentLabel = '-';
                    } elseif ($detailCart->payment_type === 'cash') {
                        $detailPaymentLabel = 'Cash';
                    } elseif ($detailCart->paymentGateway) {
                        $detailPaymentLabel = $detailCart->paymentGateway->payment;
                    } elseif (filled($detailCart->payment_type)) {
                        $detailPaymentLabel = ucwords(str_replace('_', ' ', (string) $detailCart->payment_type));
                    } else {
                        $detailPaymentLabel = '-';
                    }
                    $detailStatus = $detailReg->status ?: 'PENDING';
                    $detailDate = $detailReg->created_at?->format('d M Y, H:i');
                    $answerText = static function ($value) {
                        if (! is_scalar($value) && $value !== null) {
                            return '-';
                        }

                        return filled($value) ? (string) $value : '-';
                    };
                @endphp
                <div class="space-y-6">
                    <div class="flex justify-between items-start border-b border-slate-100 dark:border-slate-700 pb-4">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Invoice</p>
                            <p class="text-lg font-mono font-bold text-slate-800 dark:text-white">
                                {{ $detailReg->invoice ?: '-' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status</p>
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ in_array($detailStatus, ['SUCCESS', 'CANCELLED', 'EXPIRED'], true) ? ($detailStatus === 'SUCCESS' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700' : ($detailStatus === 'CANCELLED' ? 'bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-700' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700')) : 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700' }}">
                                {{ $detailStatus }}
                            </span>
                        </div>
                    </div>

                    @if ($detailIsTeam && filled($detailReg->team_name))
                        <div class="flex items-center gap-3 bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center">
                                <i data-lucide="shield" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Nama Tim</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ $detailReg->team_name }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center gap-4 bg-slate-50 dark:bg-slate-700/50 p-4 rounded-2xl">
                        <div
                            class="w-12 h-12 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold">
                            {{ mb_substr($detailAccountName, 0, 1) }}
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Akun Pendaftar</p>
                            <p class="text-sm font-bold text-slate-800 dark:text-white">{{ $detailAccountName }}</p>
                            <p class="text-xs text-slate-500">{{ $detailAccountEmail }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="flex justify-between border border-slate-100 dark:border-slate-700 rounded-xl px-3 py-2.5">
                            <span class="text-slate-500">Tanggal Pendaftaran</span>
                            <span class="font-bold text-slate-800 dark:text-white">{{ $detailDate }}</span>
                        </div>
                        <div class="flex justify-between border border-slate-100 dark:border-slate-700 rounded-xl px-3 py-2.5">
                            <span class="text-slate-500">Metode Pembayaran</span>
                            <span class="font-bold text-slate-800 dark:text-white">{{ $detailPaymentLabel }}</span>
                        </div>
                        <div class="flex justify-between border border-slate-100 dark:border-slate-700 rounded-xl px-3 py-2.5">
                            <span class="text-slate-500">Total</span>
                            <span class="font-bold text-slate-800 dark:text-white">
                                {{ $detailCart?->gross_amount !== null ? 'Rp '.number_format((int) $detailCart->gross_amount, 0, ',', '.') : '-' }}
                            </span>
                        </div>
                        <div class="flex justify-between border border-slate-100 dark:border-slate-700 rounded-xl px-3 py-2.5">
                            <span class="text-slate-500">Tipe</span>
                            <span class="font-bold text-slate-800 dark:text-white">{{ $detailIsTeam ? 'Tim' : 'Individu' }}</span>
                        </div>
                    </div>

                    @if ($detailRegFields->isNotEmpty())
                        <div>
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Data Pendaftaran</h4>
                            <div class="space-y-2">
                                @foreach ($detailRegFields as $field)
                                    @php $fieldAnswer = $detailAnswers[$field->id] ?? null; @endphp
                                    <div class="flex justify-between items-start gap-4 p-3 rounded-xl border border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800">
                                        <span class="text-slate-500">{{ $field->label }}</span>
                                        <span class="font-semibold text-slate-800 dark:text-white text-right">{{ $answerText($fieldAnswer) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($detailIsTeam)
                        <div>
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Daftar Anggota ({{ $detailReg->members->count() }})</h4>
                            <div class="space-y-3">
                                @forelse ($detailReg->members as $member)
                                    <div class="p-4 rounded-xl border {{ $member->is_captain ? 'border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-900/10' : 'border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800' }}">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Anggota {{ $loop->iteration }}</p>
                                            @if ($member->is_captain)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300">
                                                    <i data-lucide="star" class="w-3 h-3"></i>
                                                    Kapten
                                                </span>
                                            @endif
                                        </div>
                                        @if ($detailMemberFields->isEmpty())
                                            <p class="text-xs text-slate-400">Tidak ada field anggota untuk event ini.</p>
                                        @else
                                            <div class="space-y-1.5">
                                                @foreach ($detailMemberFields as $memberField)
                                                    @php $memberAnswer = $member->answers[$memberField->id] ?? null; @endphp
                                                    <div class="flex justify-between items-start gap-4 text-sm">
                                                        <span class="text-slate-500">{{ $memberField->label }}</span>
                                                        <span class="font-semibold text-slate-800 dark:text-white text-right">{{ $answerText($memberAnswer) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada anggota pada pendaftaran ini.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <div class="mt-8">
                        <x-admin.button x-on:click="show = false" variant="secondary" icon="x-circle"
                            class="w-full !py-3">
                            Tutup
                        </x-admin.button>
                    </div>
                </div>
            @endif
        </div>
        </x-admin.modal>
    @endif

    <!-- Resend Email Confirmation Modal -->
    <x-admin.modal name="resend-email-modal" title="Kirim Ulang Barcode?" icon="mail">
        <div class="text-center py-4">
            <div
                class="w-16 h-16 bg-emerald-50 dark:bg-emerald-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="mail" class="w-8 h-8 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed mb-6">
                Apakah Anda yakin ingin mengirim ulang barcode tiket ke email pembeli? Pastikan koneksi internet stabil
                agar proses pengiriman lancar.
            </p>
            <div class="mt-8 flex gap-3">
                <x-admin.button x-on:click="show = false" variant="secondary" class="w-full">
                    Batal
                </x-admin.button>
                <x-admin.button wire:click="resendEmail" variant="primary"
                    class="w-full !bg-emerald-600 hover:!bg-emerald-700 shadow-lg shadow-emerald-200" icon="send">
                    Ya, Kirim Sekarang
                </x-admin.button>
            </div>
        </div>
    </x-admin.modal>

    <!-- Add/Edit Talent Modal -->
    <x-admin.modal name="add-talent-modal" title="{{ $editingTalentId ? 'Edit Talent' : 'Tambah Talent' }}"
        icon="users">
        <!-- Loading State inside Modal -->
        <div wire:loading wire:target="editTalent, openAddTalentModal" class="w-full py-12">
            <div class="flex flex-col items-center justify-center space-y-4">
                <div class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-sm text-slate-500 font-medium animate-pulse">Menyiapkan form...</p>
            </div>
        </div>

        <div wire:loading.remove wire:target="editTalent, openAddTalentModal">
            <form wire:submit="addTalent" class="space-y-4">
                <div class="flex flex-col items-center justify-center mb-4">
                    <label for="talentImageUpload" class="relative inline-block cursor-pointer group">
                        <div
                            class="w-24 h-24 rounded-full overflow-hidden bg-slate-100 dark:bg-slate-700 border-2 border-dashed border-slate-300 dark:border-slate-600 flex items-center justify-center relative group-hover:border-indigo-400 transition-colors">
                            @if ($talentImage)
                                <img src="{{ $talentImage->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif ($existingTalentImage)
                                <img src="{{ asset('storage/talent/' . $existingTalentImage) }}"
                                    class="w-full h-full object-cover">
                            @else
                                <svg class="w-8 h-8 text-slate-300 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect>
                                    <circle cx="9" cy="9" r="2"></circle>
                                    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path>
                                </svg>
                            @endif
                            <span
                                class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity text-white text-[10px] font-bold uppercase tracking-wider">
                                Upload
                            </span>
                        </div>
                        <span
                            class="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-indigo-600 group-hover:bg-indigo-700 text-white border-2 border-white dark:border-slate-800 shadow-md flex items-center justify-center transition-colors"
                            title="Upload foto talent" aria-hidden="true">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path>
                                <circle cx="12" cy="13" r="3"></circle>
                            </svg>
                        </span>
                        <input id="talentImageUpload" type="file" wire:model="talentImage" class="hidden"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    </label>
                    @error('talentImage')
                        <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama
                        Talent</label>
                    <x-admin.input wire:model="talentName" placeholder="Contoh: Juicy Luicy, Reality Club..."
                        required />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Link
                        (Opsional)</label>
                    <x-admin.input wire:model="talentLink" placeholder="https://instagram.com/talent..." />
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <x-admin.button type="button" x-on:click="show = false" variant="ghost">Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary" icon="save" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="addTalent">
                            {{ $editingTalentId ? 'Update Talent' : 'Simpan Talent' }}
                        </span>
                        <span wire:loading wire:target="addTalent">Memproses...</span>
                    </x-admin.button>
                </div>
            </form>
        </div>
    </x-admin.modal>

    <!-- Delete Talent Modal -->
    <x-admin.modal-delete name="delete-talent-modal" title="Hapus Talent"
        message="Apakah Anda yakin ingin menghapus talent ini? Foto talent juga akan dihapus dari server.">
        <x-admin.button wire:click="deleteTalent" variant="primary"
            class="w-full !bg-rose-600 hover:!bg-rose-700 !py-3 shadow-lg shadow-rose-200" icon="trash-2">
            Ya, Hapus Talent
        </x-admin.button>
    </x-admin.modal-delete>

    <!-- Edit Seat Section Modal -->
    <x-admin.modal name="edit-seat-section-modal" title="Edit Zona Kursi" icon="pencil" maxWidth="xl" :viewportScroll="true">
        <form wire:submit="updateSeatSection" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kategori Tiket</label>
                    <select wire:model="editingSeatHargaId"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach ($seatHargaOptions as $hargaOption)
                            <option value="{{ $hargaOption->id }}">
                                {{ $hargaOption->kategori }} (Rp {{ number_format($hargaOption->effectivePrice(), 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    @error('editingSeatHargaId') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Zona / Section</label>
                    <x-admin.input wire:model="editingSeatSectionName" placeholder="VIP / CAT 1 / TRIBUN" required :error="$errors->first('editingSeatSectionName')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Baris (pisahkan koma)</label>
                    <x-admin.input wire:model="editingSeatRows" placeholder="A,B,C" required :error="$errors->first('editingSeatRows')" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kursi per Baris (angka atau koma)</label>
                    <x-admin.input type="text" wire:model="editingSeatsPerRow" placeholder="Contoh: 10 atau 5,10" required :error="$errors->first('editingSeatsPerRow')" />
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <x-admin.button type="button" x-on:click="close()" variant="ghost">Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" icon="save" loadingTarget="updateSeatSection">
                    Simpan Perubahan
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Delete Seat Section Modal -->
    <x-admin.modal-delete name="delete-seat-section-modal" title="Hapus Zona Kursi?"
        message="Seluruh kursi yang belum dipesan pada zona ini akan dihapus.">
        <x-admin.button type="button" wire:click="clearSeatSection" loadingTarget="clearSeatSection"
            variant="primary" class="w-full !bg-rose-600 hover:!bg-rose-700 !py-3 shadow-lg shadow-rose-200" icon="trash-2">
            Ya, Hapus Zona
        </x-admin.button>
    </x-admin.modal-delete>

    <script>
        function refreshIcons() {
            if (typeof lucide === 'undefined' || window.__dashboardLucideScheduled) return;
            window.__dashboardLucideScheduled = true;
            requestAnimationFrame(() => {
                window.__dashboardLucideScheduled = false;
                lucide.createIcons();
            });
        }

        document.addEventListener('livewire:init', () => {
            refreshIcons();
            Livewire.hook('morph.updated', refreshIcons);
        });

        document.addEventListener('livewire:navigated', refreshIcons);
        document.addEventListener('DOMContentLoaded', refreshIcons);
    </script>
</div>

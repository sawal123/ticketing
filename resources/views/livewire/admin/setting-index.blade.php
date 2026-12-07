<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Pengaturan Sistem</h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm">Kelola identitas visual, identitas legal, dan optimasi mesin pencari (SEO).</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Sidebar Tabs -->
        <div class="lg:col-span-1 space-y-2">
            <button wire:click="setTab('logo')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'logo' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="image" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Logo & Icon</span>
            </button>
            <button wire:click="setTab('empty-state')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'empty-state' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="image-off" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Tampilan Empty State</span>
            </button>
            <button wire:click="setTab('seo')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'seo' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="search" class="w-5 h-5"></i>
                <span class="font-medium text-sm">SEO Meta</span>
            </button>
            <button wire:click="setTab('legal')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'legal' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="file-badge" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Identitas Legal</span>
            </button>
            <button wire:click="setTab('bank')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'bank' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="landmark" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Rekening Owner</span>
            </button>
            <button wire:click="setTab('lite-mou')"
                class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 {{ $activeTab === 'lite-mou' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
                <span class="font-medium text-sm">MoU Ringan (Lite)</span>
            </button>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-3 space-y-6">
            @if ($activeTab === 'logo')
                <!-- Logo Settings -->
                <x-admin.card title="Pengaturan Logo" icon="image">
                    <form wire:submit.prevent="updateLogo" class="space-y-6">
                        <div class="flex flex-col md:flex-row items-start gap-8">
                            <div class="w-full md:w-1/3">
                                <div class="relative group aspect-video rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-700 border-2 border-dashed border-slate-200 dark:border-slate-600 flex items-center justify-center">
                                    @if ($new_logo)
                                        <img src="{{ $new_logo->temporaryUrl() }}" class="max-w-full max-h-full object-contain p-4">
                                    @elseif ($logo)
                                        <img src="{{ asset('storage/logo/' . $logo) }}" class="max-w-full max-h-full object-contain p-4">
                                    @else
                                        <div class="text-center p-6">
                                            <i data-lucide="image-plus" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                                            <p class="text-xs text-slate-400">Belum ada logo</p>
                                        </div>
                                    @endif
                                </div>
                                <p class="text-[10px] text-slate-400 mt-2 text-center uppercase tracking-widest font-bold">Preview Logo</p>
                            </div>
                            
                            <div class="flex-1 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Unggah Logo Baru</label>
                                    <div class="flex items-center gap-3">
                                        <input type="file" wire:model="new_logo" id="logo-input" class="hidden" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                        <label for="logo-input" class="px-4 py-2.5 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-xl text-sm font-bold cursor-pointer hover:bg-indigo-100 transition-colors flex items-center gap-2">
                                            <i data-lucide="upload" class="w-4 h-4"></i>
                                            Pilih File
                                        </label>
                                        <span class="text-xs text-slate-400">Maks. 2MB (PNG, JPG, SVG)</span>
                                    </div>
                                    @error('new_logo') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                                </div>
                                
                                <div class="pt-4">
                                    <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                        <span wire:loading.remove>Simpan Logo</span>
                                        <span wire:loading.flex class="items-center gap-2">
                                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                            Memproses...
                                        </span>
                                    </x-admin.button>
                                </div>
                            </div>
                        </div>
                    </form>
                </x-admin.card>

                <!-- Icon Settings -->
                <x-admin.card title="Pengaturan Icon (Favicon)" icon="smartphone">
                    <form wire:submit.prevent="updateIcon" class="space-y-6">
                        <div class="flex flex-col md:flex-row items-start gap-8">
                            <div class="w-24">
                                <div class="aspect-square rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-700 border-2 border-dashed border-slate-200 dark:border-slate-600 flex items-center justify-center">
                                    @if ($new_icon)
                                        <img src="{{ $new_icon->temporaryUrl() }}" class="w-12 h-12 object-contain">
                                    @elseif ($icon)
                                        <img src="{{ asset('storage/icon/' . $icon) }}" class="w-12 h-12 object-contain">
                                    @else
                                        <i data-lucide="help-circle" class="w-8 h-8 text-slate-300"></i>
                                    @endif
                                </div>
                                <p class="text-[10px] text-slate-400 mt-2 text-center uppercase tracking-widest font-bold">Favicon</p>
                            </div>
                            
                            <div class="flex-1 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Unggah Icon Baru</label>
                                    <div class="flex items-center gap-3">
                                        <input type="file" wire:model="new_icon" id="icon-input" class="hidden" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                        <label for="icon-input" class="px-4 py-2.5 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-xl text-sm font-bold cursor-pointer hover:bg-emerald-100 transition-colors flex items-center gap-2">
                                            <i data-lucide="upload" class="w-4 h-4"></i>
                                            Pilih File
                                        </label>
                                        <span class="text-xs text-slate-400">Maks. 1MB (Square PNG/ICO)</span>
                                    </div>
                                    @error('new_icon') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                                </div>
                                
                                <div class="pt-4">
                                    <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                        <span wire:loading.remove>Simpan Icon</span>
                                        <span wire:loading.flex class="items-center gap-2">
                                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                            Memproses...
                                        </span>
                                    </x-admin.button>
                                </div>
                            </div>
                        </div>
                    </form>
                </x-admin.card>
            @endif

            @if ($activeTab === 'empty-state')
                <!-- Empty State Settings -->
                <x-admin.card title="Pengaturan Tampilan Event Tidak Ditemukan" icon="image-off">
                    <form wire:submit.prevent="updateEmptyState" class="space-y-6">
                        <div class="flex flex-col md:flex-row items-start gap-8">
                            <div class="w-full md:w-1/3">
                                <div class="relative group aspect-video rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-700/50 border-2 border-dashed border-slate-200 dark:border-slate-600 flex items-center justify-center p-4">
                                    @if ($new_nodata_image)
                                        <img src="{{ $new_nodata_image->temporaryUrl() }}" class="max-w-full max-h-full object-contain">
                                    @elseif ($nodata_image)
                                        <img src="{{ asset('storage/setting/' . $nodata_image) }}" class="max-w-full max-h-full object-contain">
                                    @else
                                        <img src="{{ asset('/storage/setting/nodata.svg') }}" class="max-w-full max-h-full object-contain">
                                    @endif
                                </div>
                                <p class="text-[10px] text-slate-400 mt-2 text-center uppercase tracking-widest font-bold">Preview Gambar Ilustrasi</p>
                                @if ($nodata_image)
                                    <div class="text-center mt-2">
                                        <button type="button" wire:click="resetEmptyStateImage" wire:confirm="Kembalikan ke ilustrasi bawaan?" class="text-xs text-rose-500 hover:text-rose-600 font-medium transition-colors">
                                            Reset ke Ilustrasi Default
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Unggah Gambar Ilustrasi Baru</label>
                                    <div class="flex items-center gap-3">
                                        <input type="file" wire:model="new_nodata_image" id="nodata-input" class="hidden" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                        <label for="nodata-input" class="px-4 py-2.5 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-xl text-sm font-bold cursor-pointer hover:bg-indigo-100 transition-colors flex items-center gap-2">
                                            <i data-lucide="upload" class="w-4 h-4"></i>
                                            Pilih Gambar
                                        </label>
                                        <span class="text-xs text-slate-400">Maks. 2MB (JPG, PNG, WEBP)</span>
                                    </div>
                                    @error('new_nodata_image') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Judul Pesan</label>
                                    <input type="text" wire:model.defer="nodata_title" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Tidak ada event yang ditemukan">
                                    @error('nodata_title') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Subjudul / Deskripsi Petunjuk</label>
                                    <textarea rows="3" wire:model.defer="nodata_subtitle" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200 resize-none" placeholder="Coba ubah kata kunci pencarian Anda atau jelajahi kategori event populer di bawah ini."></textarea>
                                    @error('nodata_subtitle') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                                </div>

                                <div class="pt-2">
                                    <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                        <span wire:loading.remove>Simpan Tampilan Empty State</span>
                                        <span wire:loading.flex class="items-center gap-2">
                                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                            Memproses...
                                        </span>
                                    </x-admin.button>
                                </div>
                            </div>
                        </div>
                    </form>
                </x-admin.card>
            @endif

            @if ($activeTab === 'seo')
                <!-- SEO Meta Settings -->
                <x-admin.card title="Optimasi Mesin Pencari (SEO)" icon="search">
                    <form wire:submit.prevent="updateSEO" class="space-y-6">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Keywords (Kata Kunci)</label>
                                <input type="text" wire:model="keyword" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="tiket konser, gotik, festival musik...">
                                <p class="text-[10px] text-slate-400 mt-1.5 ml-1">Pisahkan dengan koma (,)</p>
                                @error('keyword') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Deskripsi Meta</label>
                                <textarea wire:model="description" rows="4" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="GOTIK adalah platform ticketing konser terpercaya..."></textarea>
                                <div class="flex justify-between mt-1.5 px-1">
                                    <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Rekomendasi: 150-160 karakter</p>
                                    <p class="text-[10px] {{ strlen($description) > 160 ? 'text-rose-500' : 'text-slate-400' }} font-bold">{{ strlen($description) }} Karakter</p>
                                </div>
                                @error('description') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>Simpan Pengaturan SEO</span>
                                <span wire:loading.flex class="items-center gap-2">
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                    Memproses...
                                </span>
                            </x-admin.button>
                        </div>
                    </form>
                </x-admin.card>

                <!-- SEO Preview -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-6">
                    <h4 class="text-sm font-bold text-slate-700 dark:text-slate-200 mb-4 flex items-center gap-2">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                        Preview di Google
                    </h4>
                    <div class="space-y-1">
                        <p class="text-[#1a0dab] dark:text-[#8ab4f8] text-xl hover:underline cursor-pointer">GOTIK - Tiket Konser & Festival Terpercaya</p>
                        <p class="text-[#006621] dark:text-[#34a853] text-sm">https://go-tik.com</p>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed max-w-2xl">
                            {{ $description ?: 'Tambahkan deskripsi meta untuk melihat pratinjau di sini...' }}
                        </p>
                    </div>
                </div>
            @endif

            @if ($activeTab === 'legal')
                <x-admin.card title="Identitas Legal" icon="file-badge">
                    <form wire:submit.prevent="updateLegalProfile" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Nama Badan Usaha / Pengelola</label>
                                <input type="text" wire:model.defer="company_name" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Contoh: PT Gotik Indonesia">
                                @error('company_name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Legalitas / NIB</label>
                                <input type="text" wire:model.defer="legal_id" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Masukkan legalitas atau NIB resmi">
                                @error('legal_id') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Alamat</label>
                                <textarea wire:model.defer="address" rows="4" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Alamat lengkap badan usaha atau pengelola"></textarea>
                                @error('address') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Nama Pemilik / Wakil / Penanggung Jawab</label>
                                <input type="text" wire:model.defer="representative_name" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Nama wakil resmi">
                                @error('representative_name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Jabatan</label>
                                <input type="text" wire:model.defer="representative_position" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Contoh: Direktur Utama">
                                @error('representative_position') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Email Resmi</label>
                                <input type="email" wire:model.defer="email" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="legal@example.com">
                                @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">WhatsApp / Telepon</label>
                                <input type="text" wire:model.defer="phone" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="08xxxxxxxxxx">
                                @error('phone') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Website / Platform</label>
                                <input type="url" wire:model.defer="website" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="https://go-tik.com">
                                @error('website') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <x-admin.button type="submit" variant="primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>Simpan Identitas Legal</span>
                                <span wire:loading.flex class="items-center gap-2">
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                    Memproses...
                                </span>
                            </x-admin.button>
                        </div>
                    </form>
                </x-admin.card>
            @elseif($activeTab === 'bank')
                <x-admin.card title="Rekening Owner" icon="landmark">
                    <form wire:submit.prevent="updateOwnerBankAccount" class="space-y-6">
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Kelola data rekening bank utama milik Owner/Platform.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Nama Bank</label>
                                <input type="text" wire:model.defer="bank_name" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Contoh: BCA / Mandiri / BRI" required>
                                @error('bank_name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Nomor Rekening</label>
                                <input type="text" wire:model.defer="bank_account_number" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Contoh: 1234567890" required>
                                @error('bank_account_number') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Nama Pemilik Rekening (Atas Nama)</label>
                                <input type="text" wire:model.defer="bank_account_holder" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white placeholder-slate-400 transition-all duration-200" placeholder="Contoh: CV. Pilar Amana Perkasa" required>
                                @error('bank_account_holder') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <x-admin.button type="submit" variant="primary" loadingTarget="updateOwnerBankAccount">
                                Simpan Rekening Owner
                            </x-admin.button>
                        </div>
                    </form>
                </x-admin.card>
            @elseif($activeTab === 'lite-mou')
                <x-admin.card title="Pengaturan Skema MoU Ringan (Lite)">
                    <form wire:submit="updateLiteMouConfig" class="space-y-5">
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Atur aktivasi dan batas maksimal kuota tiket default untuk event skala kecil yang menggunakan Skema MoU Ringan (tanpa upload PDF MoU).
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 uppercase tracking-wider">Batas Maksimal Tiket Default</label>
                                <input type="number" min="1" max="100000" wire:model="liteMouMaxTickets"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700/50 border-0 ring-1 ring-slate-200 dark:ring-slate-600 focus:ring-2 focus:ring-indigo-600 rounded-2xl text-slate-900 dark:text-white">
                                @error('liteMouMaxTickets') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 dark:border-slate-600 px-4 py-3 bg-slate-50 dark:bg-slate-700/50">
                                <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Aktifkan Skema Lite</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" wire:model="liteMouEnabled" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-200 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <x-admin.button type="submit" variant="primary" loadingTarget="updateLiteMouConfig">
                                Simpan Skema MoU Ringan
                            </x-admin.button>
                        </div>
                    </form>
                </x-admin.card>
            @endif
        </div>
    </div>
</div>

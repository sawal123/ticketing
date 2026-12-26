@php
    $isPromoField = $modelPrefix . '.is_promo';
    $promoTypeField = $modelPrefix . '.promo_type';
    $promoValueField = $modelPrefix . '.promo_value';
    $hargaField = $modelPrefix . '.harga';

    $isBundleField = $modelPrefix . '.is_bundle';
    $bundleSizeField = $modelPrefix . '.bundle_size';
    $bundleNormalPriceField = $modelPrefix . '.bundle_normal_price';

    $earlyEnabledField = $modelPrefix . '.early_bird_enabled';
    $earlyPriceField = $modelPrefix . '.early_bird_price';
    $earlyQuotaField = $modelPrefix . '.early_bird_quota';
    $earlyEndsAtField = $modelPrefix . '.early_bird_ends_at';

    $flashEnabledField = $modelPrefix . '.flash_sale_enabled';
    $flashPriceField = $modelPrefix . '.flash_sale_price';
    $flashStartsAtField = $modelPrefix . '.flash_sale_starts_at';
    $flashEndsAtField = $modelPrefix . '.flash_sale_ends_at';
    $flashQuotaField = $modelPrefix . '.flash_sale_quota';

    $promoModeErrorField = $modelPrefix . '.promo_mode';
@endphp

<div class="space-y-4 ticket-promo-panel">
    <style>
        .ticket-promo-panel input::placeholder {
            color: #94a3b8;
            opacity: 1;
        }
        html.dark .ticket-promo-panel input::placeholder {
            color: #94a3b8;
            opacity: 0.75;
        }
    </style>
    <!-- 1. Paket Bundling (Independen) -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50 p-4 space-y-3"
        x-data="{ isBundle: @entangle($isBundleField) }">
        <label class="flex items-center justify-between gap-3 cursor-pointer">
            <div>
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Paket Bundling (Opsional)</span>
                <span class="block text-[11px] text-slate-500 dark:text-slate-400">Gabungkan beberapa tiket dalam 1 paket hemat (contoh: Couple 2 tiket atau Squad 4 tiket)</span>
            </div>
            <input type="checkbox" x-model="isBundle"
                class="h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
        </label>

        <div x-show="isBundle" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end pt-3 border-t border-slate-200 dark:border-slate-700">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tiket per Paket</label>
                <input type="number" min="2" max="50" wire:model="{{ $bundleSizeField }}" placeholder="Contoh: 2"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                @error($bundleSizeField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Harga Pembanding (Opsional)</label>
                <input type="number" min="0" wire:model="{{ $bundleNormalPriceField }}" placeholder="Contoh: 400000"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                @error($bundleNormalPriceField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <!-- 2. Skema Kampanye Harga (Saling Eksklusif: Normal / Harga Promo / Early Bird / Flash Sale) -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50 p-4 space-y-4"
        x-data="{
            isPromo: @entangle($isPromoField),
            earlyEnabled: @entangle($earlyEnabledField),
            flashEnabled: @entangle($flashEnabledField),
            promoType: @entangle($promoTypeField),
            promoValue: @entangle($promoValueField),
            basePrice: @entangle($hargaField),
            get activeScheme() {
                if (this.flashEnabled) return 'flash_sale';
                if (this.earlyEnabled) return 'early_bird';
                if (this.isPromo) return 'promo';
                return 'normal';
            },
            setScheme(mode) {
                this.isPromo = mode === 'promo';
                this.earlyEnabled = mode === 'early_bird';
                this.flashEnabled = mode === 'flash_sale';
            },
            get numericBase() {
                return Math.max(0, parseInt(this.basePrice, 10) || 0);
            },
            get numericVal() {
                return Math.max(0, parseInt(this.promoValue, 10) || 0);
            },
            get discountAmount() {
                if (!this.isPromo || this.numericBase <= 0 || this.numericVal <= 0) return 0;
                if (this.promoType === 'persen') {
                    const pct = Math.min(99, this.numericVal);
                    return Math.min(this.numericBase - 1, Math.round((this.numericBase * pct) / 100));
                }
                return Math.min(this.numericBase - 1, this.numericVal);
            },
            get finalPrice() {
                return Math.max(0, this.numericBase - this.discountAmount);
            },
            get discountPercent() {
                if (this.discountAmount <= 0 || this.numericBase <= 0) return 0;
                if (this.promoType === 'persen') return Math.max(1, Math.min(99, this.numericVal));
                return Math.max(1, Math.min(99, Math.round((this.discountAmount / this.numericBase) * 100)));
            },
            formatRp(n) {
                return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
            }
        }">
        <div>
            <span class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Skema Harga Diskon / Kampanye</span>
            <span class="block text-[11px] text-slate-500 dark:text-slate-400">Pilih salah satu skema harga aktif untuk kategori ini</span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <button type="button" x-on:click="setScheme('normal')"
                :class="activeScheme === 'normal'
                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 dark:border-indigo-500 shadow-sm'
                    : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600'"
                class="px-3 py-2.5 rounded-xl border text-xs font-bold text-center transition-all cursor-pointer">
                Harga Normal
            </button>
            <button type="button" x-on:click="setScheme('promo')"
                :class="activeScheme === 'promo'
                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 dark:border-indigo-500 shadow-sm'
                    : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600'"
                class="px-3 py-2.5 rounded-xl border text-xs font-bold text-center transition-all cursor-pointer">
                Harga Promo
            </button>
            <button type="button" x-on:click="setScheme('early_bird')"
                :class="activeScheme === 'early_bird'
                    ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 dark:border-emerald-500 shadow-sm'
                    : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600'"
                class="px-3 py-2.5 rounded-xl border text-xs font-bold text-center transition-all cursor-pointer">
                Early Bird
            </button>
            <button type="button" x-on:click="setScheme('flash_sale')"
                :class="activeScheme === 'flash_sale'
                    ? 'border-rose-500 bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 dark:border-rose-500 shadow-sm'
                    : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600'"
                class="px-3 py-2.5 rounded-xl border text-xs font-bold text-center transition-all cursor-pointer">
                Flash Sale
            </button>
        </div>

        @error($promoModeErrorField)
            <p class="text-xs font-semibold text-rose-500">{{ $message }}</p>
        @enderror

        <!-- Panel: Harga Promo -->
        <div x-show="activeScheme === 'promo'" x-cloak class="space-y-3 pt-3 border-t border-slate-200 dark:border-slate-700">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jenis Promo</label>
                    <select wire:model="{{ $promoTypeField }}" x-model="promoType"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="persen">Persen (%)</option>
                        <option value="rupiah">Rupiah (Rp)</option>
                    </select>
                    @error($promoTypeField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5"
                        x-text="promoType === 'persen' ? 'Potongan (%)' : 'Potongan (Rp)'">Potongan</label>
                    <input type="number" min="1" :max="promoType === 'persen' ? 99 : null"
                        wire:model="{{ $promoValueField }}" x-model="promoValue"
                        :placeholder="promoType === 'persen' ? 'Contoh: 15' : 'Contoh: 25000'"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($promoValueField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div x-show="discountAmount > 0"
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-700 px-4 py-2.5 text-xs">
                <span class="font-semibold text-emerald-700 dark:text-emerald-300">Preview di Landing:</span>
                <div class="flex items-center gap-2">
                    <span class="line-through text-slate-400" x-text="formatRp(numericBase)"></span>
                    <span class="font-extrabold text-emerald-700 dark:text-emerald-300" x-text="formatRp(finalPrice)"></span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold"
                        x-text="'-' + discountPercent + '%'"></span>
                </div>
            </div>
        </div>

        <!-- Panel: Early Bird Otomatis -->
        <div x-show="activeScheme === 'early_bird'" x-cloak class="space-y-3 pt-3 border-t border-slate-200 dark:border-slate-700">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Harga otomatis beralih kembali ke harga normal saat kuota Early Bird terpenuhi atau melewati batas waktu.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Harga Early Bird (Rp)</label>
                    <input type="number" min="1" wire:model="{{ $earlyPriceField }}" placeholder="Contoh: 100000"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($earlyPriceField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kuota Early Bird</label>
                    <input type="number" min="1" wire:model="{{ $earlyQuotaField }}" placeholder="Contoh: 50"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($earlyQuotaField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Berakhir Pada (WIB)</label>
                    <input type="datetime-local" wire:model="{{ $earlyEndsAtField }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($earlyEndsAtField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- Panel: Flash Sale Berjadwal -->
        <div x-show="activeScheme === 'flash_sale'" x-cloak class="space-y-3 pt-3 border-t border-slate-200 dark:border-slate-700">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Harga khusus hanya aktif selama rentang waktu terjadwal dan kuota Flash Sale masih tersedia.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Harga Flash Sale (Rp)</label>
                    <input type="number" min="1" wire:model="{{ $flashPriceField }}" placeholder="Contoh: 75000"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($flashPriceField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kuota Flash Sale (Opsional)</label>
                    <input type="number" min="1" wire:model="{{ $flashQuotaField }}" placeholder="Kosong = ikut stok kategori"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($flashQuotaField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Mulai (WIB)</label>
                    <input type="datetime-local" wire:model="{{ $flashStartsAtField }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($flashStartsAtField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Selesai (WIB)</label>
                    <input type="datetime-local" wire:model="{{ $flashEndsAtField }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error($flashEndsAtField) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>
</div>

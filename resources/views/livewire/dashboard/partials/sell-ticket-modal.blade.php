<!-- MODAL JUAL TIKET (POS SYSTEM - 0ms Alpine.js + Eager-Loaded Data) -->
<!-- Livewire-updated POS events payload (placed outside wire:ignore so Livewire re-renders update stock) -->
<span id="pos-data-payload" x-ref="posData" data-pos-events="{{ base64_encode(json_encode($posEventsPayload)) }}" class="hidden"></span>

<div
    wire:ignore
    x-data="{
        events: [],
        selectedEventUid: '',
        selectedEvent: null,
        selectedTickets: [],
        buyerName: '',
        buyerEmail: '',
        buyerBirthday: '',
        buyerGender: '',
        partnerId: '',
        voucherInput: '',
        appliedVoucher: null,
        voucherError: '',
        voucherChecking: false,
        isDirectEntry: false,
        submitting: false,
        clientError: '',
        init() {
            this.syncEvents();
        },
        syncEvents(freshData = null) {
            if (freshData && Array.isArray(freshData)) {
                this.events = freshData;
            } else {
                const el = document.getElementById('pos-data-payload') || this.$refs.posData;
                const raw = el?.dataset?.posEvents;
                if (!raw) return;
                try {
                    const bytes = Uint8Array.from(atob(raw), c => c.charCodeAt(0));
                    this.events = JSON.parse(new TextDecoder().decode(bytes));
                } catch (e) {
                    console.error('Failed to parse pos events', e);
                }
            }
            if (this.selectedEventUid) {
                this.selectedEvent = this.events.find(e => e.uid === this.selectedEventUid) || null;
            }
        },
        formatNumber(val) {
            return (Number(val) || 0).toLocaleString('id-ID');
        },
        selectEvent(uid) {
            const ev = this.events.find(e => e.uid === uid);
            if (!ev) return;
            this.selectedEventUid = ev.uid;
            this.selectedEvent = ev;
            this.selectedTickets = [];
            this.clientError = '';
            this.appliedVoucher = null;
            this.voucherInput = '';
            this.voucherError = '';
        },
        addTicket(ticketId, selectEl) {
            const id = parseInt(ticketId, 10);
            if (selectEl) selectEl.value = '';
            if (!id || !this.selectedEvent) return;
            const ticket = (this.selectedEvent.tickets || []).find(t => Number(t.id) === id);
            if (!ticket || ticket.status !== 'active' || ticket.remaining_stock < 1) {
                this.clientError = 'Tiket tidak aktif atau sudah sold out.';
                return;
            }
            this.clientError = '';
            const existing = this.selectedTickets.find(i => Number(i.id) === id);
            if (existing) {
                if (existing.qty < existing.max_qty) {
                    existing.qty += 1;
                }
                return;
            }
            this.selectedTickets.push({
                id: ticket.id,
                name: ticket.kategori,
                price: Number(ticket.harga) || 0,
                original_price: Number(ticket.original_harga ?? ticket.harga) || 0,
                is_promo: Boolean(ticket.is_promo),
                promo_percent: Number(ticket.promo_percent) || 0,
                qty: 1,
                max_qty: Number(ticket.remaining_stock) || 0,
            });
        },
        increaseQty(index) {
            const item = this.selectedTickets[index];
            if (!item) return;
            item.qty = Math.min(item.max_qty, (parseInt(item.qty, 10) || 1) + 1);
        },
        decreaseQty(index) {
            const item = this.selectedTickets[index];
            if (!item) return;
            item.qty = Math.max(1, (parseInt(item.qty, 10) || 1) - 1);
        },
        clampQty(index) {
            const item = this.selectedTickets[index];
            if (!item) return;
            let qty = parseInt(item.qty, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > item.max_qty) qty = item.max_qty;
            item.qty = qty;
        },
        removeTicket(index) {
            this.selectedTickets.splice(index, 1);
        },
        async applyVoucher() {
            const code = (this.voucherInput || '').trim();
            if (!code) {
                this.voucherError = 'Masukkan kode promo terlebih dahulu.';
                return;
            }
            if (!this.selectedEventUid) {
                this.voucherError = 'Pilih event terlebih dahulu.';
                return;
            }
            if (this.subtotal <= 0) {
                this.voucherError = 'Pilih tiket terlebih dahulu.';
                return;
            }
            this.voucherError = '';
            this.voucherChecking = true;
            try {
                const ticketIds = this.selectedTickets.map(i => i.id);
                const res = await $wire.checkVoucherPos(code, this.selectedEventUid, this.subtotal, ticketIds);
                if (res && res.valid) {
                    this.appliedVoucher = res;
                    this.voucherError = '';
                } else {
                    this.appliedVoucher = null;
                    this.voucherError = (res && res.message) ? res.message : 'Kode promo tidak valid.';
                }
            } catch (err) {
                this.voucherError = 'Gagal memvalidasi kode promo.';
            } finally {
                this.voucherChecking = false;
            }
        },
        removeVoucher() {
            this.appliedVoucher = null;
            this.voucherInput = '';
            this.voucherError = '';
        },
        get subtotal() {
            return this.selectedTickets.reduce((sum, item) => sum + ((Number(item.price) || 0) * (parseInt(item.qty, 10) || 0)), 0);
        },
        get voucherDiscount() {
            if (!this.appliedVoucher) return 0;
            if (this.subtotal < (this.appliedVoucher.min_beli || 0)) return 0;
            if (this.appliedVoucher.unit === 'persen') {
                let disc = Math.round(((Number(this.appliedVoucher.nominal) || 0) / 100) * this.subtotal);
                if (this.appliedVoucher.max_disc > 0) {
                    disc = Math.min(disc, this.appliedVoucher.max_disc);
                }
                return disc;
            }
            return Math.min(Number(this.appliedVoucher.nominal) || 0, this.subtotal);
        },
        get netSubtotal() {
            return Math.max(0, this.subtotal - this.voucherDiscount);
        },
        get taxPercent() {
            return this.selectedEvent ? (Number(this.selectedEvent.fee) || 0) : 0;
        },
        get tax() {
            return Math.round((this.taxPercent / 100) * this.netSubtotal);
        },
        get cashFeeFixed() {
            return this.selectedEvent ? (Number(this.selectedEvent.cash_fee_fixed) || 0) : 0;
        },
        get cashFeePercent() {
            return this.selectedEvent ? (Number(this.selectedEvent.cash_fee_percent) || 0) : 0;
        },
        get cashFee() {
            if (!this.selectedEvent) return 0;
            const fixed = this.cashFeeFixed;
            const pct = this.cashFeePercent;
            const pctAmt = pct > 0 ? Math.round((pct / 100) * this.netSubtotal) : 0;
            return Math.max(0, fixed + pctAmt);
        },
        get total() {
            return this.netSubtotal + this.tax + this.cashFee;
        },
        resetForm() {
            this.selectedEventUid = '';
            this.selectedEvent = null;
            this.selectedTickets = [];
            this.buyerName = '';
            this.buyerEmail = '';
            this.buyerBirthday = '';
            this.buyerGender = '';
            this.partnerId = '';
            this.voucherInput = '';
            this.appliedVoucher = null;
            this.voucherError = '';
            this.voucherChecking = false;
            this.isDirectEntry = false;
            this.submitting = false;
            this.clientError = '';
        },
        submitCheckout() {
            if (this.submitting) return;
            if (!this.selectedEventUid || this.selectedTickets.length === 0) {
                this.clientError = 'Pilih minimal 1 kategori tiket terlebih dahulu.';
                return;
            }
            this.clientError = '';
            this.submitting = true;
            $wire.submitCashPos({
                event_uid: this.selectedEventUid,
                selected_tickets: this.selectedTickets.map(i => ({ id: i.id, qty: parseInt(i.qty, 10) || 1 })),
                buyer_name: this.buyerName,
                buyer_email: this.buyerEmail,
                buyer_birthday: this.buyerBirthday,
                buyer_gender: this.buyerGender,
                partner_id: this.partnerId || null,
                voucher_code: this.appliedVoucher ? this.appliedVoucher.code : null,
                is_direct_entry: this.cashFee > 0 ? false : this.isDirectEntry,
            }).finally(() => {
                this.submitting = false;
            });
        },
    }"
    x-on:open-modal.window="
        const name = $event.detail?.name || (Array.isArray($event.detail) ? $event.detail[0]?.name : null);
        if (name === 'sell-modal') { syncEvents(); }
        if (name === 'cash-transaction-success-modal') { resetForm(); syncEvents(); }
    "
    x-on:pos-events-updated.window="syncEvents($event.detail?.events || $event.detail)"
>
    <x-admin.modal name="sell-modal" title="Jual Tiket" icon="shopping-cart" maxWidth="lg" :viewportScroll="true">
        <div class="space-y-4 sm:space-y-6">
            <!-- Dynamic Event Title Subheader -->
            <div x-show="selectedEvent" style="display: none;" class="-mt-2 sm:-mt-3 flex items-center justify-between gap-2 rounded-xl bg-indigo-50/70 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800/50 px-3 py-1.5 sm:px-3.5 sm:py-2">
                <span class="text-xs font-extrabold uppercase tracking-wide text-indigo-700 dark:text-indigo-300 truncate" x-text="selectedEvent?.name || ''"></span>
                <button type="button" x-on:click="resetForm()" class="text-[11px] font-bold text-slate-500 hover:text-indigo-600 dark:text-slate-400 whitespace-nowrap">
                    Ganti Event
                </button>
            </div>

            <!-- Flash & Validation Messages -->
            @if (session()->has('success'))
                <div class="p-3.5 sm:p-4 text-xs sm:text-sm text-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 rounded-2xl border border-emerald-100 dark:border-emerald-800 flex items-center gap-3">
                    <i data-lucide="check-circle" class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0"></i>
                    <span class="font-bold">{{ session('success') }}</span>
                </div>
            @endif
            @if (session()->has('error'))
                <div class="p-3.5 sm:p-4 text-xs sm:text-sm text-rose-700 bg-rose-50 dark:bg-rose-900/30 rounded-2xl border border-rose-100 dark:border-rose-800 flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0"></i>
                    <span class="font-bold">{{ session('error') }}</span>
                </div>
            @endif
            <div x-show="clientError" style="display: none;" class="p-3 sm:p-3.5 text-xs font-semibold text-rose-700 bg-rose-50 dark:bg-rose-900/30 rounded-2xl border border-rose-200 dark:border-rose-800" x-text="clientError"></div>

            <!-- STEP 1: PILIH EVENT (0ms Instant) -->
            <div x-show="!selectedEvent" class="space-y-3 sm:space-y-4">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest px-1">Daftar Event Aktif</p>
                <div class="grid grid-cols-1 gap-2.5 sm:gap-3">
                    <template x-for="ev in events" :key="ev.uid">
                        <button type="button" x-on:click="selectEvent(ev.uid)"
                            class="w-full p-3 sm:p-4 flex items-center gap-3 sm:gap-4 bg-slate-50 dark:bg-slate-900 rounded-2xl hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-all border border-slate-200 dark:border-slate-700 hover:border-indigo-300 text-left group">
                            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl overflow-hidden flex-shrink-0 ring-2 ring-slate-200 dark:ring-slate-700 group-hover:ring-indigo-300">
                                <img :src="ev.cover" class="w-full h-full object-cover" :alt="ev.name">
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-slate-800 dark:text-white truncate uppercase text-xs" x-text="ev.name"></h4>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Mulai Transaksi</p>
                            </div>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-slate-300 group-hover:text-indigo-500 group-hover:translate-x-1 transition-all"></i>
                        </button>
                    </template>
                    <template x-if="events.length === 0">
                        <div class="text-center py-8">
                            <i data-lucide="calendar-x" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                            <p class="text-slate-500 italic text-sm">Tidak ada event aktif.</p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- STEP 2: FORM TRANSAKSI (0ms Instant State & Live Total, Global Scroll) -->
            <div x-show="selectedEvent" style="display: none;" class="space-y-4 sm:space-y-5">
                <!-- Ticket Selector -->
                <div class="space-y-2.5 sm:space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider px-1">Tambah Kategori Tiket</label>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400 italic">Pilih tiket untuk menambah ke keranjang</span>
                    </div>
                    <div class="relative">
                        <select x-on:change="addTicket($event.target.value, $event.target)"
                            class="w-full p-2.5 sm:p-3 pl-11 sm:pl-12 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-all outline-none appearance-none">
                            <option value="">-- Pilih Tiket --</option>
                            <template x-for="ticket in (selectedEvent?.tickets || [])" :key="ticket.id">
                                <option :value="ticket.id"
                                    :disabled="ticket.status !== 'active' || ticket.remaining_stock < 1"
                                    x-text="ticket.kategori + ' (Rp ' + formatNumber(ticket.harga) + (ticket.is_promo ? ' • -' + ticket.promo_percent + '%' : '') + ') - ' + (ticket.status !== 'active' ? 'Nonaktif' : (ticket.remaining_stock < 1 ? 'Sold Out' : 'Sisa ' + formatNumber(ticket.remaining_stock)))">
                                </option>
                            </template>
                        </select>
                        <i data-lucide="tag" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                    @error('selectedTickets')
                        <p class="text-xs font-medium text-rose-500 px-1">{{ $message }}</p>
                    @enderror

                    <!-- Cart Items -->
                    <div class="space-y-2">
                        <template x-for="(item, index) in selectedTickets" :key="item.id">
                            <div class="flex items-center gap-3 sm:gap-4 p-3 sm:p-4 bg-indigo-50/50 dark:bg-indigo-900/10 border border-indigo-100 dark:border-indigo-800/50 rounded-xl sm:rounded-2xl">
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-xs sm:text-sm font-black text-slate-800 dark:text-white uppercase truncate" x-text="item.name"></h5>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <template x-if="item.is_promo">
                                            <span class="text-[10px] text-slate-400 line-through" x-text="'Rp ' + formatNumber(item.original_price)"></span>
                                        </template>
                                        <p class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400" x-text="'Rp ' + formatNumber(item.price) + ' / tiket'"></p>
                                        <template x-if="item.is_promo && item.promo_percent > 0">
                                            <span class="px-1.5 py-0.5 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 text-[9px] font-extrabold" x-text="'-' + item.promo_percent + '%'"></span>
                                        </template>
                                    </div>
                                    <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400" x-text="'Stok tersedia: ' + formatNumber(item.max_qty)"></p>
                                </div>
                                <div class="flex items-center gap-2 sm:gap-3">
                                    <div class="flex items-center bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg overflow-hidden h-8 sm:h-9 shadow-sm">
                                        <button type="button" x-on:click="decreaseQty(index)"
                                            class="px-2 sm:px-2.5 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold text-xs sm:text-sm">-</button>
                                        <input type="number" min="1" :max="item.max_qty"
                                            x-model.number="item.qty" x-on:change="clampQty(index)"
                                            class="w-10 sm:w-12 text-center text-xs font-black text-slate-800 dark:text-slate-100 bg-transparent border-x border-slate-100 dark:border-slate-700 outline-none">
                                        <button type="button" x-on:click="increaseQty(index)"
                                            :disabled="item.qty >= item.max_qty"
                                            class="px-2 sm:px-2.5 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold text-xs sm:text-sm disabled:opacity-30 disabled:cursor-not-allowed">+</button>
                                    </div>
                                    <button type="button" x-on:click="removeTicket(index)"
                                        class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors border border-rose-100 dark:border-rose-900/50"
                                        title="Hapus item">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-1 0v14a2 2 0 01-2 2H9a2 2 0 01-2-2V6h10z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                        <template x-if="selectedTickets.length === 0">
                            <div class="p-3.5 sm:p-4 border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl sm:rounded-2xl text-center">
                                <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase">Keranjang Kosong</p>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="h-px bg-slate-100 dark:bg-slate-700"></div>

                <!-- Promo Code / Voucher Section -->
                <div class="space-y-2">
                    <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider px-1">Kode Promo / Voucher (Opsional)</label>
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <input type="text" x-model="voucherInput" x-bind:disabled="appliedVoucher !== null || voucherChecking"
                                placeholder="CONTOH: PROMOHEMAT"
                                class="w-full p-2.5 sm:p-3 pl-11 sm:pl-12 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm uppercase font-mono font-bold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-indigo-500 outline-none disabled:opacity-60">
                            <i data-lucide="ticket" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                        <template x-if="!appliedVoucher">
                            <x-admin.button type="button" x-on:click="applyVoucher()" x-bind:disabled="voucherChecking || !voucherInput.trim()" variant="secondary" size="md">
                                <span x-show="!voucherChecking">Terapkan</span>
                                <span x-show="voucherChecking" style="display: none;">Cek...</span>
                            </x-admin.button>
                        </template>
                        <template x-if="appliedVoucher">
                            <x-admin.button type="button" x-on:click="removeVoucher()" variant="danger" size="md">
                                Hapus
                            </x-admin.button>
                        </template>
                    </div>
                    <template x-if="appliedVoucher">
                        <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold px-1 flex items-center gap-1">
                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                            <span>Promo <strong><span x-text="appliedVoucher.code"></span></strong> aktif! Potongan Rp <span x-text="formatNumber(voucherDiscount)"></span></span>
                        </p>
                    </template>
                    <template x-if="voucherError">
                        <p class="text-xs text-rose-500 font-medium px-1" x-text="voucherError"></p>
                    </template>
                </div>

                <div class="h-px bg-slate-100 dark:bg-slate-700"></div>

                <!-- Buyer Info Form -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <p class="text-[11px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Informasi Pembeli</p>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium">* Wajib diisi</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 px-1">Nama Lengkap <span class="text-rose-500 font-bold">*</span></label>
                            <input type="text" x-model="buyerName" placeholder="Nama Lengkap" class="w-full p-2.5 sm:p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-indigo-500 outline-none">
                            @error('buyerName') <p class="text-xs text-rose-500 px-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 px-1">Email Pembeli <span class="text-rose-500 font-bold">*</span></label>
                            <input type="email" x-model="buyerEmail" placeholder="Email Pembeli" class="w-full p-2.5 sm:p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-indigo-500 outline-none">
                            @error('buyerEmail') <p class="text-xs text-rose-500 px-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 px-1">Tanggal Lahir <span class="text-slate-400 text-[10px] font-normal">(Opsional)</span></label>
                            <input type="date" x-model="buyerBirthday" class="w-full p-2.5 sm:p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 outline-none">
                            @error('buyerBirthday') <p class="text-xs text-rose-500 px-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 px-1">Jenis Kelamin <span class="text-slate-400 text-[10px] font-normal">(Opsional)</span></label>
                            <select x-model="buyerGender" class="w-full p-2.5 sm:p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option value="">Jenis Kelamin</option>
                                <option value="pria">Pria</option>
                                <option value="wanita">Wanita</option>
                            </select>
                            @error('buyerGender') <p class="text-xs text-rose-500 px-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Partner & Status Transaksi Cash -->
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider px-1">Partner (Opsional)</label>
                        <select x-model="partnerId" class="w-full p-2.5 sm:p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="">-- Pilih Partner --</option>
                            @foreach($availablePartners as $partner)
                                <option value="{{ $partner->uid }}">{{ $partner->name }}</option>
                            @endforeach
                        </select>
                        @error('partnerId') <p class="text-xs text-rose-500 px-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Card Status Transaksi Cash & Check-in Langsung -->
                    <div class="p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/80 space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100/80 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold">
                                <i data-lucide="badge-check" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                <span>Transaksi cash langsung dianggap lunas</span>
                            </div>
                            <template x-if="cashFee > 0">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100/80 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-[10px] font-bold">
                                    <i data-lucide="lock" class="w-3 h-3"></i>
                                    Terkunci: Biaya Belum Disetujui
                                </span>
                            </template>
                        </div>
                        <div class="pt-0.5">
                            <label class="inline-flex items-center gap-2 select-none" :class="cashFee > 0 ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'">
                                <input type="checkbox" x-model="isDirectEntry" :disabled="cashFee > 0" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-50">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Langsung Masuk</span>
                            </label>
                            <template x-if="cashFee > 0">
                                <p class="mt-1 text-[11px] text-amber-600 dark:text-amber-400 font-medium leading-snug">
                                    * Opsi langsung masuk dinonaktifkan karena biaya transaksi tunai belum disetujui Admin.
                                </p>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- SUMMARY & CHECKOUT -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 space-y-3.5 pb-1">
                    <!-- Ringkasan Biaya Bersih & Seimbang -->
                    <div class="rounded-xl sm:rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/80 p-3 sm:p-3.5 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span class="font-medium">Subtotal</span>
                            <span class="font-bold text-slate-800 dark:text-white" x-text="'Rp ' + formatNumber(subtotal)"></span>
                        </div>
                        <template x-if="voucherDiscount > 0">
                            <div class="flex items-center justify-between text-rose-600 dark:text-rose-400">
                                <span class="font-medium" x-text="'Diskon Promo (' + (appliedVoucher?.code || '') + ')'"></span>
                                <span class="font-bold" x-text="'- Rp ' + formatNumber(voucherDiscount)"></span>
                            </div>
                        </template>
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span class="font-medium" x-text="'Pajak (' + taxPercent + '%)'"></span>
                            <span class="font-bold text-slate-800 dark:text-white" x-text="'Rp ' + formatNumber(tax)"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span class="font-medium">Biaya Layanan (Tunai)</span>
                            <div class="text-right">
                                <template x-if="cashFee > 0">
                                    <div>
                                        <span class="font-bold text-slate-800 dark:text-white" x-text="'Rp ' + formatNumber(cashFee)"></span>
                                        <span class="text-[10px] text-slate-400 font-normal ml-1" x-text="'(Rp ' + formatNumber(cashFeeFixed) + ' + ' + cashFeePercent + '%)'"></span>
                                    </div>
                                </template>
                                <template x-if="cashFee === 0">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-extrabold uppercase text-[11px] tracking-wide">Free</span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Utama -->
                    <x-admin.button type="button" x-on:click="submitCheckout()" x-bind:disabled="submitting" variant="primary"
                        class="w-full py-3.5 sm:py-4 text-base sm:text-lg font-black tracking-widest shadow-xl shadow-indigo-100 dark:shadow-none">
                        <span x-show="!submitting" x-text="'BAYAR Rp ' + formatNumber(total)"></span>
                        <span x-show="submitting" style="display: none;" class="inline-flex items-center gap-2 uppercase">
                            <svg class="animate-spin h-5 w-5 text-white" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Memproses...
                        </span>
                    </x-admin.button>

                    <!-- Tombol Batal Sekunder Terpisah -->
                    <div class="pt-1">
                        <button type="button" x-on:click="resetForm(); close()"
                            class="w-full py-2.5 px-4 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition-colors uppercase tracking-wider">
                            Batalkan Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </x-admin.modal>
</div>

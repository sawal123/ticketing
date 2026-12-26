<div class="flex flex-col gap-5" x-data="{}" wire:key="jual-tiket-ots-page-root">
    <!-- Top Page Bar -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 shadow-sm">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-12 h-12 rounded-xl overflow-hidden flex-shrink-0 border border-slate-200 dark:border-slate-700 bg-indigo-50 dark:bg-indigo-900/40 flex items-center justify-center">
                <img src="{{ $eventPayload['cover'] }}" class="w-full h-full object-cover" alt="{{ $eventModel->event }}"
                    onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.classList.remove('hidden'); }">
                <i data-lucide="calendar" class="w-5 h-5 text-indigo-600 dark:text-indigo-400 hidden"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300">
                        <i data-lucide="ticket" class="w-3 h-3"></i>
                        Jual Tiket OTS
                    </span>
                    <span class="text-xs text-slate-400 dark:text-slate-500">Pembayaran Tunai / On The Spot</span>
                </div>
                <h1 class="text-base sm:text-xl font-black text-slate-900 dark:text-white truncate uppercase tracking-tight">
                    {{ $eventModel->event }}
                </h1>
            </div>
        </div>

        <div class="flex-shrink-0">
            <x-admin.button type="button" variant="secondary" icon="repeat" class="w-full md:w-auto justify-center"
                onclick="window.openOtsEventModal ? window.openOtsEventModal() : window.dispatchEvent(new CustomEvent('open-modal', { detail: { name: 'ots-select-event-modal' } }))">
                Ganti Event
            </x-admin.button>
        </div>
    </div>

    <!-- Livewire Payload Bridge -->
    <span id="ots-event-payload" data-ots-event="{{ base64_encode(json_encode($eventPayload)) }}" class="hidden"></span>

    <!-- Dedicated OTS Ticket Input Form (Full Page, Not Modal) -->
    <div wire:key="ots-pos-form-container" wire:ignore
        x-data="{
            eventData: null,
            selectedTickets: [],
            selectedSeatIds: [],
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
                this.syncEvent();
            },
            syncEvent(freshData = null) {
                if (freshData && typeof freshData === 'object') {
                    this.eventData = freshData;
                } else {
                    const el = document.getElementById('ots-event-payload');
                    const raw = el?.dataset?.otsEvent;
                    if (!raw) return;
                    try {
                        const bytes = Uint8Array.from(atob(raw), c => c.charCodeAt(0));
                        this.eventData = JSON.parse(new TextDecoder().decode(bytes));
                    } catch (e) {
                        console.error('Failed to parse OTS event payload', e);
                    }
                }
            },
            formatNumber(val) {
                return (Number(val) || 0).toLocaleString('id-ID');
            },
            addTicket(ticketId, selectEl) {
                const id = parseInt(ticketId, 10);
                if (selectEl) selectEl.value = '';
                if (!id || !this.eventData) return;

                const ticket = (this.eventData.tickets || []).find(t => Number(t.id) === id);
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
                const currentQty = parseInt(item.qty, 10) || 1;
                if (currentQty <= 1) {
                    this.removeTicket(index);
                    return;
                }
                item.qty = currentQty - 1;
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
                if (this.selectedTickets.length === 0 && this.selectedSeatIds.length === 0) {
                    this.appliedVoucher = null;
                    this.voucherError = '';
                }
            },
            get allSeatsById() {
                const map = {};
                const sections = this.eventData?.seat_sections || [];
                for (const section of sections) {
                    for (const row of (section.rows || [])) {
                        for (const seat of (row.seats || [])) {
                            map[Number(seat.id)] = seat;
                        }
                    }
                }
                return map;
            },
            get selectedSeatsList() {
                const map = this.allSeatsById;
                return this.selectedSeatIds
                    .map(id => map[Number(id)])
                    .filter(Boolean);
            },
            get nonSeatedTickets() {
                return (this.eventData?.tickets || []).filter(t => !t.has_seat_map);
            },
            toggleSeat(seat) {
                if (!seat || seat.status !== 'available') return;
                const id = Number(seat.id);
                const idx = this.selectedSeatIds.indexOf(id);
                if (idx >= 0) {
                    this.selectedSeatIds.splice(idx, 1);
                } else {
                    this.selectedSeatIds.push(id);
                }
                this.clientError = '';
            },
            isSeatSelected(seatId) {
                return this.selectedSeatIds.includes(Number(seatId));
            },
            clearSeats() {
                this.selectedSeatIds = [];
            },
            seatButtonStyle(seat) {
                if (this.isSeatSelected(seat.id)) {
                    return 'background-color:#4f46e5;border-color:#4338ca;color:#ffffff;';
                }
                if (seat.status === 'available') {
                    return 'background-color:#ecfdf5;border-color:#10b981;color:#065f46;';
                }
                if (seat.status === 'reserved') {
                    return 'background-color:#fffbeb;border-color:#f59e0b;color:#92400e;opacity:0.7;cursor:not-allowed;';
                }
                if (seat.status === 'sold') {
                    return 'background-color:#f1f5f9;border-color:#94a3b8;color:#475569;opacity:0.7;cursor:not-allowed;';
                }
                return 'background-color:#fff1f2;border-color:#f43f5e;color:#9f1239;opacity:0.65;cursor:not-allowed;';
            },
            async applyVoucher() {
                const code = (this.voucherInput || '').trim();
                if (!code) {
                    this.voucherError = 'Masukkan kode promo terlebih dahulu.';
                    return;
                }
                if (this.subtotal <= 0) {
                    this.voucherError = 'Pilih tiket atau kursi terlebih dahulu.';
                    return;
                }
                this.voucherError = '';
                this.voucherChecking = true;
                try {
                    const ticketIds = [...new Set([
                        ...this.selectedTickets.map(i => Number(i.id)),
                        ...this.selectedSeatsList.map(s => Number(s.harga_id)),
                    ])];
                    const res = await $wire.checkVoucherPos(code, this.eventData?.uid || '', this.subtotal, ticketIds);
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
                const manualTotal = this.selectedTickets.reduce((sum, item) => sum + ((Number(item.price) || 0) * (parseInt(item.qty, 10) || 0)), 0);
                const seatsTotal = this.selectedSeatsList.reduce((sum, seat) => sum + (Number(seat.harga_price) || 0), 0);
                return manualTotal + seatsTotal;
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
                return this.eventData ? (Number(this.eventData.fee) || 0) : 0;
            },
            get tax() {
                return Math.round((this.taxPercent / 100) * this.netSubtotal);
            },
            get cashFeeFixed() {
                return this.eventData ? (Number(this.eventData.cash_fee_fixed) || 0) : 0;
            },
            get cashFeePercent() {
                return this.eventData ? (Number(this.eventData.cash_fee_percent) || 0) : 0;
            },
            get cashFee() {
                if (!this.eventData) return 0;
                const pctAmt = this.cashFeePercent > 0 ? Math.round((this.cashFeePercent / 100) * this.netSubtotal) : 0;
                return Math.max(0, this.cashFeeFixed + pctAmt);
            },
            get total() {
                return this.netSubtotal + this.tax + this.cashFee;
            },
            resetForm() {
                this.selectedTickets = [];
                this.selectedSeatIds = [];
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
                if (this.selectedTickets.length === 0 && this.selectedSeatIds.length === 0) {
                    this.clientError = 'Pilih minimal 1 kategori tiket atau kursi terlebih dahulu.';
                    return;
                }
                if (!(this.buyerName || '').trim() || !(this.buyerEmail || '').trim()) {
                    this.clientError = 'Nama lengkap dan email pembeli wajib diisi.';
                    return;
                }
                this.clientError = '';
                this.submitting = true;
                $wire.submitCashPos({
                    event_uid: this.eventData?.uid || '',
                    selected_tickets: this.selectedTickets.map(i => ({ id: i.id, qty: parseInt(i.qty, 10) || 1 })),
                    seat_ids: this.selectedSeatIds.map(id => Number(id)),
                    buyer_name: this.buyerName.trim(),
                    buyer_email: this.buyerEmail.trim(),
                    buyer_birthday: this.buyerBirthday || null,
                    buyer_gender: this.buyerGender || null,
                    partner_id: this.partnerId || null,
                    voucher_code: this.appliedVoucher ? this.appliedVoucher.code : null,
                    is_direct_entry: this.cashFee > 0 ? false : this.isDirectEntry,
                }).finally(() => {
                    this.submitting = false;
                });
            }
        }"
        x-on:ots-event-updated.window="syncEvent($event.detail?.eventData || $event.detail)"
        x-on:ots-reset-form.window="resetForm()"
        x-on:ots-checkout-error.window="clientError = $event.detail?.message || (Array.isArray($event.detail) ? $event.detail[0]?.message : '') || ''"
        x-on:open-modal.window="if (($event.detail?.name || (Array.isArray($event.detail) ? $event.detail[0]?.name : null)) === 'ots-success-modal') { resetForm(); }">

        <div x-show="clientError" style="display: none;"
            class="mb-5 p-4 text-xs font-semibold text-rose-700 bg-rose-50 dark:bg-rose-900/30 rounded-2xl border border-rose-200 dark:border-rose-800"
            x-text="clientError"></div>

        @if (session()->has('error'))
            <div class="mb-5 p-4 text-xs text-rose-700 bg-rose-50 dark:bg-rose-900/30 rounded-2xl border border-rose-100 dark:border-rose-800 flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column: Ticket Selection, Voucher, Buyer Info, Partner & Direct Entry -->
            <div class="lg:col-span-7 flex flex-col gap-5">
                <!-- Card 1: Denah Kursi (jika aktif) & Kategori Tiket -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 sm:p-6 shadow-sm flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white">
                            <span x-text="eventData?.seat_map_enabled ? '1. Pilih Kursi & Kategori Tiket' : '1. Pilih Kategori Tiket'"></span>
                        </h2>
                        <span class="text-xs text-slate-400" x-text="eventData?.seat_map_enabled ? 'Klik kursi di denah atau pilih kategori reguler' : 'Pilih kategori untuk menambah ke keranjang'"></span>
                    </div>

                    <!-- Interactive Seat Map Picker (Hybrid / Seated Categories) -->
                    <template x-if="eventData?.seat_map_enabled && (eventData?.seat_sections || []).length > 0">
                        <div class="flex flex-col gap-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Denah Kursi Interaktif</span>
                                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-500"></span> Tersedia</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-indigo-600"></span> Dipilih</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-500"></span> Direservasi</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-400"></span> Terjual</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-500"></span> Nonaktif</span>
                                </div>
                            </div>

                            <div class="w-full py-1.5 rounded-lg bg-slate-200 dark:bg-slate-800 text-center text-[10px] font-black tracking-widest uppercase text-slate-600 dark:text-slate-300">
                                PANGGUNG / STAGE
                            </div>

                            <div class="flex flex-col gap-3">
                                <template x-for="section in (eventData?.seat_sections || [])" :key="section.section">
                                    <div class="p-3 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex flex-col gap-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-700 pb-2">
                                            <div class="flex items-center gap-2">
                                                <span class="font-extrabold text-xs uppercase text-slate-900 dark:text-white" x-text="section.section"></span>
                                                <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400" x-text="section.harga_kategori + ' · Rp ' + formatNumber(section.harga_price)"></span>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-2 overflow-x-auto pb-1">
                                            <template x-for="row in (section.rows || [])" :key="section.section + '-' + row.row_label">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-6 text-center text-xs font-bold text-slate-400 flex-shrink-0" x-text="row.row_label"></span>
                                                    <div class="flex flex-wrap gap-2">
                                                        <template x-for="seat in (row.seats || [])" :key="seat.id">
                                                            <button type="button"
                                                                x-on:click="toggleSeat(seat)"
                                                                :disabled="seat.status !== 'available'"
                                                                :style="seatButtonStyle(seat)"
                                                                class="px-2 py-1 rounded-lg border text-[11px] font-bold transition-all"
                                                                x-text="row.row_label + seat.seat_number"
                                                                :title="seat.seat_code + ' (' + seat.status + ')'">
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <template x-if="selectedSeatsList.length > 0">
                                <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 text-xs">
                                    <div class="font-semibold text-indigo-800 dark:text-indigo-200">
                                        Kursi dipilih (<span x-text="selectedSeatsList.length"></span>):
                                        <span class="font-bold" x-text="selectedSeatsList.map(s => s.seat_code).join(', ')"></span>
                                    </div>
                                    <button type="button" x-on:click="clearSeats()" class="font-bold text-rose-600 hover:underline">
                                        Reset Kursi
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div x-show="nonSeatedTickets.length > 0">
                        <template x-if="eventData?.seat_map_enabled">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tiket Tanpa Denah Kursi (Reguler / Standing)</label>
                        </template>
                        <select x-on:change="addTicket($event.target.value, $event.target)"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih Kategori Tiket --</option>
                            <template x-for="ticket in nonSeatedTickets" :key="ticket.id">
                                <option :value="ticket.id"
                                    :disabled="ticket.status !== 'active' || ticket.remaining_stock < 1"
                                    x-text="ticket.kategori + ' - Rp ' + formatNumber(ticket.harga) + (ticket.is_promo ? ' (Promo)' : '') + ' [Sisa: ' + ticket.remaining_stock + ']' + (ticket.status !== 'active' ? ' (Nonaktif)' : (ticket.remaining_stock < 1 ? ' (Habis)' : ''))">
                                </option>
                            </template>
                        </select>
                    </div>

                    <!-- Cart List -->
                    <div class="space-y-3">
                        <template x-for="(item, index) in selectedTickets" :key="item.id">
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="font-bold text-sm text-slate-800 dark:text-white truncate" x-text="item.name"></p>
                                        <template x-if="item.is_promo">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-300"
                                                x-text="'-' + item.promo_percent + '%'"></span>
                                        </template>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Rp <span x-text="formatNumber(item.price)"></span> &middot; Maks <span x-text="item.max_qty"></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <button type="button" x-on:click="decreaseQty(index)"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-100 dark:hover:bg-slate-700">-</button>
                                    <input type="number" min="1" :max="item.max_qty" x-model.number="item.qty" x-on:change="clampQty(index)"
                                        class="w-14 text-center py-1.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-sm font-bold text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <button type="button" x-on:click="increaseQty(index)"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-100 dark:hover:bg-slate-700">+</button>
                                    <button type="button" x-on:click="removeTicket(index)" title="Hapus dari keranjang" aria-label="Hapus tiket dari keranjang"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            <line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedTickets.length === 0 && selectedSeatsList.length === 0">
                            <div class="p-6 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 text-center text-xs font-bold uppercase tracking-wider text-slate-400">
                                Keranjang Kosong
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Card 2: Voucher & Partner -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 sm:p-6 shadow-sm space-y-4">
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white">2. Promo &amp; Partner (Opsional)</h2>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Kode Promo / Voucher</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="voucherInput" x-on:keydown.enter.prevent="applyVoucher()" placeholder="CONTOH: PROMOHEMAT"
                                class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <template x-if="!appliedVoucher">
                                <x-admin.button type="button" variant="secondary" x-on:click="applyVoucher()" x-bind:disabled="voucherChecking">
                                    Terapkan
                                </x-admin.button>
                            </template>
                            <template x-if="appliedVoucher">
                                <x-admin.button type="button" variant="danger" x-on:click="removeVoucher()">
                                    Hapus
                                </x-admin.button>
                            </template>
                        </div>
                        <p x-show="voucherError" style="display: none;" class="text-xs text-rose-500 font-semibold" x-text="voucherError"></p>
                        <p x-show="appliedVoucher" style="display: none;" class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold"
                            x-text="'Voucher ' + (appliedVoucher?.code || '') + ' aktif (- Rp ' + formatNumber(voucherDiscount) + ')'"></p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Partner Penjualan</label>
                        <select x-model="partnerId"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih Partner --</option>
                            @foreach ($availablePartners as $partner)
                                <option value="{{ $partner->uid }}">{{ $partner->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Card 3: Informasi Pembeli -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white">3. Informasi Pembeli</h2>
                        <span class="text-xs text-rose-500 font-semibold">* Wajib diisi</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input type="text" x-model="buyerName" placeholder="Nama Lengkap Pembeli"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Email Pembeli <span class="text-rose-500">*</span></label>
                            <input type="email" x-model="buyerEmail" placeholder="email@contoh.com"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Tanggal Lahir <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <input type="date" x-model="buyerBirthday"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Jenis Kelamin <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <select x-model="buyerGender"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="pria">Pria</option>
                                <option value="wanita">Wanita</option>
                            </select>
                        </div>
                    </div>

                    <!-- Direct Entry Guard -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                <i data-lucide="badge-check" class="w-4 h-4"></i>
                                Transaksi cash langsung dianggap lunas
                            </span>
                            <template x-if="cashFee > 0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 text-[11px] font-bold">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                    Terkunci: Biaya Belum Disetujui
                                </span>
                            </template>
                        </div>
                        <label class="inline-flex items-center gap-2 pt-1" :class="cashFee > 0 ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'">
                            <input type="checkbox" x-model="isDirectEntry" :disabled="cashFee > 0"
                                class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Langsung Masuk (Check-in otomatis)</span>
                        </label>
                        <template x-if="cashFee > 0">
                            <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">
                                * Opsi langsung masuk dinonaktifkan karena biaya transaksi tunai belum disetujui Admin.
                            </p>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sticky Payment Summary -->
            <div class="lg:col-span-5 lg:sticky lg:top-6">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 sm:p-6 shadow-sm flex flex-col gap-5">
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white">Ringkasan Pembayaran</h2>

                    <div class="flex flex-col gap-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-4 text-sm">
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span>Subtotal</span>
                            <span class="font-bold text-slate-900 dark:text-white" x-text="'Rp ' + formatNumber(subtotal)"></span>
                        </div>
                        <template x-if="voucherDiscount > 0">
                            <div class="flex items-center justify-between text-rose-600 dark:text-rose-400">
                                <span x-text="'Diskon Promo (' + (appliedVoucher?.code || '') + ')'"></span>
                                <span class="font-bold" x-text="'- Rp ' + formatNumber(voucherDiscount)"></span>
                            </div>
                        </template>
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span x-text="'Pajak (' + taxPercent + '%)'"></span>
                            <span class="font-bold text-slate-900 dark:text-white" x-text="'Rp ' + formatNumber(tax)"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                            <span>Biaya Layanan (Tunai)</span>
                            <div>
                                <template x-if="cashFee > 0">
                                    <span class="font-bold text-slate-900 dark:text-white" x-text="'Rp ' + formatNumber(cashFee)"></span>
                                </template>
                                <template x-if="cashFee === 0">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-extrabold uppercase text-xs">Free</span>
                                </template>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
                            <span class="font-extrabold text-slate-900 dark:text-white uppercase text-xs tracking-wider">Total Bayar</span>
                            <span class="text-xl font-black text-indigo-600 dark:text-indigo-400" x-text="'Rp ' + formatNumber(total)"></span>
                        </div>
                    </div>

                    <div>
                        <x-admin.button type="button" x-on:click="submitCheckout()" x-bind:disabled="submitting" variant="primary"
                            class="w-full py-3 text-sm font-black tracking-wider justify-center">
                            <span x-show="!submitting" x-text="'BAYAR Rp ' + formatNumber(total)"></span>
                            <span x-show="submitting" style="display: none;" class="inline-flex items-center gap-2 uppercase">
                                <span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                                Memproses...
                            </span>
                        </x-admin.button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TIKET BERHASIL TERJUAL -->
    <x-admin.modal name="ots-success-modal" title="Tiket Berhasil Terjual" icon="check-circle" :teleport="false">
        @if (!empty($cashTransactionResult))
            <div class="flex flex-col gap-5">
                <div class="flex flex-col items-center text-center">
                    <div class="w-16 h-16 rounded-full bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center mb-3">
                        <i data-lucide="check-circle" class="w-9 h-9 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <h3 class="text-lg font-black text-slate-800 dark:text-white uppercase tracking-tight">Tiket Berhasil Terjual</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $cashTransactionResult['event_name'] ?? '-' }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-100 dark:border-slate-700">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Pembeli</p>
                        <p class="font-bold text-slate-800 dark:text-white">{{ $cashTransactionResult['buyer_name'] ?? '-' }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $cashTransactionResult['buyer_email'] ?? '-' }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-100 dark:border-slate-700">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Invoice</p>
                        <p class="font-mono font-bold text-slate-800 dark:text-white">{{ $cashTransactionResult['invoice'] ?? '-' }}</p>
                        <p class="text-xs text-slate-500">{{ number_format($cashTransactionResult['quantity'] ?? 0) }} tiket</p>
                    </div>
                </div>

                <div class="space-y-2 rounded-xl border border-slate-100 dark:border-slate-700 p-4 text-sm">
                    @if (!empty($cashTransactionResult['seat_labels']))
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Kursi</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400 text-right">{{ implode(', ', $cashTransactionResult['seat_labels']) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Dibayar</span>
                        <span class="font-black text-indigo-600 dark:text-indigo-400">Rp {{ number_format($cashTransactionResult['total'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status Pembayaran</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $cashTransactionResult['payment_status'] ?? 'Lunas' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status Email</span>
                        <span class="font-medium text-slate-700 dark:text-slate-300">{{ $cashTransactionResult['email_message'] ?? '-' }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <x-admin.button type="button" variant="primary" icon="plus-circle" wire:click="sellAnother" loadingTarget="sellAnother" class="w-full justify-center">
                        Jual Tiket Lagi
                    </x-admin.button>
                    <x-admin.button href="{{ route('dashboard') }}" wire:navigate variant="secondary" icon="layout-dashboard" class="w-full justify-center">
                        Dashboard
                    </x-admin.button>
                </div>
            </div>
        @endif
    </x-admin.modal>
</div>

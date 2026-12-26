<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Daftar Transaksi</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola dan pantau semua transaksi tiket masuk.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.button wire:click="exportXlsx" wire:loading.attr="disabled" variant="secondary" icon="file-spreadsheet">
                <span wire:loading.remove wire:target="exportXlsx">Rekap &amp; Excel (.xlsx)</span>
                <span wire:loading wire:target="exportXlsx">Memproses...</span>
            </x-admin.button>
            <x-admin.button wire:click="exportCsv" wire:loading.attr="disabled" variant="secondary" icon="download">
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Memproses...</span>
            </x-admin.button>
            <x-admin.button wire:click="resetFilters" variant="ghost" icon="rotate-ccw">
                Reset Filter
            </x-admin.button>
        </div>
    </div>

    <!-- Filters Section -->
    <x-admin.card padding="p-4" class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <!-- Search -->
            <div class="md:col-span-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Transaksi</label>
                <x-admin.input 
                    wire:model.live.debounce.300ms="search" 
                    placeholder="Invoice, Nama, Email..." 
                    icon="search" 
                />
            </div>

            <!-- Status -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status Pembayaran</label>
                <select wire:model.live="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Status</option>
                    <option value="SUCCESS">Success</option>
                    <option value="PENDING">Pending</option>
                    <option value="UNPAID">Unpaid</option>
                    <option value="CANCELLED">Cancelled</option>
                </select>
            </div>

            <!-- Date -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tanggal Transaksi</label>
                <x-admin.input type="date" wire:model.live="date" />
            </div>

            <!-- Payment Type -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Metode Bayar</label>
                <select wire:model.live="paymentType" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Metode</option>
                    <option value="cash">Tunai (Cash)</option>
                    <option value="non-cash">Online (Non-Cash)</option>
                </select>
            </div>

            <!-- Buyer Type -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tipe Pembeli</label>
                <select wire:model.live="buyerType" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Pembeli</option>
                    <option value="member">Member (Login)</option>
                    <option value="guest">Guest (Tanpa Login)</option>
                </select>
            </div>
        </div>
    </x-admin.card>

    <x-admin.table 
        title="Data Transaksi" 
        :headers="['User', 'Event', 'Invoice', 'Status', 'Payment', 'Tanggal', 'Aksi']"
        :count="$transactions->total()"
    >
        @foreach($transactions as $trx)
            <tr class="table-row-hover transition-colors">
                <td class="px-5 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-slate-500">
                            {{ substr($trx->buyerName(), 0, 1) }}
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-slate-800 dark:text-white">{{ $trx->buyerName() }}</span>
                                @if ($trx->isGuest())
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800">
                                        Guest
                                    </span>
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-500">{{ $trx->buyerEmail() ?? '-' }}</span>
                        </div>
                    </div>
                </td>
                <td class="px-5 py-4 text-slate-600 dark:text-slate-400 whitespace-nowrap text-sm">
                    {{ Str::limit($trx->event->event ?? 'N/A', 25) }}
                </td>
                <td class="px-5 py-4 whitespace-nowrap">
                    <span class="text-xs font-mono font-bold bg-slate-100 dark:bg-slate-800 px-2 py-1 rounded border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                        {{ $trx->invoice }}
                    </span>
                </td>
                <td class="px-5 py-4 whitespace-nowrap">
                    @php
                        $statusStyles = match($trx->status) {
                            'SUCCESS' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800',
                            'PENDING' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800',
                            'UNPAID' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800',
                            'CANCELLED' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800/50 dark:text-slate-500 dark:border-slate-700',
                            default => 'bg-slate-50 text-slate-600 border-slate-200',
                        };
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider border {{ $statusStyles }}">
                        {{ $trx->status }}
                    </span>
                </td>
                <td class="px-5 py-4 whitespace-nowrap">
                    @php
                        $isCash = strtolower($trx->payment_type) === 'cash';
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10px] font-bold border {{ $isCash ? 'bg-slate-50 text-amber-600 border-amber-100' : 'bg-slate-50 text-indigo-600 border-indigo-100' }}">
                        <i data-lucide="{{ $isCash ? 'banknote' : 'credit-card' }}" class="w-3 h-3"></i>
                        {{ strtoupper($trx->payment_type ?? 'N/A') }}
                    </span>
                </td>
                <td class="px-5 py-4 text-slate-600 dark:text-slate-400 whitespace-nowrap text-xs font-medium">
                    {{ $trx->created_at->format('d M Y, H:i') }}
                </td>
                @php
                    $rowSubtotal = (int) $trx->hargaCarts->sum(fn ($i) => (int) $i->quantity * (int) $i->harga_ticket);
                    $rowDiscount = (int) $trx->hargaCarts->sum(fn ($i) => (int) ($i->disc ?? 0));
                    $rowVoucher = $trx->hargaCarts->first(fn ($i) => filled($i->voucher))?->voucher;
                    $rowPajak = (int) ($trx->pajak ?? 0);
                    $rowInternetFee = (int) ($trx->internet_fee ?? 0);
                    $trxDetailPayload = [
                        'id' => $trx->id,
                        'invoice' => $trx->invoice ?? '-',
                        'createdAt' => $trx->created_at ? $trx->created_at->format('d F Y, H:i') : '-',
                        'status' => $trx->status ?? 'PENDING',
                        'buyerName' => $trx->buyerName(),
                        'buyerEmail' => $trx->buyerEmail() ?? 'N/A',
                        'buyerPhone' => $trx->buyerPhone() ?? '',
                        'isGuest' => $trx->isGuest(),
                        'canEditEmail' => ($trx->isGuest() || $isCash),
                        'eventName' => $trx->event->event ?? 'N/A',
                        'items' => $trx->hargaCarts->map(fn ($i) => [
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
                        'pajakPersen' => (int) ($trx->pajak_persen ?? 0),
                        'paymentType' => strtoupper((string) ($trx->payment_type ?? 'N/A')),
                        'isCash' => $isCash,
                        'totalBayar' => $rowSubtotal - $rowDiscount + $rowPajak + $rowInternetFee,
                        'invoiceUrl' => url('/invoice/'.$trx->uid),
                    ];
                @endphp
                <td class="px-5 py-4 text-center">
                    <x-admin.button
                        type="button"
                        data-trx-detail="{{ json_encode($trxDetailPayload) }}"
                        x-on:click="$dispatch('open-trx-index-detail', JSON.parse($el.dataset.trxDetail))"
                        variant="ghost"
                        size="sm"
                        class="text-indigo-600"
                    >
                        <span class="flex items-center gap-2">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            Detail
                        </span>
                    </x-admin.button>
                </td>
            </tr>
        @endforeach

        <x-slot name="pagination">
            {{ $transactions->links('components.admin.pagination') }}
        </x-slot>
    </x-admin.table>

    <div
        x-data="{
            trx: null,
            isEditingEmail: false,
            editEmailValue: '',
            editEmailError: '',
            isSavingEmail: false,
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
                this.isEditingEmail = false;
                this.editEmailValue = detail.buyerEmail && detail.buyerEmail !== 'N/A' ? detail.buyerEmail : '';
                this.editEmailError = '';
                this.isSavingEmail = false;
                $dispatch('open-modal', { name: 'trx-detail-modal' });
            },
            startEditEmail() {
                this.editEmailValue = this.trx?.buyerEmail && this.trx.buyerEmail !== 'N/A' ? this.trx.buyerEmail : '';
                this.editEmailError = '';
                this.isEditingEmail = true;
            },
            async saveEmail() {
                if (!this.trx?.id || this.isSavingEmail) return;
                this.isSavingEmail = true;
                this.editEmailError = '';
                try {
                    const res = await this.$wire.updateBuyerEmail(this.trx.id, this.editEmailValue);
                    if (res && res.ok) {
                        this.trx.buyerEmail = res.email;
                        this.isEditingEmail = false;
                    }
                } catch (e) {
                    this.editEmailError = 'Email tidak valid atau gagal disimpan.';
                } finally {
                    this.isSavingEmail = false;
                }
            },
        }"
        x-on:open-trx-index-detail.window="openDetail($event.detail)"
    >
        <x-admin.modal name="trx-detail-modal" title="Detail Transaksi" icon="file-text">
            <div x-show="trx !== null" style="display: none;" class="space-y-6 max-h-[75vh] overflow-y-auto px-1 custom-scrollbar">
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

                <div class="bg-slate-50 dark:bg-slate-700/50 p-4 rounded-2xl space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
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
                        <button
                            type="button"
                            x-show="trx?.canEditEmail && !isEditingEmail"
                            x-on:click="startEditEmail()"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-900/40 dark:text-indigo-300 shrink-0"
                        >
                            Ubah Email
                        </button>
                    </div>

                    <div x-show="trx?.canEditEmail && isEditingEmail" style="display: none;" class="pt-2 border-t border-slate-200/70 dark:border-slate-600/60 space-y-2">
                        <div class="flex items-center gap-2">
                            <input
                                type="email"
                                x-model="editEmailValue"
                                placeholder="email@contoh.com"
                                class="flex-1 px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                            <button
                                type="button"
                                x-on:click="saveEmail()"
                                x-bind:disabled="isSavingEmail"
                                class="px-3 py-2 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 disabled:opacity-60"
                            >
                                <span x-show="!isSavingEmail">Simpan</span>
                                <span x-show="isSavingEmail">Menyimpan...</span>
                            </button>
                            <button
                                type="button"
                                x-on:click="isEditingEmail = false; editEmailError = ''"
                                class="px-3 py-2 rounded-lg text-xs font-semibold bg-slate-200 dark:bg-slate-600 text-slate-700 dark:text-slate-200"
                            >
                                Batal
                            </button>
                        </div>
                        <p x-show="editEmailError" x-text="editEmailError" class="text-xs text-rose-600"></p>
                    </div>
                </div>

                <div class="p-3 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100/50 flex items-center gap-3">
                    <i data-lucide="calendar" class="w-4 h-4 text-indigo-600"></i>
                    <div class="flex flex-col">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Event Terkait</span>
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300" x-text="trx?.eventName || 'N/A'"></span>
                    </div>
                </div>

                <div>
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
                    <div class="flex justify-between text-sm">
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

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => {
                if (typeof lucide === 'undefined' || window.__adminLucideScheduled) return;
                window.__adminLucideScheduled = true;
                requestAnimationFrame(() => {
                    window.__adminLucideScheduled = false;
                    lucide.createIcons();
                });
            });
        });
    </script>
</div>

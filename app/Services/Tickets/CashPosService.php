<?php

namespace App\Services\Tickets;

use App\Jobs\sendEmailTrnsaksi;
use App\Models\Cart;
use App\Models\CartVoucher;
use App\Models\Cash;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Partner;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashPosService
{
    public function __construct(
        private GateTokenService $gateTokenService,
        private EventSeatMapService $seatMapService,
    ) {}

    public function ownerIdFor(User $user): string
    {
        return (string) ($user->role === 'staff' ? $user->parent_uid : $user->uid);
    }

    public function findAuthorizedEventForPos(User $user, string $eventUid): Event
    {
        $ownerId = $this->ownerIdFor($user);

        return Event::query()
            ->where('uid', $eventUid)
            ->where('konfirmasi', '1')
            ->where('status', 'active')
            ->when($user->role !== 'admin', fn ($query) => $query->where('user_uid', $ownerId))
            ->firstOrFail();
    }

    public function formatEventForPos(Event $event): array
    {
        $event->loadMissing(['hargas' => fn ($q) => $q->orderBy('id')]);
        $seatMapEnabled = $this->seatMapService->isEnabledForEvent($event);
        $seatedHargaIds = $seatMapEnabled ? $this->seatMapService->seatedHargaIds($event) : [];
        $hargasById = $event->hargas->keyBy('id');

        $seatSections = [];
        if ($seatMapEnabled) {
            $seats = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->orderBy('pos_y')
                ->orderBy('pos_x')
                ->get();

            $seatSections = $seats->groupBy('section')->map(function ($sectionSeats, $sectionName) use ($hargasById) {
                $firstHargaId = (int) ($sectionSeats->first()?->harga_id ?? 0);
                /** @var Harga|null $harga */
                $harga = $hargasById->get($firstHargaId);

                return [
                    'section' => (string) $sectionName,
                    'harga_id' => $firstHargaId,
                    'harga_kategori' => $harga?->kategori ?? '-',
                    'harga_price' => $harga ? $harga->effectivePrice() : 0,
                    'harga_status' => $harga?->status ?? 'active',
                    'is_promo' => $harga ? $harga->hasActivePromo() : false,
                    'promo_percent' => $harga ? $harga->promoDiscountPercent() : 0,
                    'rows' => $sectionSeats->groupBy('row_label')->map(function ($rowSeats, $rowLabel) use ($harga) {
                        return [
                            'row_label' => (string) $rowLabel,
                            'seats' => $rowSeats->map(fn (EventSeat $seat) => [
                                'id' => (int) $seat->id,
                                'seat_code' => $seat->seat_code,
                                'seat_number' => (int) $seat->seat_number,
                                'status' => $seat->status,
                                'harga_id' => (int) ($seat->harga_id ?? 0),
                                'harga_kategori' => $harga?->kategori ?? '-',
                                'harga_price' => $harga ? $harga->effectivePrice() : 0,
                                'is_promo' => $harga ? $harga->hasActivePromo() : false,
                                'promo_percent' => $harga ? $harga->promoDiscountPercent() : 0,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })->values()->all();
        }

        return [
            'uid' => $event->uid,
            'name' => $event->event,
            'cover' => asset('storage/cover/'.$event->cover),
            'fee' => (int) ($event->fee ?? 0),
            'cash_fee_fixed' => (int) ($event->cash_fee_fixed ?? 0),
            'cash_fee_percent' => (float) ($event->cash_fee_percent ?? 0),
            'seat_map_enabled' => $seatMapEnabled,
            'seat_sections' => $seatSections,
            'tickets' => $event->hargas->map(fn (Harga $ticket) => [
                'id' => $ticket->id,
                'kategori' => $ticket->kategori,
                'harga' => $ticket->effectivePrice(),
                'original_harga' => (int) $ticket->harga,
                'is_promo' => $ticket->hasActivePromo(),
                'promo_percent' => $ticket->promoDiscountPercent(),
                'status' => $ticket->status,
                'remaining_stock' => $ticket->remainingQty(),
                'has_seat_map' => in_array((int) $ticket->id, $seatedHargaIds, true),
            ])->values()->all(),
        ];
    }

    public function checkVoucher(User $user, string $code, string $eventUid, int $subtotal, array $selectedTicketIds = []): array
    {
        $code = strtoupper(trim($code));
        if ($code === '' || $eventUid === '') {
            return ['valid' => false, 'message' => 'Kode promo tidak valid.'];
        }

        $ownerId = $this->ownerIdFor($user);
        $authorizedEvent = Event::query()
            ->where('uid', $eventUid)
            ->when($user->role !== 'admin', fn ($query) => $query->where('user_uid', $ownerId))
            ->exists();

        if (! $authorizedEvent) {
            return ['valid' => false, 'message' => 'Event tidak valid untuk akun ini.'];
        }

        $voucher = Voucher::where('code', $code)
            ->where('event_uid', $eventUid)
            ->where('status', 'active')
            ->first();

        if (! $voucher) {
            return ['valid' => false, 'message' => "Kode promo '{$code}' tidak ditemukan atau tidak aktif."];
        }

        if ($voucher->limit > 0 && (int) $voucher->digunakan >= (int) $voucher->limit) {
            return ['valid' => false, 'message' => "Kuota voucher '{$code}' sudah habis."];
        }

        if ($subtotal < (int) $voucher->min_beli) {
            return [
                'valid' => false,
                'message' => 'Minimal pembelian untuk promo ini adalah Rp '.number_format($voucher->min_beli, 0, ',', '.'),
            ];
        }

        if (! (bool) ($voucher->allow_promo_tickets ?? false) && ! empty($selectedTicketIds)) {
            $hasPromoTicket = Harga::whereIn('id', $selectedTicketIds)
                ->where('uid', $eventUid)
                ->get()
                ->contains(fn ($h) => $h->hasActivePromo());

            if ($hasPromoTicket) {
                return ['valid' => false, 'message' => 'Promo tidak berlaku untuk tiket dengan harga promo.'];
            }
        }

        $discount = 0;
        if ($voucher->unit === 'persen') {
            $discount = (int) round(((int) $voucher->nominal / 100) * $subtotal);
            if ((int) ($voucher->max_disc ?? 0) > 0) {
                $discount = min($discount, (int) $voucher->max_disc);
            }
        } else {
            $discount = min((int) $voucher->nominal, $subtotal);
        }

        return [
            'valid' => true,
            'code' => $voucher->code,
            'unit' => $voucher->unit,
            'nominal' => (int) $voucher->nominal,
            'max_disc' => (int) ($voucher->max_disc ?? 0),
            'min_beli' => (int) ($voucher->min_beli ?? 0),
            'discount' => $discount,
        ];
    }

    /**
     * Validate and process a Cash OTS / POS transaction atomically.
     *
     * @throws ValidationException
     */
    public function processCheckout(User $user, array $input): array
    {
        $normalized = [
            'selectedEventId' => $input['event_uid'] ?? null,
            'selectedTickets' => collect($input['selected_tickets'] ?? [])
                ->map(fn ($item) => [
                    'id' => isset($item['id']) ? (int) $item['id'] : null,
                    'qty' => isset($item['qty']) ? (int) $item['qty'] : 0,
                ])
                ->values()
                ->all(),
            'seatIds' => collect($input['seat_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all(),
            'buyerName' => trim((string) ($input['buyer_name'] ?? '')),
            'buyerEmail' => trim((string) ($input['buyer_email'] ?? '')),
            'buyerBirthday' => filled($input['buyer_birthday'] ?? null) ? trim((string) $input['buyer_birthday']) : null,
            'buyerGender' => filled($input['buyer_gender'] ?? null) ? trim((string) $input['buyer_gender']) : null,
            'partnerId' => filled($input['partner_id'] ?? null) ? (string) $input['partner_id'] : null,
            'voucherCode' => isset($input['voucher_code']) ? strtoupper(trim((string) $input['voucher_code'])) : '',
            'isDirectEntry' => (bool) ($input['is_direct_entry'] ?? false),
        ];

        Validator::make($normalized, [
            'selectedEventId' => 'required',
            'selectedTickets' => 'nullable|array',
            'selectedTickets.*.id' => 'required|integer|distinct',
            'selectedTickets.*.qty' => 'required|integer|min:1',
            'seatIds' => 'nullable|array',
            'seatIds.*' => 'integer|min:1',
            'buyerName' => 'required|string|max:255',
            'buyerEmail' => 'required|email',
            'buyerBirthday' => 'nullable|date',
            'buyerGender' => 'nullable|in:pria,wanita',
            'partnerId' => 'nullable|string|max:100',
        ])->validate();

        if ($normalized['selectedTickets'] === [] && $normalized['seatIds'] === []) {
            throw ValidationException::withMessages([
                'selectedTickets' => 'Pilih minimal 1 kategori tiket atau kursi terlebih dahulu.',
            ]);
        }

        $emailPayload = null;
        $result = null;

        DB::transaction(function () use ($user, $normalized, &$emailPayload, &$result) {
            $ownerId = $this->ownerIdFor($user);
            $partnerUid = $normalized['partnerId'];
            $partner = null;

            $event = Event::where('uid', $normalized['selectedEventId'])
                ->where('konfirmasi', '1')
                ->where('status', 'active')
                ->when($user->role !== 'admin', fn ($query) => $query->where('user_uid', $ownerId))
                ->lockForUpdate()
                ->firstOrFail();

            $seatMapEnabled = $this->seatMapService->isEnabledForEvent($event);
            $cleanSeatIds = $normalized['seatIds'];

            if (! $seatMapEnabled && $cleanSeatIds !== []) {
                throw ValidationException::withMessages([
                    'seat_ids' => 'Denah kursi tidak aktif untuk event ini.',
                ]);
            }

            $manualItems = collect($normalized['selectedTickets'])
                ->map(fn ($item, int $idx) => [
                    'harga_id' => (int) $item['id'],
                    'quantity' => (int) $item['qty'],
                    'order_by' => $idx + 1,
                ])
                ->values()
                ->all();

            if ($seatMapEnabled) {
                $resolvedItems = $this->seatMapService->mergeHybridCheckoutItems($event, $cleanSeatIds, $manualItems);
            } else {
                if ($manualItems === []) {
                    throw ValidationException::withMessages([
                        'selectedTickets' => 'Pilih minimal 1 kategori tiket terlebih dahulu.',
                    ]);
                }
                $resolvedItems = $manualItems;
            }

            $ticketIds = collect($resolvedItems)
                ->pluck('harga_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();

            $tickets = Harga::whereIn('id', $ticketIds)
                ->where('uid', $event->uid)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($tickets->count() !== $ticketIds->count()) {
                throw ValidationException::withMessages([
                    'selectedTickets' => 'Kategori tiket tidak valid untuk event ini.',
                ]);
            }

            $validatedTickets = [];
            foreach ($resolvedItems as $item) {
                $ticket = $tickets->get((int) $item['harga_id']);
                $requestedQty = filter_var($item['quantity'], FILTER_VALIDATE_INT);
                $remainingStock = $ticket ? $ticket->remainingQty() : 0;

                if (! $ticket || $ticket->status !== 'active' || $requestedQty === false || $requestedQty < 1 || $requestedQty > $remainingStock) {
                    throw ValidationException::withMessages([
                        'selectedTickets' => "Tiket {$ticket?->kategori} tidak aktif atau stok tidak mencukupi.",
                    ]);
                }

                $validatedTickets[] = [
                    'model' => $ticket,
                    'qty' => $requestedQty,
                ];
            }

            if ($partnerUid !== null) {
                $partner = Partner::query()
                    ->where('uid', $partnerUid)
                    ->where('user_uid', $ownerId)
                    ->where('status', 'active')
                    ->first();

                if (! $partner) {
                    throw ValidationException::withMessages([
                        'partnerId' => 'Partner tidak valid.',
                    ]);
                }
            }

            $subtotal = collect($validatedTickets)->sum(fn ($item) => $item['model']->effectivePrice() * $item['qty']);
            $quantity = collect($validatedTickets)->sum('qty');

            $discount = 0;
            $appliedVoucher = null;
            $voucherCode = $normalized['voucherCode'];

            if ($voucherCode !== '') {
                $voucher = Voucher::where('code', $voucherCode)
                    ->where('event_uid', $event->uid)
                    ->lockForUpdate()
                    ->first();

                if (! $voucher || $voucher->status !== 'active') {
                    throw ValidationException::withMessages([
                        'voucherCode' => "Kode promo '{$voucherCode}' tidak valid atau tidak aktif.",
                    ]);
                }

                if ($partner && $partner->hasActiveDiscount()) {
                    throw ValidationException::withMessages([
                        'voucherCode' => 'Promo voucher tidak dapat digabung dengan potongan partner.',
                    ]);
                }

                if ($voucher->limit > 0 && (int) $voucher->digunakan >= (int) $voucher->limit) {
                    throw ValidationException::withMessages([
                        'voucherCode' => "Kuota voucher '{$voucherCode}' sudah habis.",
                    ]);
                }

                if ($subtotal < (int) $voucher->min_beli) {
                    throw ValidationException::withMessages([
                        'voucherCode' => 'Minimal pembelian untuk promo belum terpenuhi.',
                    ]);
                }

                if (! (bool) ($voucher->allow_promo_tickets ?? false)) {
                    $hasPromoTicket = collect($validatedTickets)->contains(fn ($i) => $i['model']->hasActivePromo());
                    if ($hasPromoTicket) {
                        throw ValidationException::withMessages([
                            'voucherCode' => 'Promo voucher tidak berlaku untuk tiket dengan harga promo.',
                        ]);
                    }
                }

                if ($voucher->unit === 'persen') {
                    $discount = (int) round(((int) $voucher->nominal / 100) * $subtotal);
                    if ((int) ($voucher->max_disc ?? 0) > 0) {
                        $discount = min($discount, (int) $voucher->max_disc);
                    }
                } else {
                    $discount = min((int) $voucher->nominal, $subtotal);
                }

                $appliedVoucher = $voucher;
            }

            $netSubtotal = max(0, $subtotal - $discount);
            $taxPercent = (int) ($event->fee ?? 0);
            $tax = (int) round(($taxPercent / 100) * $netSubtotal);
            $cashFee = $event->calculateCashFee($netSubtotal);
            $total = $netSubtotal + $tax + $cashFee;
            $invoice = $this->generateCashInvoice();
            $cartUid = (string) Str::uuid();

            $directEntryAllowed = $normalized['isDirectEntry'] && ($cashFee <= 0);

            $cart = Cart::create([
                'uid' => $cartUid,
                'user_uid' => $user->uid,
                'event_uid' => $event->uid,
                'invoice' => $invoice,
                'status' => Cart::STATUS_SUCCESS,
                'konfirmasi' => $directEntryAllowed ? '1' : null,
                'payment_type' => 'cash',
                'gross_amount' => $total,
                'internet_fee' => $cashFee,
                'cash_fee_amount' => $cashFee,
                'cash_fee_settled' => ($cashFee <= 0),
                'cash_scan_allowed_at' => ($cashFee <= 0 ? now() : null),
                'cash_scan_allowed_by' => ($cashFee <= 0 ? $user->uid : null),
                'pajak' => $tax,
                'pajak_persen' => $taxPercent,
                'paid_at' => now(),
                'reservation_released_at' => now(),
                'midtrans_status' => Cart::STATUS_SUCCESS,
            ]);

            foreach ($validatedTickets as $index => $item) {
                $ticket = $item['model'];

                HargaCart::create([
                    'uid' => $cart->uid,
                    'orderBy' => (string) ($index + 1),
                    'harga_id' => $ticket->id,
                    'event_uid' => $event->uid,
                    'quantity' => $item['qty'],
                    'harga_ticket' => $ticket->effectivePrice(),
                    'kategori_harga' => $ticket->kategori,
                    'voucher' => ($index === 0 && $appliedVoucher) ? $appliedVoucher->code : null,
                    'disc' => ($index === 0 && $appliedVoucher) ? $discount : 0,
                ]);

                $ticket->sold_qty = (int) $ticket->sold_qty + $item['qty'];
                $ticket->save();
            }

            if ($appliedVoucher) {
                CartVoucher::create([
                    'uid' => $cart->uid,
                    'event_uid' => $event->uid,
                    'uid_vouchers' => $appliedVoucher->uid,
                    'user_uid' => $user->uid,
                    'code' => $appliedVoucher->code,
                ]);

                VoucherUsage::create([
                    'voucher_id' => $appliedVoucher->id,
                    'voucher_uid' => $appliedVoucher->uid,
                    'cart_uid' => $cart->uid,
                    'invoice' => $cart->invoice,
                    'code' => $appliedVoucher->code,
                    'discount_amount' => $discount,
                    'used_at' => now(),
                ]);

                $appliedVoucher->digunakan = (int) $appliedVoucher->digunakan + 1;
                $appliedVoucher->save();
            }

            Transaction::create([
                'uid' => $cart->uid,
                'user_uid' => $user->uid,
                'event_uid' => $event->uid,
                'amount' => (string) $total,
                'gross_amount' => $total,
                'invoice' => $invoice,
                'payment_type' => 'cash',
                'status_transaksi' => Cart::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);

            Cash::create([
                'uid' => $cart->uid,
                'uid_partner' => $partner?->uid,
                'uid_user' => $user->uid,
                'uid_event' => $event->uid,
                'name' => $normalized['buyerName'],
                'email' => $normalized['buyerEmail'],
                'nomor' => '080000000000',
                'alamat' => '-',
                'lahir' => $normalized['buyerBirthday'] ?? '',
                'gender' => $normalized['buyerGender'] ?? '',
            ]);

            $seatLabels = [];
            if ($seatMapEnabled) {
                $lockedSeats = $this->seatMapService->lockSeatsForCartLocked($event, $cart, $cleanSeatIds, $resolvedItems);
                $this->seatMapService->markSeatsSoldForCartLocked($cart);
                $seatLabels = $lockedSeats->pluck('seat_code')->sort()->values()->all();
            }

            $this->gateTokenService->issueIfEnabled($cart);

            $emailPayload = [
                'email' => $normalized['buyerEmail'],
                'name' => $normalized['buyerName'],
                'cart_uid' => $cart->uid,
            ];

            $result = [
                'uid' => $cart->uid,
                'event_uid' => $event->uid,
                'event_name' => $event->event,
                'invoice' => $cart->invoice,
                'buyer_name' => $normalized['buyerName'],
                'buyer_email' => $normalized['buyerEmail'],
                'quantity' => $quantity,
                'seat_labels' => $seatLabels,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'voucher_code' => $appliedVoucher?->code,
                'tax_percent' => $taxPercent,
                'tax' => $tax,
                'cash_fee' => $cashFee,
                'cash_fee_settled' => ($cashFee <= 0),
                'total' => $total,
                'payment_status' => 'Lunas',
                'attendance_status' => $directEntryAllowed ? 'Hadir' : 'Belum Hadir',
                'email_status' => 'pending',
            ];
        }, 3);

        try {
            dispatch(new sendEmailTrnsaksi(
                $emailPayload['email'],
                $emailPayload['name'],
                $emailPayload['cart_uid'],
            ));

            $result['email_status'] = 'scheduled';
            $result['email_message'] = 'Email barcode telah dijadwalkan.';
        } catch (Throwable $mailException) {
            Log::error('Gagal menjadwalkan email barcode cash.', [
                'cart_uid' => $emailPayload['cart_uid'] ?? null,
                'recipient' => $emailPayload['email'] ?? null,
                'error' => $mailException->getMessage(),
            ]);

            $result['email_status'] = 'failed';
            $result['email_message'] = 'Email perlu dikirim ulang.';
        }

        return $result;
    }

    protected function generateCashInvoice(): string
    {
        do {
            $invoice = 'CASH-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        } while (Cart::where('invoice', $invoice)->exists());

        return $invoice;
    }
}

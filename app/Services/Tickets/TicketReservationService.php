<?php

namespace App\Services\Tickets;

use App\Models\Cart;
use App\Models\CartVoucher;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Partner;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherReservation;
use App\Models\VoucherUsage;
use App\Services\Payments\MidtransPaymentLinkService;
use App\Services\Registrations\CheckoutRegistrationService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketReservationService
{
    public const RESERVATION_MINUTES = 15;

    public function reserveForUserEvent(
        Event $event,
        string $userUid,
        array $items,
        array $seatIds = [],
        ?Partner $partner = null
    ): array {
        return DB::transaction(function () use ($event, $userUid, $items, $seatIds, $partner) {
            User::where('uid', $userUid)->lockForUpdate()->firstOrFail();

            $expiredCarts = Cart::where('event_uid', $event->uid)
                ->where('user_uid', $userUid)
                ->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->whereNull('reservation_released_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($expiredCarts as $expiredCart) {
                $this->releaseLockedCart($expiredCart, Cart::STATUS_EXPIRED);
            }

            $activeCart = Cart::where('event_uid', $event->uid)
                ->where('user_uid', $userUid)
                ->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($activeCart) {
                return ['cart' => $activeCart, 'created' => false];
            }

            return [
                'cart' => $this->reserve($event, $userUid, $items, [], $seatIds, $partner),
                'created' => true,
            ];
        }, 3);
    }

    public function reserveForGuestEvent(
        Event $event,
        string $guestSessionKeyHash,
        string $guestTokenHash,
        array $items,
        array $seatIds = [],
        ?Partner $partner = null
    ): array {
        return DB::transaction(function () use ($event, $guestSessionKeyHash, $guestTokenHash, $items, $seatIds, $partner) {
            $expiredCarts = Cart::where('event_uid', $event->uid)
                ->where('is_guest', true)
                ->where('guest_session_key', $guestSessionKeyHash)
                ->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->whereNull('reservation_released_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($expiredCarts as $expiredCart) {
                $this->releaseLockedCart($expiredCart, Cart::STATUS_EXPIRED);
            }

            $activeCart = Cart::where('event_uid', $event->uid)
                ->where('is_guest', true)
                ->where('guest_session_key', $guestSessionKeyHash)
                ->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($activeCart) {
                return ['cart' => $activeCart, 'created' => false];
            }

            return [
                'cart' => $this->reserve($event, null, $items, [
                    'is_guest' => true,
                    'guest_session_key' => $guestSessionKeyHash,
                    'guest_token_hash' => $guestTokenHash,
                ], $seatIds, $partner),
                'created' => true,
            ];
        }, 3);
    }

    public function reserveVoucherForCart(string $cartUid, string $userUid, string $code): array
    {
        return DB::transaction(function () use ($cartUid, $userUid, $code) {
            $cart = Cart::where('uid', $cartUid)
                ->where('user_uid', $userUid)
                ->lockForUpdate()
                ->first();

            return $this->reserveVoucherLocked($cart, $code);
        }, 3);
    }

    public function reserveVoucherForGuestCart(string $cartUid, string $guestTokenHash, string $code): array
    {
        return DB::transaction(function () use ($cartUid, $guestTokenHash, $code) {
            $cart = Cart::where('uid', $cartUid)
                ->where('is_guest', true)
                ->where('guest_token_hash', $guestTokenHash)
                ->lockForUpdate()
                ->first();

            return $this->reserveVoucherLocked($cart, $code);
        }, 3);
    }

    protected function reserveVoucherLocked(?Cart $cart, string $code): array
    {

        if (! $cart
            || ! in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)
            || $cart->isReservationExpired()) {
            throw ValidationException::withMessages([
                'voucher' => 'Reservation sudah expired atau cart tidak valid.',
            ]);
        }

        if ($cart->hasActivePaymentLink()) {
            throw ValidationException::withMessages([
                'voucher' => 'Voucher tidak dapat diubah setelah link pembayaran dibuat.',
            ]);
        }

        $cartVoucher = CartVoucher::where('uid', $cart->uid)
            ->where('event_uid', $cart->event_uid)
            ->lockForUpdate()
            ->first();
        $reservation = VoucherReservation::where('cart_uid', $cart->uid)
            ->lockForUpdate()
            ->first();
        $candidate = Voucher::where('code', $code)
            ->where('event_uid', $cart->event_uid)
            ->first();

        if (! $candidate) {
            throw ValidationException::withMessages(['voucher' => 'Voucher '.$code.' Invalid']);
        }

        $voucherIds = collect([$candidate->id, $reservation?->voucher_id])
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $lockedVouchers = Voucher::whereIn('id', $voucherIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $voucher = $lockedVouchers->get($candidate->id);

        if (! $voucher
            || $voucher->status !== 'active'
            || $voucher->event_uid !== $cart->event_uid
            || $voucher->code !== $code) {
            throw ValidationException::withMessages(['voucher' => 'Voucher '.$code.' Invalid']);
        }

        if (filled($cart->partner_uid ?? null)) {
            $partner = $cart->partner;
            if ($partner && $partner->hasActiveDiscount()
                && ((bool) ($partner->allow_promo_tickets ?? false) || ! app(TicketPricingService::class)->cartHasPromoTickets($cart))) {
                throw ValidationException::withMessages([
                    'voucher' => 'Transaksi dengan potongan khusus partner tidak dapat digabung dengan kode voucher.',
                ]);
            }
        }

        if (! (bool) ($voucher->allow_promo_tickets ?? false)
            && app(TicketPricingService::class)->cartHasPromoTickets($cart)) {
            throw ValidationException::withMessages([
                'voucher' => 'Voucher ini tidak dapat digunakan untuk tiket harga promo.',
            ]);
        }

        $ticketTotal = (int) $cart->hargaCarts()->sum(DB::raw('quantity * harga_ticket'));
        if ($ticketTotal < (int) $voucher->min_beli) {
            throw ValidationException::withMessages([
                'voucher' => 'Minimal pembelian voucher belum terpenuhi.',
            ]);
        }

        $alreadyHeld = $reservation
            && $reservation->status === VoucherReservation::STATUS_ACTIVE
            && (int) $reservation->voucher_id === (int) $voucher->id;

        if (! $alreadyHeld && $this->voucherIsLimited($voucher)) {
            $activeReservations = VoucherReservation::where('voucher_id', $voucher->id)
                ->where('status', VoucherReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get()
                ->count();

            if (($this->committedVoucherUsageCount($voucher) + $activeReservations) >= (int) $voucher->limit) {
                throw ValidationException::withMessages(['voucher' => 'Voucher Expired']);
            }
        }

        if ($reservation && $reservation->status === VoucherReservation::STATUS_COMMITTED) {
            throw ValidationException::withMessages([
                'voucher' => 'Voucher pada transaksi ini sudah digunakan.',
            ]);
        }

        $reservation ??= new VoucherReservation(['cart_uid' => $cart->uid]);
        $reservation->fill([
            'voucher_id' => $voucher->id,
            'voucher_uid' => $voucher->uid,
            'invoice' => $cart->invoice,
            'code' => $voucher->code,
            'status' => VoucherReservation::STATUS_ACTIVE,
            'reserved_at' => $alreadyHeld ? $reservation->reserved_at : now(),
            'released_at' => null,
            'committed_at' => null,
        ]);
        $reservation->save();

        $cartVoucher ??= new CartVoucher([
            'uid' => $cart->uid,
            'event_uid' => $cart->event_uid,
        ]);
        $cartVoucher->fill([
            'uid_vouchers' => $voucher->uid,
            'user_uid' => $cart->user_uid,
            'code' => $voucher->code,
        ]);
        $cartVoucher->save();

        $discount = app(TicketPricingService::class)->calculateVoucherDiscount($cart, $ticketTotal);
        HargaCart::where('uid', $cart->uid)->update(['voucher' => null, 'disc' => 0]);
        $firstItem = HargaCart::where('uid', $cart->uid)->orderBy('id')->first();

        if ($firstItem) {
            $firstItem->voucher = $voucher->code;
            $firstItem->disc = $discount;
            $firstItem->save();
        }

        $this->clearPaymentSnapshotWhenPrePayment($cart);

        return ['voucher' => $voucher, 'discount' => $discount];
    }

    public function releaseVoucherForCart(string $cartUid, string $userUid): void
    {
        DB::transaction(function () use ($cartUid, $userUid) {
            $cart = Cart::where('uid', $cartUid)
                ->where('user_uid', $userUid)
                ->lockForUpdate()
                ->first();

            $this->releaseVoucherForLockedCart($cart);
        }, 3);
    }

    public function releaseVoucherForGuestCart(string $cartUid, string $guestTokenHash): void
    {
        DB::transaction(function () use ($cartUid, $guestTokenHash) {
            $cart = Cart::where('uid', $cartUid)
                ->where('is_guest', true)
                ->where('guest_token_hash', $guestTokenHash)
                ->lockForUpdate()
                ->first();

            $this->releaseVoucherForLockedCart($cart);
        }, 3);
    }

    protected function releaseVoucherForLockedCart(?Cart $cart): void
    {
        if (! $cart
            || ! in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)
            || $cart->isReservationExpired()) {
            throw ValidationException::withMessages([
                'voucher' => 'Reservation sudah expired atau cart tidak valid.',
            ]);
        }

        if ($cart->hasActivePaymentLink()) {
            throw ValidationException::withMessages([
                'voucher' => 'Voucher tidak dapat diubah setelah link pembayaran dibuat.',
            ]);
        }

        $this->releaseVoucherReservationLocked($cart);

        CartVoucher::where('uid', $cart->uid)
            ->where('event_uid', $cart->event_uid)
            ->update(['code' => '', 'uid_vouchers' => null]);
        HargaCart::where('uid', $cart->uid)->update([
            'voucher' => null,
            'disc' => 0,
        ]);

        $this->clearPaymentSnapshotWhenPrePayment($cart);
    }

    private function clearPaymentSnapshotWhenPrePayment(Cart $cart): void
    {
        if ($cart->status !== Cart::STATUS_RESERVED) {
            return;
        }

        $cart->clearPaymentFeeSnapshot();
        if ($cart->isDirty()) {
            $cart->save();
        }
    }

    public function cancelOwnedReservation(string $cartUid, string $userUid): Cart
    {
        return DB::transaction(function () use ($cartUid, $userUid) {
            $cart = Cart::where('uid', $cartUid)
                ->where('user_uid', $userUid)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->cancelLockedReservation($cart);
        }, 3);
    }

    public function cancelGuestReservation(string $cartUid, string $guestTokenHash): Cart
    {
        return DB::transaction(function () use ($cartUid, $guestTokenHash) {
            $cart = Cart::where('uid', $cartUid)
                ->where('is_guest', true)
                ->where('guest_token_hash', $guestTokenHash)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->cancelLockedReservation($cart);
        }, 3);
    }

    public function cancelGuestReservationByEmail(string $cartUid, string $email): Cart
    {
        $normalizedEmail = strtolower(trim($email));

        return DB::transaction(function () use ($cartUid, $normalizedEmail) {
            $cart = Cart::where('uid', $cartUid)
                ->where('is_guest', true)
                ->whereRaw('LOWER(TRIM(ticket_recipient_email)) = ?', [$normalizedEmail])
                ->lockForUpdate()
                ->firstOrFail();

            return $this->cancelLockedReservation($cart);
        }, 3);
    }

    protected function cancelLockedReservation(Cart $cart): Cart
    {
        $statusUpper = strtoupper((string) $cart->status);

        $cancellableStatuses = [
            Cart::STATUS_RESERVED,
            Cart::STATUS_PENDING,
            Cart::STATUS_UNPAID,
            'RESERVED',
            'PENDING',
            'UNPAID',
            'reserved',
            'pending',
            'unpaid',
        ];

        if (! in_array($cart->status, $cancellableStatuses, true) && ! in_array($statusUpper, [Cart::STATUS_RESERVED, Cart::STATUS_PENDING, Cart::STATUS_UNPAID], true)) {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi pada status ini tidak dapat dibatalkan.',
            ]);
        }

        if ($cart->hasActivePaymentLink()) {
            try {
                app(MidtransPaymentLinkService::class)->expire($cart->invoice);
            } catch (\Throwable $exception) {
                Log::warning('Gagal expire link pembayaran saat pembatalan', [
                    'cart_uid' => $cart->uid,
                    'invoice' => $cart->invoice,
                    'error' => $exception->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi tidak dapat dibatalkan karena pembayaran sedang diproses.',
                ]);
            }

            $cart->link = null;
            $cart->payment_link_expires_at = null;
        }

        $this->releaseLockedCart($cart, Cart::STATUS_CANCELLED);

        Transaction::where('invoice', $cart->invoice)->update([
            'status_transaksi' => Cart::STATUS_CANCELLED,
        ]);

        if (class_exists(CheckoutRegistrationService::class)) {
            app(CheckoutRegistrationService::class)->syncStatus($cart, EventRegistration::STATUS_CANCELLED);
        }

        return $cart;
    }

    public function assertEventPurchasable(Event $event): void
    {
        if ($event->status !== 'active' || (string) $event->konfirmasi !== '1') {
            throw ValidationException::withMessages([
                'event_uid' => 'Event tidak aktif atau belum dikonfirmasi.',
            ]);
        }

        if (filled($event->start_sale)) {
            try {
                if (Carbon::parse((string) $event->start_sale)->isFuture()) {
                    throw ValidationException::withMessages([
                        'event_uid' => 'Penjualan tiket untuk event ini belum dibuka.',
                    ]);
                }
            } catch (\Throwable $exception) {
                if ($exception instanceof ValidationException) {
                    throw $exception;
                }
            }
        }

        if (filled($event->event_end)) {
            try {
                if (Carbon::parse((string) $event->event_end)->isPast()) {
                    throw ValidationException::withMessages([
                        'event_uid' => 'Penjualan tiket untuk event ini sudah berakhir.',
                    ]);
                }
            } catch (\Throwable $exception) {
                if ($exception instanceof ValidationException) {
                    throw $exception;
                }
            }
        }
    }

    public function reserve(
        Event $event,
        ?string $userUid,
        array $items,
        array $guestAttributes = [],
        array $seatIds = [],
        ?Partner $partner = null
    ): Cart {
        $this->assertEventPurchasable($event);

        return DB::transaction(function () use ($event, $userUid, $items, $guestAttributes, $seatIds, $partner) {
            $hargaIds = collect($items)->pluck('harga_id')->unique()->sort()->values()->all();
            $hargas = Harga::whereIn('id', $hargaIds)
                ->where('uid', $event->uid)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($hargas->count() !== count($hargaIds)) {
                throw ValidationException::withMessages([
                    'harga_id' => 'Kategori tiket tidak valid untuk event ini.',
                ]);
            }

            foreach ($items as $item) {
                /** @var Harga $harga */
                $harga = $hargas->get($item['harga_id']);

                if ($harga->status !== 'active') {
                    throw ValidationException::withMessages([
                        'harga_id' => "Tiket {$harga->kategori} tidak aktif.",
                    ]);
                }

                if ((int) $item['quantity'] > $harga->maxOrderQty()) {
                    throw ValidationException::withMessages([
                        'quantity' => "Maksimal pemesanan tiket {$harga->kategori} adalah {$harga->maxOrderQty()}.",
                    ]);
                }

                if ($harga->remainingQty() < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok tiket {$harga->kategori} baru saja habis.",
                    ]);
                }

                $tier = $harga->activePricingTier();
                if ($tier === Harga::TIER_FLASH_SALE) {
                    $remainingFlash = $harga->remainingFlashSaleQuota();
                    if ($remainingFlash !== null && (int) $item['quantity'] > $remainingFlash) {
                        throw ValidationException::withMessages([
                            'quantity' => "Sisa kuota Flash Sale untuk {$harga->kategori} hanya {$remainingFlash} tiket.",
                        ]);
                    }
                } elseif ($tier === Harga::TIER_EARLY_BIRD) {
                    $remainingEarlyBird = $harga->remainingEarlyBirdQuota();
                    if ($remainingEarlyBird !== null && (int) $item['quantity'] > $remainingEarlyBird) {
                        throw ValidationException::withMessages([
                            'quantity' => "Sisa kuota Early Bird untuk {$harga->kategori} hanya {$remainingEarlyBird} tiket.",
                        ]);
                    }
                }
            }

            $tierSnapshotByHargaId = [];
            $priceSnapshotByHargaId = [];
            $hasFlashClaimColumn = Schema::hasColumn('hargas', 'flash_sale_claimed_qty');

            foreach ($items as $item) {
                $harga = $hargas->get($item['harga_id']);
                $tier = $harga->activePricingTier();
                $tierSnapshotByHargaId[$harga->id] = $tier;
                $priceSnapshotByHargaId[$harga->id] = $harga->effectivePrice();

                $harga->reserved_qty = (int) $harga->reserved_qty + (int) $item['quantity'];
                if ($tier === Harga::TIER_FLASH_SALE && $hasFlashClaimColumn) {
                    $harga->flash_sale_claimed_qty = (int) ($harga->flash_sale_claimed_qty ?? 0) + (int) $item['quantity'];
                }
                $harga->save();
            }

            $cart = Cart::create(array_merge([
                'uid' => (string) Str::uuid(),
                'user_uid' => $userUid,
                'event_uid' => $event->uid,
                'invoice' => $this->generateInvoice(),
                'status' => Cart::STATUS_RESERVED,
                'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES),
            ], $guestAttributes));

            $hasHargaCartTier = Schema::hasColumn('harga_carts', 'pricing_tier');
            $hasHargaCartBundleSize = Schema::hasColumn('harga_carts', 'bundle_size');

            foreach ($items as $index => $item) {
                $harga = $hargas->get($item['harga_id']);
                $rowAttributes = [
                    'uid' => $cart->uid,
                    'orderBy' => $item['order_by'] ?? ($index + 1),
                    'event_uid' => $event->uid,
                    'harga_id' => $harga->id,
                    'quantity' => (int) $item['quantity'],
                    'harga_ticket' => $priceSnapshotByHargaId[$harga->id] ?? $harga->effectivePrice(),
                    'kategori_harga' => $harga->kategori,
                    'voucher' => null,
                    'disc' => 0,
                ];

                if ($hasHargaCartTier) {
                    $rowAttributes['pricing_tier'] = $tierSnapshotByHargaId[$harga->id] ?? Harga::TIER_NORMAL;
                }
                if ($hasHargaCartBundleSize) {
                    $rowAttributes['bundle_size'] = $harga->bundleSize();
                }

                HargaCart::create($rowAttributes);
            }

            app(EventSeatMapService::class)->lockSeatsForCartLocked($event, $cart, $seatIds, $items);

            if ($partner && Schema::hasColumn('carts', 'partner_uid')) {
                $cart->partner_uid = $partner->uid;
                $cart->setRelation('partner', $partner);
                $pricing = app(TicketPricingService::class)->calculateCart($cart);
                $cart->partner_discount_amount = (int) ($pricing['partner_discount'] ?? 0);
                $cart->partner_commission_type = $partner->hasActiveCommission() ? $partner->commission_type : null;
                $cart->partner_commission_value = $partner->hasActiveCommission() ? $partner->commission_value : null;
                $cart->partner_commission_amount = (int) ($pricing['partner_commission'] ?? 0);
                $cart->save();
            }

            return $cart;
        }, 3);
    }

    public function releaseExpiredBatch(int $limit = 100): int
    {
        $cartIds = Cart::whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->whereNull('reservation_released_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        return $this->releaseExpiredCartIds($cartIds);
    }

    public function releaseExpiredForEvent(string $eventUid, int $limit = 200): int
    {
        $cartIds = Cart::where('event_uid', $eventUid)
            ->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->whereNull('reservation_released_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        return $this->releaseExpiredCartIds($cartIds);
    }

    private function releaseExpiredCartIds(iterable $cartIds): int
    {
        $released = 0;

        foreach ($cartIds as $cartId) {
            DB::transaction(function () use ($cartId, &$released) {
                $cart = Cart::whereKey($cartId)->lockForUpdate()->first();

                if (! $cart || ! $this->canRelease($cart)) {
                    return;
                }

                $this->releaseLockedCart($cart, Cart::STATUS_EXPIRED);
                $released++;
            }, 3);
        }

        return $released;
    }

    public function releaseLockedCart(Cart $cart, string $status, ?string $reason = null): void
    {
        if (! $this->canRelease($cart)) {
            return;
        }

        $items = $this->lockHargaRowsForCart($cart);
        $this->releaseStockRows($items);

        $this->releaseVoucherReservationLocked($cart);
        app(EventSeatMapService::class)->releaseSeatsForCartLocked($cart);

        $cart->status = $status;
        $cart->reservation_released_at = now();

        if ($reason) {
            $cart->review_reason = $reason;
        }

        $cart->save();

        if (strtoupper($status) === Cart::STATUS_EXPIRED && ! $cart->hasEnteredPaymentProcess()) {
            $this->purgeUnpaidExpiredCartRelations($cart);
            $cart->delete();
        }
    }

    public function releaseAndPruneExpiredUnpaidCarts(iterable $cartIds): void
    {
        foreach ($cartIds as $cartId) {
            DB::transaction(function () use ($cartId) {
                $cart = Cart::whereKey($cartId)->lockForUpdate()->first();

                if (! $cart || $cart->hasEnteredPaymentProcess()) {
                    return;
                }

                $statusUpper = strtoupper((string) $cart->status);

                if (in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true) && $cart->isReservationExpired()) {
                    $this->releaseLockedCart($cart, Cart::STATUS_EXPIRED);

                    return;
                }

                if ($statusUpper === Cart::STATUS_EXPIRED) {
                    $this->purgeUnpaidExpiredCartRelations($cart);
                    $cart->delete();
                }
            }, 3);
        }
    }

    protected function purgeUnpaidExpiredCartRelations(Cart $cart): void
    {
        if (Schema::hasTable('harga_carts')) {
            HargaCart::where('uid', $cart->uid)->delete();
        }

        if (Schema::hasTable('cart_vouchers')) {
            CartVoucher::where('uid', $cart->uid)
                ->where('event_uid', $cart->event_uid)
                ->delete();
        }

        if (Schema::hasTable('event_registrations')) {
            EventRegistration::where('cart_uid', $cart->uid)->delete();
        }
    }

    public function settleLockedCart(Cart $cart, string $paymentType, ?string $midtransTransactionId = null): bool
    {
        if ($cart->status === Cart::STATUS_SUCCESS) {
            return false;
        }

        $items = $this->lockHargaRowsForCart($cart);
        $reservedIsStillHeld = $cart->reservation_released_at === null
            && in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true);

        if (! $reservedIsStillHeld && ! $this->hasAvailableStockForLatePayment($items)) {
            $cart->status = Cart::STATUS_PAYMENT_REVIEW;
            $cart->review_reason = 'Pembayaran masuk setelah reservation dilepas dan stok tidak mencukupi.';
            $cart->midtrans_transaction_id = $midtransTransactionId;
            $cart->midtrans_status = Cart::STATUS_PAYMENT_REVIEW;
            $cart->save();

            Transaction::where('invoice', $cart->invoice)->update([
                'status_transaksi' => Cart::STATUS_PAYMENT_REVIEW,
                'payment_type' => $paymentType,
            ]);

            return false;
        }

        if (! $this->markVoucherUsage($cart)) {
            if ($reservedIsStillHeld) {
                $this->releaseStockRows($items);
            }

            $this->releaseVoucherReservationLocked($cart);
            app(EventSeatMapService::class)->releaseSeatsForCartLocked($cart);

            $cart->status = Cart::STATUS_PAYMENT_REVIEW;
            $cart->reservation_released_at = $cart->reservation_released_at ?: now();
            $cart->review_reason = 'Voucher tidak tersedia saat settlement diproses.';
            $cart->midtrans_transaction_id = $midtransTransactionId;
            $cart->midtrans_status = Cart::STATUS_PAYMENT_REVIEW;
            $cart->save();

            Transaction::where('invoice', $cart->invoice)->update([
                'status_transaksi' => Cart::STATUS_PAYMENT_REVIEW,
                'payment_type' => $paymentType,
            ]);

            return false;
        }

        foreach ($items as $item) {
            $harga = $item->masterHarga;

            if (! $harga) {
                continue;
            }

            if ($reservedIsStillHeld) {
                $harga->reserved_qty = max(0, (int) $harga->reserved_qty - (int) $item->quantity);
            }

            $harga->sold_qty = (int) $harga->sold_qty + (int) $item->quantity;
            $harga->save();
        }

        $cart->status = Cart::STATUS_SUCCESS;
        $cart->paid_at = now();
        $cart->reservation_released_at = $cart->reservation_released_at ?: now();
        $cart->payment_type = $paymentType;
        $cart->midtrans_transaction_id = $midtransTransactionId;
        $cart->midtrans_status = Cart::STATUS_SUCCESS;
        $cart->save();

        app(EventSeatMapService::class)->markSeatsSoldForCartLocked($cart);
        app(GateTokenService::class)->ensureTicketAccessReady($cart);

        Transaction::updateOrCreate(
            ['invoice' => $cart->invoice],
            [
                'uid' => $cart->uid,
                'user_uid' => $cart->user_uid,
                'event_uid' => $cart->event_uid,
                'amount' => (string) $cart->gross_amount,
                'gross_amount' => (int) $cart->gross_amount,
                'status_transaksi' => Cart::STATUS_SUCCESS,
                'payment_type' => $paymentType,
                'paid_at' => now(),
            ]
        );

        return true;
    }

    public function markPendingLockedCart(Cart $cart, string $paymentType): void
    {
        if ($cart->status === Cart::STATUS_SUCCESS) {
            return;
        }

        if (in_array($cart->status, [Cart::STATUS_RESERVED, Cart::STATUS_PENDING], true)) {
            $cart->status = Cart::STATUS_PENDING;
            $cart->payment_type = $paymentType;
            $cart->midtrans_status = Cart::STATUS_PENDING;
            $cart->save();

            Transaction::where('invoice', $cart->invoice)->update([
                'status_transaksi' => Cart::STATUS_PENDING,
                'payment_type' => $paymentType,
            ]);
        }
    }

    public function generateInvoice(): string
    {
        do {
            $invoice = 'INV-'.now()->format('ymd').'-'.Str::upper(Str::random(6)).mt_rand(100, 999);
        } while (Cart::where('invoice', $invoice)->exists());

        return $invoice;
    }

    protected function canRelease(Cart $cart): bool
    {
        $statusUpper = strtoupper((string) $cart->status);

        return in_array($statusUpper, [Cart::STATUS_RESERVED, Cart::STATUS_PENDING, Cart::STATUS_UNPAID, Cart::STATUS_CANCELLED, Cart::STATUS_EXPIRED], true)
            && $cart->reservation_released_at === null;
    }

    protected function lockHargaRowsForCart(Cart $cart): Collection
    {
        $items = HargaCart::where('uid', $cart->uid)
            ->whereNotNull('harga_id')
            ->orderBy('harga_id')
            ->get();

        $hargaIds = $items->pluck('harga_id')->unique()->sort()->values();
        $hargas = Harga::whereIn('id', $hargaIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        return $items->each(function (HargaCart $item) use ($hargas) {
            $item->setRelation('masterHarga', $hargas->get($item->harga_id));
        });
    }

    protected function hasAvailableStockForLatePayment(Collection $items): bool
    {
        foreach ($items as $item) {
            $harga = $item->masterHarga;

            if (! $harga || $harga->remainingQty() < (int) $item->quantity) {
                return false;
            }
        }

        return true;
    }

    protected function releaseStockRows(Collection $items): void
    {
        $hasFlashClaimColumn = Schema::hasColumn('hargas', 'flash_sale_claimed_qty');

        foreach ($items as $item) {
            $harga = $item->masterHarga;

            if (! $harga) {
                continue;
            }

            $harga->reserved_qty = max(0, (int) $harga->reserved_qty - (int) $item->quantity);

            if ($hasFlashClaimColumn
                && (string) ($item->pricing_tier ?? '') === Harga::TIER_FLASH_SALE) {
                $harga->flash_sale_claimed_qty = max(0, (int) ($harga->flash_sale_claimed_qty ?? 0) - (int) $item->quantity);
            }

            $harga->save();
        }
    }

    protected function markVoucherUsage(Cart $cart): bool
    {
        $cartVoucher = CartVoucher::where('uid', $cart->uid)
            ->where('event_uid', $cart->event_uid)
            ->whereNotNull('code')
            ->where('code', '!=', '')
            ->first();

        if (! $cartVoucher) {
            return true;
        }

        if (VoucherUsage::where('cart_uid', $cart->uid)->exists()) {
            return true;
        }

        if (! Schema::hasTable('voucher_reservations')) {
            return $this->markLegacyVoucherUsage($cart, $cartVoucher);
        }

        $reservation = VoucherReservation::where('cart_uid', $cart->uid)
            ->lockForUpdate()
            ->first();

        $voucher = Voucher::where('code', $cartVoucher->code)
            ->where('event_uid', $cart->event_uid)
            ->lockForUpdate()
            ->first();

        if (! $voucher) {
            return false;
        }

        $holdsReservation = $reservation
            && $reservation->status === VoucherReservation::STATUS_ACTIVE
            && (int) $reservation->voucher_id === (int) $voucher->id;
        $alreadyCommitted = $reservation
            && $reservation->status === VoucherReservation::STATUS_COMMITTED
            && (int) $reservation->voucher_id === (int) $voucher->id;

        if (! $holdsReservation && ! $alreadyCommitted) {
            if ($voucher->status !== 'active') {
                return false;
            }

            if ($this->voucherIsLimited($voucher)) {
                $activeReservations = VoucherReservation::where('voucher_id', $voucher->id)
                    ->where('status', VoucherReservation::STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->get()
                    ->count();

                if (($this->committedVoucherUsageCount($voucher) + $activeReservations) >= (int) $voucher->limit) {
                    return false;
                }
            }
        }

        $discount = app(TicketPricingService::class)->calculateVoucherDiscount($cart, (int) $cart->hargaCarts()->sum(DB::raw('quantity * harga_ticket')));
        $committedUsage = $this->committedVoucherUsageCount($voucher);

        VoucherUsage::create([
            'voucher_id' => $voucher->id,
            'voucher_uid' => $voucher->uid,
            'cart_uid' => $cart->uid,
            'invoice' => $cart->invoice,
            'code' => $voucher->code,
            'discount_amount' => $discount,
            'used_at' => now(),
        ]);

        if (! $alreadyCommitted) {
            $voucher->digunakan = $committedUsage + 1;
            $voucher->save();
        }

        $reservation ??= new VoucherReservation(['cart_uid' => $cart->uid]);
        $reservation->fill([
            'voucher_id' => $voucher->id,
            'voucher_uid' => $voucher->uid,
            'invoice' => $cart->invoice,
            'code' => $voucher->code,
            'status' => VoucherReservation::STATUS_COMMITTED,
            'reserved_at' => $reservation->reserved_at ?: now(),
            'released_at' => null,
            'committed_at' => now(),
        ]);
        $reservation->save();

        return true;
    }

    protected function releaseVoucherReservationLocked(Cart $cart): void
    {
        if (! Schema::hasTable('voucher_reservations')) {
            return;
        }

        $reservation = VoucherReservation::where('cart_uid', $cart->uid)
            ->lockForUpdate()
            ->first();

        if (! $reservation || $reservation->status !== VoucherReservation::STATUS_ACTIVE) {
            return;
        }

        if ($reservation->voucher_id) {
            Voucher::whereKey($reservation->voucher_id)->lockForUpdate()->first();
        }

        $reservation->status = VoucherReservation::STATUS_RELEASED;
        $reservation->released_at = now();
        $reservation->save();
    }

    protected function voucherIsLimited(Voucher $voucher): bool
    {
        return (int) $voucher->limit > 0;
    }

    protected function committedVoucherUsageCount(Voucher $voucher): int
    {
        $recordedUsage = VoucherUsage::where(function ($query) use ($voucher) {
            $query->where('voucher_id', $voucher->id)
                ->orWhere('voucher_uid', $voucher->uid);
        })->count();

        return max((int) $voucher->digunakan, $recordedUsage);
    }

    protected function markLegacyVoucherUsage(Cart $cart, CartVoucher $cartVoucher): bool
    {
        $voucher = Voucher::where('code', $cartVoucher->code)
            ->where('event_uid', $cart->event_uid)
            ->lockForUpdate()
            ->first();

        if (! $voucher || $voucher->status !== 'active') {
            return false;
        }

        if ($this->voucherIsLimited($voucher)
            && $this->committedVoucherUsageCount($voucher) >= (int) $voucher->limit) {
            return false;
        }

        $discount = app(TicketPricingService::class)->calculateVoucherDiscount(
            $cart,
            (int) $cart->hargaCarts()->sum(DB::raw('quantity * harga_ticket'))
        );
        $committedUsage = $this->committedVoucherUsageCount($voucher);

        VoucherUsage::create([
            'voucher_id' => $voucher->id,
            'voucher_uid' => $voucher->uid,
            'cart_uid' => $cart->uid,
            'invoice' => $cart->invoice,
            'code' => $voucher->code,
            'discount_amount' => $discount,
            'used_at' => now(),
        ]);

        $voucher->digunakan = $committedUsage + 1;
        $voucher->save();

        return true;
    }
}

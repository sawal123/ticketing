<?php

namespace App\Http\Controllers;

use App\Jobs\sendEmailETransaksi;
use App\Models\Cart;
use App\Models\EventPaymentGateway;
use App\Models\EventRegistration;
use App\Models\HargaCart;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VoucherReservation;
use App\Services\Payments\CheckoutPaymentOtpService;
use App\Services\Payments\MidtransPaymentLinkService;
use App\Services\Registrations\CheckoutRegistrationService;
use App\Services\Tickets\CartOwnershipService;
use App\Services\Tickets\TicketPricingService;
use App\Services\Tickets\TicketReservationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config as konfig;
use Midtrans\Snap;

class TransactionController extends Controller
{
    private const SUPPORTED_MIDTRANS_PAYMENT_CODES = [
        'bca_va',
        'bni_va',
        'bri_va',
        'cimb_va',
        'danamon_va',
        'bsi_va',
        'permata_va',
        'echannel',
        'dana',
        'ovo',
        'gopay',
        'shopeepay',
        'other_qris',
        'credit_card',
        'alfamart',
        'indomaret',
    ];

    private const LEGACY_MIDTRANS_PAYMENT_CODE_MAP = [
        'bca' => 'bca_va',
        'bni' => 'bni_va',
        'bri' => 'bri_va',
        'cimb' => 'cimb_va',
        'danamon' => 'danamon_va',
        'bsi' => 'bsi_va',
        'permata' => 'permata_va',
        'mandiri' => 'echannel',
        'dana' => 'dana',
        'ovo' => 'ovo',
        'gopay' => 'gopay',
        'shopeepay' => 'shopeepay',
    ];

    public function paynow(
        Request $request,
        TicketPricingService $pricingService,
        TicketReservationService $reservationService,
        CheckoutPaymentOtpService $checkoutPaymentOtpService,
        CheckoutRegistrationService $checkoutRegistrationService,
        MidtransPaymentLinkService $paymentLinkService,
        CartOwnershipService $ownershipService
    ) {
        $request->merge([
            'cart_uid' => $request->input('cart_uid', $request->input('cartUid')),
            'payment_gateway_id' => $request->input('payment_gateway_id', $request->input('payment_id')),
        ]);

        $request->validate([
            'cart_uid' => 'required|string',
            'payment_gateway_id' => 'required|integer',
        ]);

        $cartUid = $request->input('cart_uid');
        $lock = Cache::lock('paynow:'.$cartUid, 30);

        if (! $lock->get()) {
            return back()->withErrors(['msg' => 'Pembayaran sedang diproses. Mohon tunggu sebentar.']);
        }

        try {
            $paymentContext = DB::transaction(function () use ($cartUid, $request, $pricingService, $reservationService, $checkoutPaymentOtpService, $checkoutRegistrationService, $paymentLinkService, $ownershipService) {
                $cart = $ownershipService->findOwnedCart($request, (string) $cartUid, true);

                if (! $cart) {
                    throw ValidationException::withMessages(['cart_uid' => 'Cart tidak ditemukan.']);
                }

                if (! in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)) {
                    throw ValidationException::withMessages(['cart_uid' => 'Cart tidak dapat dibayar pada status saat ini.']);
                }

                if ($cart->isReservationExpired()) {
                    $reservationService->releaseLockedCart($cart, Cart::STATUS_EXPIRED);

                    return [
                        'expired' => true,
                        'message' => 'Reservation sudah expired. Silakan checkout ulang.',
                    ];
                }

                $event = $cart->event;

                if (! $event) {
                    throw ValidationException::withMessages(['cart_uid' => 'Event tidak tersedia.']);
                }

                $reservationService->assertEventPurchasable($event);

                if ($cart->hasActivePaymentLink() && $this->requestedGatewayMatchesCart($cart, $request->input('payment_gateway_id'))) {
                    return ['redirect_url' => $cart->link, 'expired' => false];
                }

                $eventGateway = EventPaymentGateway::query()
                    ->where('event_id', $event->id)
                    ->where('payment_gateway_id', $request->input('payment_gateway_id'))
                    ->where('is_active', true)
                    ->whereHas('paymentGateway', function ($query) {
                        $query->where('is_active', true);
                    })
                    ->with('paymentGateway')
                    ->first();

                if (! $eventGateway || ! $eventGateway->paymentGateway) {
                    throw ValidationException::withMessages(['payment_gateway_id' => 'Metode pembayaran tidak tersedia.']);
                }

                $gateway = $eventGateway->paymentGateway;
                $midtransPaymentCode = $this->resolveMidtransPaymentCode($gateway);

                if (! $midtransPaymentCode) {
                    throw ValidationException::withMessages([
                        'payment_gateway_id' => 'Metode pembayaran belum dikonfigurasi dengan benar.',
                    ]);
                }

                if ($cart->recipientSnapshotLocked()) {
                    $this->assertRecipientSnapshotExists($cart);
                } elseif ($cart->hasRecipientSnapshot() && ! $this->requestIncludesRecipientSnapshot($request, $cart)) {
                    // Existing carts can continue using their stored snapshot when paynow is posted directly.
                } else {
                    $recipientSnapshot = $this->resolveRecipientSnapshot($request, $cart);
                    $cart->ticket_holder_name = $recipientSnapshot['ticket_holder_name'];
                    $cart->ticket_recipient_email = $recipientSnapshot['ticket_recipient_email'];
                    if (array_key_exists('ticket_holder_gender', $recipientSnapshot)
                        && $recipientSnapshot['ticket_holder_gender'] !== null
                        && Schema::hasColumn('carts', 'ticket_holder_gender')) {
                        $cart->ticket_holder_gender = $recipientSnapshot['ticket_holder_gender'];
                    }
                    if (array_key_exists('ticket_holder_phone', $recipientSnapshot)
                        && $recipientSnapshot['ticket_holder_phone'] !== null
                        && Schema::hasColumn('carts', 'ticket_holder_phone')) {
                        $cart->ticket_holder_phone = $recipientSnapshot['ticket_holder_phone'];
                    }
                }

                if ($event->payment_otp_enabled) {
                    $checkoutPaymentOtpService->assertOtpEligible($cart, Auth::user(), $event, $cart->ticket_recipient_email);
                    $checkoutPaymentOtpService->assertVerifiedOtp($cart, Auth::user(), $event, $cart->ticket_recipient_email);
                }

                if ($cart->hasActivePaymentLink()) {
                    $previousInvoice = (string) $cart->invoice;

                    try {
                        $paymentLinkService->expire($previousInvoice);
                    } catch (Exception $exception) {
                        Log::warning('Gagal expire link pembayaran lama', [
                            'cart_uid' => $cart->uid,
                            'invoice' => $previousInvoice,
                            'error' => $exception->getMessage(),
                        ]);

                        throw ValidationException::withMessages([
                            'payment_gateway_id' => 'Metode pembayaran tidak dapat diubah karena transaksi lama masih diproses.',
                        ]);
                    }

                    $newInvoice = $reservationService->generateInvoice();
                    $cart->invoice = $newInvoice;
                    $cart->link = null;
                    $cart->payment_link_expires_at = null;

                    Transaction::where('invoice', $previousInvoice)->update([
                        'invoice' => $newInvoice,
                    ]);

                    if (Schema::hasTable('voucher_reservations')) {
                        VoucherReservation::where('cart_uid', $cart->uid)->update([
                            'invoice' => $newInvoice,
                        ]);
                    }
                }

                if (HargaCart::where('uid', $cart->uid)->count() === 0) {
                    throw ValidationException::withMessages(['cart_uid' => 'Cart kosong atau tidak valid.']);
                }

                $cart->clearPaymentFeeSnapshot();
                $pricing = $pricingService->calculateCart($cart, $gateway);

                if (! $pricing['payment_gateway_available']) {
                    throw ValidationException::withMessages(['payment_gateway_id' => 'Metode pembayaran tidak tersedia.']);
                }

                $checkoutRegistrationService->persist($cart, $request->only([
                    'registration_answers',
                    'team_name',
                    'members',
                ]));

                $cart->status = Cart::STATUS_PENDING;
                $cart->payment_type = $gateway->slug;
                $cart->payment_gateway_id = $gateway->id;
                $cart->payment_fee_mode = $pricing['payment_fee_mode'];
                $cart->payment_fee_fixed = $pricing['payment_fee_fixed'];
                $cart->payment_fee_percent = $pricing['payment_fee_percent'];
                $cart->internet_fee = $pricing['internet_fee'];
                if (Schema::hasColumn('carts', 'midtrans_fee_amount')) {
                    $cart->midtrans_fee_amount = $pricing['midtrans_fee_amount'] ?? 0;
                }
                $cart->pajak = $pricing['tax_amount'];
                $cart->pajak_persen = $pricing['tax_percent'];
                $cart->gross_amount = $pricing['gross_amount'];
                $cart->payment_link_expires_at = $cart->expires_at;
                if (Schema::hasColumn('carts', 'partner_uid') && filled($cart->partner_uid ?? null)) {
                    $partner = $cart->partner;
                    $cart->partner_discount_amount = (int) ($pricing['partner_discount'] ?? 0);
                    $cart->partner_commission_type = $partner && $partner->hasActiveCommission() ? $partner->commission_type : null;
                    $cart->partner_commission_value = $partner && $partner->hasActiveCommission() ? $partner->commission_value : null;
                    $cart->partner_commission_amount = (int) ($pricing['partner_commission'] ?? 0);
                }
                $cart->save();

                Transaction::updateOrCreate(
                    ['invoice' => $cart->invoice],
                    [
                        'uid' => $cart->uid,
                        'user_uid' => $cart->user_uid,
                        'event_uid' => $cart->event_uid,
                        'amount' => (string) $pricing['gross_amount'],
                        'gross_amount' => $pricing['gross_amount'],
                        'status_transaksi' => Cart::STATUS_PENDING,
                        'payment_type' => $gateway->slug,
                    ]
                );

                if ((int) $pricing['gross_amount'] <= 0) {
                    $settledFree = $reservationService->settleLockedCart($cart, $gateway->slug, null);
                    $checkoutRegistrationService->syncStatus(
                        $cart,
                        $cart->status === Cart::STATUS_SUCCESS
                            ? EventRegistration::STATUS_SUCCESS
                            : EventRegistration::STATUS_PENDING
                    );

                    if ($event->payment_otp_enabled) {
                        $checkoutPaymentOtpService->consumeVerifiedOtp($cart, Auth::user(), $event, $cart->ticket_recipient_email);
                    }

                    return [
                        'free_settled' => $settledFree,
                        'redirect_url' => $ownershipService->finishUrl($request, $cart),
                        'expired' => false,
                        'cart_uid' => $cart->uid,
                    ];
                }

                return [
                    'free_settled' => false,
                    'redirect_url' => null,
                    'expired' => false,
                    'cart_uid' => $cart->uid,
                    'invoice' => $cart->invoice,
                    'gross_amount' => $pricing['gross_amount'],
                    'midtrans_payment_code' => $midtransPaymentCode,
                    'event_uid' => $event->uid,
                    'expires_at' => $cart->expires_at,
                    'customer_name' => $cart->isGuest() ? $cart->buyerName() : Auth::user()->name,
                    'customer_email' => $cart->isGuest() ? $cart->buyerEmail() : Auth::user()->email,
                    'customer_phone' => $cart->buyerPhone(),
                    'finish_url' => $ownershipService->finishUrl($request, $cart),
                    'otp_required' => (bool) $event->payment_otp_enabled,
                ];
            }, 3);

            if ($paymentContext['expired'] ?? false) {
                return back()->withErrors(['msg' => $paymentContext['message']]);
            }

            if ($paymentContext['free_settled'] ?? false) {
                $settledCart = Cart::where('uid', $paymentContext['cart_uid'])->first();
                $settledUser = ($settledCart && filled($settledCart->user_uid))
                    ? User::where('uid', $settledCart->user_uid)->first()
                    : null;

                if ($settledCart && ($settledUser || $settledCart->isGuest())) {
                    dispatch(new sendEmailETransaksi($settledUser, $settledCart));
                }
            }

            if ($paymentContext['redirect_url']) {
                return redirect($paymentContext['redirect_url']);
            }

            $paymentUrl = $this->createMidtransPaymentUrl($paymentContext);

            $paymentUrl = DB::transaction(function () use ($request, $paymentContext, $paymentUrl, $checkoutPaymentOtpService, $ownershipService) {
                $cart = $ownershipService->findOwnedCart($request, (string) $paymentContext['cart_uid'], true);

                if (! $cart) {
                    throw ValidationException::withMessages(['cart_uid' => 'Cart tidak ditemukan.']);
                }

                if ($cart->hasActivePaymentLink()) {
                    return $cart->link;
                }

                $cart->link = $paymentUrl;
                $cart->save();

                if ($paymentContext['otp_required'] ?? false) {
                    $event = $cart->event;

                    if ($event) {
                        $checkoutPaymentOtpService->consumeVerifiedOtp($cart, Auth::user(), $event, $cart->ticket_recipient_email);
                    }
                }

                return $paymentUrl;
            }, 3);

            return redirect($paymentUrl);
        } catch (ValidationException $exception) {
            return back()
                ->withInput($this->recipientInput($request))
                ->withErrors(['msg' => collect($exception->errors())->flatten()->first()]);
        } catch (Exception $exception) {
            if (filled($cartUid)) {
                try {
                    DB::transaction(function () use ($request, $cartUid, $ownershipService) {
                        $failedCart = $ownershipService->findOwnedCart($request, (string) $cartUid, true);

                        if ($failedCart
                            && in_array($failedCart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)
                            && ! $failedCart->hasActivePaymentLink()
                            && blank($failedCart->link)) {
                            $failedCart->clearPaymentFeeSnapshot();
                            if ($failedCart->isDirty()) {
                                $failedCart->save();
                            }
                        }
                    }, 3);
                } catch (Exception) {
                    // Best-effort snapshot cleanup after Midtrans failure.
                }
            }

            Log::error('Gagal membuat transaksi Midtrans', [
                'cart_uid' => $cartUid,
                'user_uid' => Auth::user()->uid ?? null,
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput($this->recipientInput($request))
                ->withErrors(['msg' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.']);
        } finally {
            optional($lock)->release();
        }
    }

    public function callback(
        Request $request,
        TicketReservationService $reservationService,
        CheckoutRegistrationService $checkoutRegistrationService
    ) {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $status = (string) ($payload['transaction_status'] ?? '');
        $paymentType = (string) ($payload['payment_type'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = $this->normalizeGrossAmount($payload['gross_amount'] ?? null);
        $midtransTransactionId = $payload['transaction_id'] ?? null;

        if (! $this->isValidCallbackPayload($payload)) {
            return response()->json(['message' => 'Invalid notification payload'], 400);
        }

        if (! $this->validSignature($orderId, $statusCode, (string) $payload['gross_amount'], (string) $payload['signature_key'])) {
            Log::warning('Invalid Midtrans signature', ['order_id' => $orderId]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::where('invoice', $orderId)->first();
        $cart = Cart::where('invoice', $orderId)->first();

        if (! $cart || ! $transaction) {
            Log::warning('Midtrans callback order_id tidak ditemukan', ['order_id' => $orderId]);

            return response()->json(['message' => 'Order not found'], 404);
        }

        $expectedGrossAmount = $cart->gross_amount !== null
            ? (int) $cart->gross_amount
            : (int) ($transaction->gross_amount ?? $transaction->amount);
        $rawGrossAmount = $payload['gross_amount'] ?? null;

        if (! is_numeric($rawGrossAmount) || abs((float) $rawGrossAmount - $expectedGrossAmount) >= 0.01 || $expectedGrossAmount !== $grossAmount) {
            Log::warning('Midtrans gross amount mismatch', [
                'order_id' => $orderId,
                'expected' => $expectedGrossAmount,
                'actual' => $rawGrossAmount,
            ]);

            return response()->json(['message' => 'Gross amount mismatch'], 400);
        }

        $shouldSendEmail = false;

        DB::transaction(function () use (
            $orderId,
            $status,
            $paymentType,
            $fraudStatus,
            $midtransTransactionId,
            $reservationService,
            $checkoutRegistrationService,
            &$shouldSendEmail
        ) {
            $cart = Cart::where('invoice', $orderId)->lockForUpdate()->firstOrFail();

            if ($cart->status === Cart::STATUS_SUCCESS) {
                $checkoutRegistrationService->syncStatus($cart, EventRegistration::STATUS_SUCCESS);

                return;
            }

            if ($this->isSuccessfulMidtransStatus($status, $fraudStatus)) {
                $shouldSendEmail = $reservationService->settleLockedCart($cart, $paymentType, $midtransTransactionId);
                $checkoutRegistrationService->syncStatus(
                    $cart,
                    $cart->status === Cart::STATUS_SUCCESS
                        ? EventRegistration::STATUS_SUCCESS
                        : EventRegistration::STATUS_PENDING
                );

                return;
            }

            if ($status === 'pending' || ($status === 'capture' && $fraudStatus === 'challenge')) {
                $reservationService->markPendingLockedCart($cart, $paymentType);
                $checkoutRegistrationService->syncStatus($cart, EventRegistration::STATUS_PENDING);

                return;
            }

            if (in_array($status, ['deny', 'expire', 'cancel'], true)) {
                if (in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)) {
                    $reservationService->releaseLockedCart(
                        $cart,
                        $status === 'expire' ? Cart::STATUS_EXPIRED : Cart::STATUS_CANCELLED
                    );
                }

                Transaction::where('invoice', $orderId)->update([
                    'status_transaksi' => $status === 'expire' ? Cart::STATUS_EXPIRED : Cart::STATUS_CANCELLED,
                    'payment_type' => $paymentType,
                ]);

                $checkoutRegistrationService->syncStatus(
                    $cart,
                    $status === 'expire' ? EventRegistration::STATUS_EXPIRED : EventRegistration::STATUS_CANCELLED
                );
            }
        }, 3);

        if ($shouldSendEmail) {
            $cart = Cart::where('invoice', $orderId)->first();
            $user = ($cart && filled($cart->user_uid))
                ? User::where('uid', $cart->user_uid)->first()
                : null;

            if ($cart && ($user || $cart->isGuest())) {
                dispatch(new sendEmailETransaksi($user, $cart));
            }
        }

        return response()->json([
            'meta' => [
                'code' => 200,
                'message' => 'Midtrans Notification Processed',
            ],
        ]);
    }

    protected function buildMidtransSnapPayload(array $context): array
    {
        $duration = max(1, (int) ceil(now()->diffInMinutes($context['expires_at'], false)));

        $snapPayload = [
            'transaction_details' => [
                'order_id' => $context['invoice'],
                'gross_amount' => $context['gross_amount'],
            ],
            'customer_details' => array_filter([
                'first_name' => $context['customer_name'],
                'email' => $context['customer_email'],
                'phone' => $context['customer_phone'] ?? null,
            ], fn ($value) => filled($value)),
            'enabled_payments' => [
                $context['midtrans_payment_code'],
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $duration,
            ],
        ];

        if (filled($context['finish_url'] ?? null)) {
            $snapPayload['callbacks'] = [
                'finish' => $context['finish_url'],
            ];
        }

        return $snapPayload;
    }

    protected function createMidtransPaymentUrl(array $context): string
    {
        konfig::$clientKey = config('services.midtrans.clientKey');
        konfig::$serverKey = config('services.midtrans.serverKey');
        konfig::$isProduction = config('services.midtrans.isProduction');
        konfig::$isSanitized = config('services.midtrans.isSanitized');
        konfig::$is3ds = config('services.midtrans.is3ds');

        return Snap::createTransaction($this->buildMidtransSnapPayload($context))->redirect_url;
    }

    protected function isValidCallbackPayload(array $payload): bool
    {
        $allowedStatuses = ['capture', 'settlement', 'pending', 'deny', 'expire', 'cancel'];

        return filled($payload['order_id'] ?? null)
            && filled($payload['status_code'] ?? null)
            && filled($payload['gross_amount'] ?? null)
            && filled($payload['signature_key'] ?? null)
            && in_array((string) ($payload['transaction_status'] ?? ''), $allowedStatuses, true);
    }

    protected function validSignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $serverKey = (string) config('services.midtrans.serverKey');
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }

    protected function normalizeGrossAmount($grossAmount): int
    {
        return (int) round((float) $grossAmount);
    }

    protected function isSuccessfulMidtransStatus(string $status, string $fraudStatus): bool
    {
        return $status === 'settlement'
            || ($status === 'capture' && in_array($fraudStatus, ['', 'accept'], true));
    }

    protected function resolveMidtransPaymentCode($gateway): ?string
    {
        if ($gateway->midtrans_code !== null) {
            $explicitCode = trim((string) $gateway->midtrans_code);

            return in_array($explicitCode, self::SUPPORTED_MIDTRANS_PAYMENT_CODES, true)
                ? $explicitCode
                : null;
        }

        $slug = Str::lower((string) $gateway->slug);

        return self::LEGACY_MIDTRANS_PAYMENT_CODE_MAP[$slug] ?? null;
    }

    protected function requestedGatewayMatchesCart(Cart $cart, $requestedGatewayId): bool
    {
        if ($cart->payment_gateway_id === null) {
            return true;
        }

        return (int) $cart->payment_gateway_id === (int) $requestedGatewayId;
    }

    protected function resolveRecipientSnapshot(Request $request, Cart $cart): array
    {
        if ($cart->isGuest()) {
            $validated = $request->validate([
                'ticket_holder_name' => 'required|string|max:255',
                'ticket_recipient_email' => 'required|email:rfc|max:255',
                'ticket_holder_phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', 'max:30'],
                'ticket_holder_gender' => 'required|in:'.implode(',', Cart::ALLOWED_GENDERS),
                'agree_terms' => ['accepted'],
            ], [
                'ticket_holder_name.required' => 'Nama lengkap pemegang tiket wajib diisi.',
                'ticket_recipient_email.required' => 'Alamat email penerima tiket wajib diisi.',
                'ticket_recipient_email.email' => 'Format alamat email tidak valid.',
                'ticket_holder_phone.required' => 'Nomor WhatsApp wajib diisi.',
                'ticket_holder_phone.regex' => 'Format nomor WhatsApp tidak valid.',
                'ticket_holder_gender.required' => 'Jenis kelamin wajib dipilih.',
                'ticket_holder_gender.in' => 'Pilihan jenis kelamin tidak valid.',
                'agree_terms.accepted' => 'Anda harus menyetujui Syarat dan Ketentuan untuk melanjutkan pembayaran.',
            ]);

            return [
                'ticket_holder_name' => trim((string) $validated['ticket_holder_name']),
                'ticket_recipient_email' => strtolower(trim((string) $validated['ticket_recipient_email'])),
                'ticket_holder_phone' => preg_replace('/\s+/', '', trim((string) $validated['ticket_holder_phone'])),
                'ticket_holder_gender' => (string) $validated['ticket_holder_gender'],
            ];
        }

        $validated = $request->validate([
            'ticket_holder_name' => 'required|string|max:255',
            'ticket_holder_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', 'max:30'],
            'ticket_holder_gender' => 'nullable|in:'.implode(',', Cart::ALLOWED_GENDERS),
        ]);

        return [
            'ticket_holder_name' => trim((string) $validated['ticket_holder_name']),
            'ticket_recipient_email' => Auth::user()->email,
            'ticket_holder_phone' => filled($validated['ticket_holder_phone'] ?? null)
                ? preg_replace('/\s+/', '', trim((string) $validated['ticket_holder_phone']))
                : null,
            'ticket_holder_gender' => $validated['ticket_holder_gender'] ?? (Auth::user()->gender ?: null),
        ];
    }

    protected function assertRecipientSnapshotExists(Cart $cart): void
    {
        if ($cart->hasRecipientSnapshot()) {
            return;
        }

        throw ValidationException::withMessages([
            'cart_uid' => 'Informasi pemegang tiket belum lengkap. Silakan checkout ulang.',
        ]);
    }

    protected function requestIncludesRecipientSnapshot(Request $request, Cart $cart): bool
    {
        if ($cart->isGuest()) {
            return $request->has('ticket_holder_name')
                || $request->has('ticket_recipient_email')
                || $request->has('ticket_holder_phone')
                || $request->has('ticket_holder_gender');
        }

        return $request->has('ticket_holder_name');
    }

    protected function recipientInput(Request $request): array
    {
        return $request->only([
            'ticket_holder_name',
            'ticket_recipient_email',
            'ticket_holder_phone',
            'ticket_holder_gender',
            'agree_terms',
            'registration_answers',
            'team_name',
            'members',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Jobs\sendEmailETransaksi;
use App\Mail\OrderLookupOtpMail;
use App\Models\Cart;
use App\Services\Tickets\CartOwnershipService;
use App\Services\Tickets\GateTokenService;
use App\Services\Tickets\TicketReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class OrderLookupController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private GateTokenService $gateTokens,
        private CartOwnershipService $ownershipService,
        private TicketReservationService $reservationService
    ) {}

    public function index(Request $request)
    {
        $verifiedEmail = $this->verifiedEmailFromSession($request);
        $invoiceFilter = trim((string) $request->query('invoice', ''));
        $orders = collect();

        if ($verifiedEmail !== null) {
            $relations = ['event', 'hargaCarts', 'users'];
            if (Schema::hasTable('transactions')) {
                $relations[] = 'transaction';
            }

            $baseScope = Cart::query()
                ->where(function ($q) use ($verifiedEmail) {
                    $q->whereRaw('LOWER(ticket_recipient_email) = ?', [$verifiedEmail])
                        ->orWhereHas('users', function ($uq) use ($verifiedEmail) {
                            $uq->whereRaw('LOWER(email) = ?', [$verifiedEmail]);
                        });
                });

            $expiredCandidateIds = (clone $baseScope)
                ->where(function ($q) {
                    $q->where('status', Cart::STATUS_EXPIRED)
                        ->orWhere(function ($activeExpired) {
                            $activeExpired->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<=', now());
                        });
                })
                ->whereNull('payment_type')
                ->whereNull('payment_gateway_id')
                ->whereNull('link')
                ->whereNull('gross_amount')
                ->pluck('id');

            if ($expiredCandidateIds->isNotEmpty()) {
                $this->reservationService->releaseAndPruneExpiredUnpaidCarts($expiredCandidateIds);
            }

            $query = (clone $baseScope)->with($relations);

            if ($invoiceFilter !== '') {
                $query->where('invoice', 'LIKE', '%'.$invoiceFilter.'%');
            }

            $orders = $query->orderByDesc('created_at')
                ->limit(20)
                ->get()
                ->reject(function (Cart $cart) {
                    $isExpired = strtoupper((string) $cart->status) === Cart::STATUS_EXPIRED
                        || (in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true) && $cart->isReservationExpired());

                    return $isExpired && ! $cart->hasEnteredPaymentProcess();
                })
                ->values()
                ->map(function (Cart $cart) use ($request) {
                    $cart->total_quantity = $cart->hargaCarts->sum('quantity');
                    $cart->computed_total = $cart->gross_amount
                        ?: $cart->hargaCarts->sum(fn ($hc) => (int) $hc->quantity * (int) $hc->harga_ticket);

                    $cart->signed_ticket_url = null;
                    if ($cart->status === Cart::STATUS_SUCCESS && $cart->payment_type !== 'cash') {
                        try {
                            if ($this->gateTokens->ensureTicketAccessReady($cart)) {
                                $cart->refresh();
                            }
                            if ($cart->gate_token_hash) {
                                $cart->signed_ticket_url = URL::signedRoute('online.ticket.show', [
                                    'uid' => $cart->uid,
                                    'gate_access' => $this->gateTokens->ticketAccessProof($cart),
                                ]);
                            }
                        } catch (\Throwable) {
                            $cart->signed_ticket_url = null;
                        }
                    }

                    $cart->continue_payment_url = null;
                    $cart->can_cancel = false;
                    $isActivePending = in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true)
                        && ($cart->expires_at === null || $cart->expires_at->isFuture());
                    if ($isActivePending) {
                        if ($this->ownershipService->requestOwnsCart($request, $cart)) {
                            $cart->continue_payment_url = $this->ownershipService->detailUrl($cart);
                            $cart->can_cancel = true;
                        } elseif (filled($cart->link)) {
                            $cart->continue_payment_url = $cart->link;
                        }
                    }

                    return $cart;
                });
        }

        return view('frontend.page.order-lookup', [
            'title' => 'Cek Pesanan & E-Ticket',
            'verifiedEmail' => $verifiedEmail,
            'pendingEmail' => $request->session()->get('order_lookup.pending_email'),
            'invoiceFilter' => $invoiceFilter,
            'orders' => $orders,
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:191'],
            'invoice' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower(trim($validated['email']));
        $invoice = trim((string) ($validated['invoice'] ?? ''));
        $emailHash = hash('sha256', $email);
        $cooldownKey = "order_lookup:cooldown:{$emailHash}";

        if (Cache::has($cooldownKey)) {
            return back()
                ->withInput()
                ->with('lookup_error', 'Tunggu sebentar sebelum meminta kode OTP baru.');
        }

        $hasMatchingOrder = Cart::query()
            ->where(function ($q) use ($email) {
                $q->whereRaw('LOWER(ticket_recipient_email) = ?', [$email])
                    ->orWhereHas('users', function ($uq) use ($email) {
                        $uq->whereRaw('LOWER(email) = ?', [$email]);
                    });
            })
            ->where(function ($q) {
                $q->whereNotNull('payment_type')
                    ->orWhereNotNull('payment_gateway_id')
                    ->orWhereNotNull('link')
                    ->orWhereNotNull('gross_amount')
                    ->orWhere('status', Cart::STATUS_PENDING)
                    ->orWhere(function ($active) {
                        $active->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                            ->where(function ($exp) {
                                $exp->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->when($invoice !== '', fn ($q) => $q->where('invoice', $invoice))
            ->exists();

        if ($hasMatchingOrder) {
            $otp = (string) random_int(100000, 999999);
            Cache::put("order_lookup:otp:{$emailHash}", [
                'hash' => Hash::make($otp),
                'attempts' => 0,
            ], now()->addMinutes(self::OTP_TTL_MINUTES));

            Mail::to($email)->send(new OrderLookupOtpMail($otp, self::OTP_TTL_MINUTES));
        }

        Cache::put($cooldownKey, true, now()->addSeconds(self::COOLDOWN_SECONDS));
        $request->session()->put('order_lookup.pending_email', $email);

        return redirect()
            ->route('orders.lookup', $invoice !== '' ? ['invoice' => $invoice] : [])
            ->with('lookup_info', 'Jika email tersebut memiliki pesanan di GoTik, kode OTP 6 digit telah dikirim ke email Anda.');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:191'],
            'otp' => ['required', 'regex:/^\d{6}$/'],
        ]);

        $email = strtolower(trim($validated['email']));
        $emailHash = hash('sha256', $email);
        $otpKey = "order_lookup:otp:{$emailHash}";
        $record = Cache::get($otpKey);

        if (! is_array($record) || empty($record['hash'])) {
            return back()
                ->withInput(['email' => $email])
                ->with('lookup_error', 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.');
        }

        if ((int) ($record['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($otpKey);

            return back()
                ->withInput(['email' => $email])
                ->with('lookup_error', 'Terlalu banyak percobaan OTP gagal. Silakan minta kode OTP baru.');
        }

        if (! Hash::check((string) $validated['otp'], (string) $record['hash'])) {
            $record['attempts'] = (int) ($record['attempts'] ?? 0) + 1;
            Cache::put($otpKey, $record, now()->addMinutes(self::OTP_TTL_MINUTES));

            return back()
                ->withInput(['email' => $email])
                ->with('lookup_error', 'Kode OTP yang Anda masukkan tidak sesuai.');
        }

        Cache::forget($otpKey);
        $request->session()->forget('order_lookup.pending_email');
        $request->session()->put('order_lookup.verified_email', $email);
        $request->session()->put('order_lookup.expires_at', now()->addMinutes(30)->timestamp);

        return redirect()
            ->route('orders.lookup')
            ->with('lookup_success', 'Email berhasil diverifikasi. Berikut daftar pesanan Anda.');
    }

    public function resendTicket(Request $request, string $uid): RedirectResponse
    {
        $verifiedEmail = $this->verifiedEmailFromSession($request);
        if ($verifiedEmail === null) {
            return redirect()
                ->route('orders.lookup')
                ->with('lookup_error', 'Sesi verifikasi berakhir. Silakan verifikasi ulang email Anda.');
        }

        $cart = Cart::with('users')
            ->where('uid', $uid)
            ->where(function ($q) use ($verifiedEmail) {
                $q->whereRaw('LOWER(ticket_recipient_email) = ?', [$verifiedEmail])
                    ->orWhereHas('users', function ($uq) use ($verifiedEmail) {
                        $uq->whereRaw('LOWER(email) = ?', [$verifiedEmail]);
                    });
            })
            ->first();

        if (! $cart || $cart->status !== Cart::STATUS_SUCCESS || $cart->payment_type === 'cash') {
            return back()->with('lookup_error', 'E-Ticket tidak tersedia untuk dikirim ulang.');
        }

        if ($cart->scanned_at || (string) $cart->konfirmasi === '1') {
            return back()->with('lookup_error', 'Tiket sudah pernah digunakan/discan dan tidak dapat dikirim ulang.');
        }

        $cooldownKey = "order_lookup:resend:{$cart->uid}";
        if (Cache::has($cooldownKey)) {
            return back()->with('lookup_error', 'E-Ticket baru saja dikirim. Mohon tunggu 1 menit sebelum mengirim ulang.');
        }

        sendEmailETransaksi::dispatch($cart->users, $cart, true);
        Cache::put($cooldownKey, true, now()->addSeconds(self::COOLDOWN_SECONDS));

        return back()->with('lookup_success', "E-Ticket untuk invoice {$cart->invoice} sedang dikirim ulang ke email Anda.");
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'order_lookup.verified_email',
            'order_lookup.expires_at',
            'order_lookup.pending_email',
        ]);

        return redirect()->route('orders.lookup');
    }

    private function verifiedEmailFromSession(Request $request): ?string
    {
        $email = $request->session()->get('order_lookup.verified_email');
        $expiresAt = (int) $request->session()->get('order_lookup.expires_at', 0);

        if (! is_string($email) || $email === '' || $expiresAt < now()->timestamp) {
            $request->session()->forget(['order_lookup.verified_email', 'order_lookup.expires_at']);

            return null;
        }

        return strtolower($email);
    }
}

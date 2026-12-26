<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Cash;
use App\Models\Event;
use App\Models\HargaCart;
use App\Models\User;
use App\Services\Tickets\GateTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BarcodeController extends Controller
{
    public function __construct(private GateTokenService $gateTokens) {}

    public function showLogin($data)
    {
        if (Auth::check()) {
            return redirect()->route('barcode.generate', ['data' => $data]);
        }

        return view('barcode-login', [
            'data' => $data,
        ]);
    }

    public function login(Request $request, $data)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $rateLimitKey = 'barcode-login:'.sha1(Str::lower(trim((string) $credentials['email'])).'|'.$request->ip());
        $ipRateLimitKey = 'barcode-login-ip:'.sha1((string) $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5) || RateLimiter::tooManyAttempts($ipRateLimitKey, 20)) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi beberapa saat.');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($rateLimitKey);
            RateLimiter::clear($ipRateLimitKey);
            $request->session()->regenerate();

            return redirect()->route('barcode.generate', ['data' => $data]);
        }

        RateLimiter::hit($rateLimitKey, 60);
        RateLimiter::hit($ipRateLimitKey, 60);

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'Email atau password yang Anda masukkan salah.');
    }

    public function generateBarcode(Request $request, $data)
    {
        if (! $data) {
            abort(404, 'not found');
        }
        $cart = Cart::where('invoice', $data)->first();

        if (! $cart) {
            abort(404, 'not found');
        }

        if (strtolower($cart->status) !== 'success') {
            return response()->view('barcode-error', [
                'message' => 'Barcode hanya bisa diakses untuk invoice dengan status success.',
            ], 403);
        }

        if (! Auth::check()) {
            return redirect()->route('barcode.login', ['data' => $data]);
        }

        if (! $this->userCanViewTicket($cart)) {
            return response()->view('barcode-error', [
                'message' => 'Anda tidak memiliki akses ke invoice ini.',
            ], 403);
        }

        try {
            $gateCredential = $cart->gate_token_hash
                ? $this->gateTokens->tokenForQr($cart)
                : $this->legacyCredential($cart);
            $manualCode = $this->manualCodeForView($cart);
        } catch (\RuntimeException) {
            return $this->barcodeError('Credential gate tiket tidak valid.', 409);
        }

        $hargaC = HargaCart::where('uid', $cart->uid)->get();
        $event = Event::where('uid', $cart->event_uid)->first();
        $barcodeData = QrCode::size(250)->generate($gateCredential);

        if ($cart->payment_type === 'cash') {
            $user = Cash::where('uid', $cart->uid)->first();
        } else {
            $user = filled($cart->user_uid)
                ? User::where('uid', $cart->user_uid)->first()
                : null;

            if (! $user) {
                $user = (object) [
                    'name' => $cart->buyerName(),
                    'email' => $cart->buyerEmail(),
                ];
            }
        }

        return response()->view('barcode', [
            'barcodeData' => $barcodeData,
            'invoice' => $cart->invoice,
            'manualCode' => $manualCode,
            'event' => $event,
            'hargaC' => $hargaC,
            'userBarcode' => $user,
            'seatCodes' => Schema::hasTable('event_seats') ? $cart->seats()->pluck('seat_code')->all() : [],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function showCashTicket(Request $request, string $uid)
    {
        $cart = Cart::query()
            ->with(['cashBuyer', 'event', 'hargaCarts'])
            ->where('uid', $uid)
            ->where('payment_type', 'cash')
            ->where('status', Cart::STATUS_SUCCESS)
            ->first();

        if (! $cart || ! $cart->cashBuyer || ! $cart->event || $cart->hargaCarts->isEmpty()) {
            return $this->barcodeError('Tiket cash tidak ditemukan atau sudah tidak dapat diakses.', 404);
        }

        try {
            if ($cart->gate_token_hash
                && ! $this->gateTokens->validCashTicketProof($cart, $request->query('gate_access'))) {
                return $this->barcodeError('Tautan tiket cash tidak valid.', 403);
            }

            $gateCredential = $cart->gate_token_hash
                ? $this->gateTokens->tokenForQr($cart)
                : $this->legacyCredential($cart);
            $manualCode = $this->manualCodeForView($cart);
        } catch (\RuntimeException) {
            return $this->barcodeError('Credential gate tiket tidak valid.', 409);
        }

        return response()->view('barcode', [
            'barcodeData' => QrCode::size(250)->generate($gateCredential),
            'invoice' => $cart->invoice,
            'manualCode' => $manualCode,
            'event' => $cart->event,
            'hargaC' => $cart->hargaCarts,
            'userBarcode' => $cart->cashBuyer,
            'seatCodes' => Schema::hasTable('event_seats') ? $cart->seats()->pluck('seat_code')->all() : [],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function showOnlineTicket(Request $request, string $uid)
    {
        $cart = Cart::query()
            ->with(['users', 'event', 'hargaCarts'])
            ->where('uid', $uid)
            ->where('payment_type', '!=', 'cash')
            ->where('status', Cart::STATUS_SUCCESS)
            ->first();

        if (! $cart || ! $cart->event || $cart->hargaCarts->isEmpty()) {
            return $this->barcodeError('Tiket online tidak ditemukan atau sudah tidak dapat diakses.', 404);
        }

        if (! $cart->users && ! ($cart->isGuest() && filled($cart->ticket_recipient_email))) {
            return $this->barcodeError('Tiket online tidak ditemukan atau sudah tidak dapat diakses.', 404);
        }

        try {
            if (! $cart->gate_token_hash
                || ! $this->gateTokens->validTicketAccessProof($cart, $request->query('gate_access'))) {
                return $this->barcodeError('Tautan tiket online tidak valid.', 403);
            }

            $gateCredential = $this->gateTokens->tokenForQr($cart);
            $manualCode = $this->manualCodeForView($cart);
        } catch (\RuntimeException) {
            return $this->barcodeError('Credential gate tiket tidak valid.', 409);
        }

        $userBarcode = $cart->users ?? (object) [
            'name' => $cart->buyerName(),
            'email' => $cart->buyerEmail(),
        ];

        return response()->view('barcode', [
            'barcodeData' => QrCode::size(250)->generate($gateCredential),
            'invoice' => $cart->invoice,
            'manualCode' => $manualCode,
            'event' => $cart->event,
            'hargaC' => $cart->hargaCarts,
            'userBarcode' => $userBarcode,
            'seatCodes' => Schema::hasTable('event_seats') ? $cart->seats()->pluck('seat_code')->all() : [],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    private function userCanViewTicket(Cart $cart): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if (in_array($user->role, ['penyewa', 'staff'], true)) {
            $ownerUid = $user->role === 'staff' ? $user->parent_uid : $user->uid;

            return Event::where('uid', $cart->event_uid)
                ->where('user_uid', $ownerUid)
                ->exists();
        }

        if ($cart->payment_type === 'cash') {
            return $user->hasVerifiedEmail()
                && Cash::where('uid', $cart->uid)
                    ->where('email', $user->email)
                    ->exists();
        }

        return $user->uid === $cart->user_uid;
    }

    private function barcodeError(string $message, int $status)
    {
        return response()->view('barcode-error', [
            'message' => $message,
        ], $status);
    }

    private function legacyCredential(Cart $cart): string
    {
        if ($this->gateTokens->eventIsEnabled($cart->event_uid)) {
            throw new \RuntimeException('Gate token wajib untuk event aktif.');
        }

        return (string) $cart->invoice;
    }

    private function manualCodeForView(Cart $cart): ?string
    {
        if (! $cart->gate_manual_code_hash && ! $cart->gate_manual_code_encrypted) {
            return null;
        }

        return $this->gateTokens->manualCodeForDisplay($cart);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OAuthExchangeCode;
use App\Models\User;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleController extends Controller
{
    private const SCAN_APP = 'scan';

    private const EXCHANGE_CODE_TTL_SECONDS = 60;

    /**
     * Redirect to Google for authentication.
     */
    public function redirectToGoogle(Request $request)
    {
        if ($request->query('app') === self::SCAN_APP) {
            $request->session()->put('google_oauth_app', self::SCAN_APP);
            $request->session()->forget('url.intended');
        } else {
            $request->session()->forget('google_oauth_app');

            $redirect = $request->query('redirect');
            if (is_string($redirect)
                && str_starts_with($redirect, '/')
                && ! str_starts_with($redirect, '//')
                && ! str_contains($redirect, '\\')) {
                $request->session()->put('url.intended', url($redirect));
            }
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google.
     */
    public function handleGoogleCallback(Request $request)
    {
        if ($request->session()->pull('google_oauth_app') === self::SCAN_APP) {
            return $this->handleScanGoogleCallback($request);
        }

        if ($request->filled('error')) {
            return redirect('login')->with('error', 'Login Google dibatalkan atau gagal diproses.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google Login state mismatch: '.$e->getMessage());

            return redirect('login')->with('error', 'Sesi login Google kedaluwarsa. Silakan coba lagi.');
        } catch (Exception $e) {
            Log::error('Google Login Error: '.$e->getMessage());

            return redirect('login')->with('error', 'Gagal login menggunakan Google. Silakan coba lagi.');
        }

        try {
            $googleId = trim((string) ($googleUser->id ?? (method_exists($googleUser, 'getId') ? $googleUser->getId() : '')));
            $email = Str::lower(trim((string) ($googleUser->email ?? (method_exists($googleUser, 'getEmail') ? $googleUser->getEmail() : ''))));
            $name = trim((string) ($googleUser->name ?? (method_exists($googleUser, 'getName') ? $googleUser->getName() : '')));
            $avatar = (string) ($googleUser->avatar ?? (method_exists($googleUser, 'getAvatar') ? $googleUser->getAvatar() : ''));
            $emailVerified = $this->hasVerifiedGoogleEmail($googleUser);

            if ($googleId === '') {
                return redirect('login')->with('error', 'Identitas akun Google tidak valid.');
            }

            $finduser = User::where('google_id', $googleId)->first();

            if ($finduser) {
                if (! $finduser->email_verified_at && $emailVerified) {
                    $finduser->forceFill(['email_verified_at' => now()])->save();
                }

                Auth::login($finduser);
                $request->session()->regenerate();

                return redirect()->intended('/');
            }

            if ($email === '' || ! $emailVerified) {
                return redirect('login')->with('error', 'Email akun Google belum terverifikasi.');
            }

            $existingUser = User::where('email', $email)->first();

            if ($existingUser) {
                if (filled($existingUser->google_id) && $existingUser->google_id !== $googleId) {
                    return redirect('login')->with('error', 'Email ini sudah terhubung ke akun Google lain.');
                }

                $existingUser->forceFill(array_filter([
                    'google_id' => $googleId,
                    'email_verified_at' => $existingUser->email_verified_at ?: now(),
                ]))->save();

                Auth::login($existingUser);
                $request->session()->regenerate();

                return redirect()->intended('/');
            }

            $newUser = User::create([
                'uid' => (string) Str::uuid(),
                'name' => $name !== '' ? $name : 'Pengguna Google',
                'email' => $email,
                'google_id' => $googleId,
                'password' => Hash::make(Str::random(32)),
                'role' => User::USER_ROLE,
                'birthday' => now()->format('Y-m-d'),
                'gender' => 'pria',
                'nomor' => '',
                'alamat' => '',
                'kota' => '',
                'gambar' => $avatar,
            ]);
            $newUser->forceFill(['email_verified_at' => now()])->save();

            Auth::login($newUser);
            $request->session()->regenerate();

            return redirect()->intended('/');
        } catch (Exception $e) {
            Log::error('Google Login Error: '.$e->getMessage());

            return redirect('login')->with('error', 'Gagal login menggunakan Google. Silakan coba lagi.');
        }
    }

    private function handleScanGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            $errorCode = $request->query('error') === 'access_denied' ? 'access_denied' : 'oauth_failed';

            return $this->scannerErrorRedirect($errorCode);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google Scan OAuth state mismatch: '.$e->getMessage());

            return $this->scannerErrorRedirect('state_mismatch');
        } catch (Exception $e) {
            Log::error('Google Scan Login Error: '.$e->getMessage());

            return $this->scannerErrorRedirect('oauth_failed');
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $emailVerified = $this->hasVerifiedGoogleEmail($googleUser);

        $user = $googleId !== '' ? User::where('google_id', $googleId)->first() : null;

        if (! $user && $email !== '') {
            if (! $emailVerified) {
                return $this->scannerErrorRedirect('email_not_verified');
            }

            $candidate = User::where('email', $email)->first();

            if ($candidate) {
                if ($candidate->google_id && $candidate->google_id !== $googleId) {
                    return $this->scannerErrorRedirect('account_mismatch');
                }

                $user = $candidate;
            }
        }

        if (! $user) {
            return $this->scannerErrorRedirect('account_not_registered');
        }

        if (! in_array($user->role, ['staff', 'penyewa'], true)) {
            return $this->scannerErrorRedirect('forbidden_role');
        }

        if ($user->role === 'staff' && ! $user->parent_uid) {
            return $this->scannerErrorRedirect('staff_unlinked');
        }

        if (blank($user->google_id) && $googleId !== '') {
            $user->forceFill(array_filter([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?: ($emailVerified ? now() : null),
            ]))->save();
        }

        $plainCode = Str::random(64);

        OAuthExchangeCode::create([
            'code_hash' => hash('sha256', $plainCode),
            'user_id' => $user->id,
            'app' => self::SCAN_APP,
            'expires_at' => now()->addSeconds(self::EXCHANGE_CODE_TTL_SECONDS),
        ]);

        return redirect()->away(
            $this->scannerOrigin().'/auth/callback?'.http_build_query(['code' => $plainCode])
        );
    }

    private function hasVerifiedGoogleEmail(object $googleUser): bool
    {
        $rawGoogleUser = property_exists($googleUser, 'user') && is_array($googleUser->user)
            ? $googleUser->user
            : [];

        if (array_key_exists('email_verified', $rawGoogleUser)) {
            return $rawGoogleUser['email_verified'] === true;
        }

        if (array_key_exists('verified_email', $rawGoogleUser)) {
            return $rawGoogleUser['verified_email'] === true;
        }

        return true;
    }

    private function scannerErrorRedirect(string $errorCode): RedirectResponse
    {
        return redirect()->away(
            $this->scannerOrigin().'/login?'.http_build_query(['error' => $errorCode])
        );
    }

    private function scannerOrigin(): string
    {
        $configured = rtrim((string) config('services.google.scanner_origin', 'https://scan.go-tik.com'), '/');
        $parsed = parse_url($configured);

        if (
            is_array($parsed)
            && isset($parsed['scheme'], $parsed['host'])
            && in_array(strtolower($parsed['scheme']), ['https', 'http'], true)
        ) {
            $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

            return strtolower($parsed['scheme']).'://'.$parsed['host'].$port;
        }

        return 'https://scan.go-tik.com';
    }
}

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
            if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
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

        try {
            $user = Socialite::driver('google')->user();
            $finduser = User::where('google_id', $user->id)->first();

            if ($finduser) {
                $finduser->update([
                    // 'google_token' => $user->token,
                    // 'google_refresh_token' => $user->refreshToken,
                ]);

                Auth::login($finduser);

                return redirect()->intended('/');
            } else {
                // Check if user with same email exists
                $existingUser = User::where('email', $user->email)->first();

                if ($existingUser) {
                    $existingUser->update([
                        'google_id' => $user->id,
                        // 'google_token' => $user->token,
                        // 'google_refresh_token' => $user->refreshToken,
                    ]);
                    Auth::login($existingUser);
                } else {
                    $newUser = User::create([
                        'uid' => (string) Str::uuid(),
                        'name' => $user->name,
                        'email' => $user->email,
                        'google_id' => $user->id,
                        // 'google_token' => $user->token,
                        // 'google_refresh_token' => $user->refreshToken,
                        'password' => Hash::make(Str::random(16)),
                        'role' => User::USER_ROLE,
                        'birthday' => now()->format('Y-m-d'),
                        'gender' => 'pria',
                        'nomor' => '',
                        'alamat' => '',     // Menghindari error NOT NULL
                        'kota' => '',       // Menghindari error NOT NULL
                        'gambar' => $user->avatar,
                    ]);

                    Auth::login($newUser);
                }

                return redirect()->intended('/');
            }
        } catch (Exception $e) {
            Log::error('Google Login Error: '.$e->getMessage());

            return redirect('login')->with('error', 'Gagal login: '.$e->getMessage());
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
        $rawGoogleUser = property_exists($googleUser, 'user') && is_array($googleUser->user)
            ? $googleUser->user
            : [];
        $emailVerified = ! array_key_exists('email_verified', $rawGoogleUser) || $rawGoogleUser['email_verified'] === true;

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
            $user->update(['google_id' => $googleId]);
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

<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('checkout', function (Request $request) {
            return [
                Limit::perMinute(12)->by($request->user()?->id ?: $request->session()->getId()),
                Limit::perMinute(15)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('paynow', function (Request $request) {
            $cartUid = $request->input('cart_uid', $request->input('cartUid', $request->session()->getId()));

            return [
                Limit::perMinute(10)->by(($request->user()?->id ?: 'guest').':'.$cartUid),
                Limit::perMinute(25)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('midtrans-callback', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('gate-manual', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->user()?->id ?: 'guest').':'.$request->ip()
            );
        });

        RateLimiter::for('gate-scan', function (Request $request) {
            return Limit::perMinute(120)->by(
                ($request->user()?->id ?: 'guest').':'.$request->ip()
            );
        });

        RateLimiter::for('scanner-login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(5)->by($email.':'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('scanner-google-exchange', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}

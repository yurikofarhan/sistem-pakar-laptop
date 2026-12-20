<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
    }

    /**
     * Configure the application's rate limiters.
     *
     * Tiga limiter aktif:
     *   auth-ip       — 10/mnt per IP untuk register
     *   auth-email-ip — 5/mnt per email+IP untuk login
     *   diagnosis     — 10/mnt per authenticated user
     *
     * Satu limiter didefinisikan tapi tidak digunakan route manapun:
     *   api — 10/mnt per IP, tersedia jika endpoint lain membutuhkannya.
     */
    protected function configureRateLimiting(): void
    {
        // Lapisan 1: Batas global per IP — email tidak bisa hindari batasan ini.
        RateLimiter::for('auth-ip', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Lapisan 2: Batas per email+IP — melindungi akun spesifik.
        // email dinormalisasi: lowercase + trim untuk konsistensi.
        RateLimiter::for('auth-email-ip', function (Request $request) {
            $email = strtolower(trim($request->input('email', '')));

            return Limit::perMinute(5)->by($request->ip().'|'.$email);
        });

        // Limiter umum per IP. Tidak dipakai route manapun saat ini
        // (register pakai 'auth-ip', login pakai 'auth-ip'+'auth-email-ip').
        // Didefinisikan untuk dipakai endpoint lain yang butuh batas global IP.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Diagnosis: 10 sesi/mnt per authenticated user.
        // auth:sanctum tercantum EKSPLISIT sebelum throttle:diagnosis di
        // route-level, jadi user sanctum sudah terautentikasi saat limiter
        // dieksekusi. Ambil user dari guard sanctum secara eksplisit untuk
        // bucket rate limit terpisah per user ID.
        RateLimiter::for('diagnosis', function (Request $request) {
            $userId = $request->user('sanctum')?->id;

            if (! $userId) {
                return Limit::perMinute(0);
            }

            return Limit::perMinute(10)->by('user_diagnosis:'.$userId);
        });
    }
}

<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Mengarahkan Laravel untuk membaca file tampilan dari folder frontend/views
        View::addLocation(base_path('../frontend/views'));

        // Batasi brute force: per kombinasi IP+akun, plus batas per IP.
        RateLimiter::for('login', function (Request $request) {
            $account = Str::lower((string) $request->input('login'));

            return [
                Limit::perMinute(5)->by($request->ip() . '|' . $account),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Cegah spam registrasi dari satu IP.
        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(5)->by($request->ip());
        });

        // Resend verifikasi: maksimal 3 per jam per IP+email.
        RateLimiter::for('verify-resend', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perHour(3)->by($request->ip() . '|' . $email);
        });

        // Pengajuan seller: maksimal 3 per hari per akun.
        RateLimiter::for('seller-apply', function (Request $request) {
            return Limit::perDay(3)->by($request->user()?->id ?: $request->ip());
        });

        // Upload listing properti: maksimal 10 per hari per akun.
        RateLimiter::for('property-create', function (Request $request) {
            return Limit::perDay(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
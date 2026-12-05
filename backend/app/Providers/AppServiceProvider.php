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
        // Folder frontend/views harus menang atas resources/views (view hasil merge
        // dari remote duplikat). prependLocation menaruhnya di urutan pertama;
        // view yang hanya ada di resources/views tetap ditemukan sebagai fallback.
        View::getFinder()->prependLocation(base_path('../frontend/views'));

        // Data lonceng notifikasi (jumlah belum dibaca + 5 terbaru).
        // Dibungkus try/catch agar halaman tetap tampil walau tabel `notifications` belum dibuat.
        View::composer('partials.notification-bell', function ($view) {
            $unread = 0;
            $items  = collect();

            try {
                $user = auth()->user();
                if ($user) {
                    $unread = $user->unreadNotifications()->count();
                    $items  = $user->notifications()->limit(5)->get();
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $view->with(['bellUnread' => $unread, 'bellItems' => $items]);
        });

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

        // Keputusan admin atas pengajuan akun: batasi klik berulang.
        RateLimiter::for('account-review', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // Permintaan reset kata sandi dari halaman login: cegah spam antrean admin.
        RateLimiter::for('password-reset-request', function (Request $request) {
            $identifier = Str::lower(trim((string) $request->input('identifier')));

            return [
                Limit::perHour(3)->by($request->ip()),
                Limit::perHour(3)->by($request->ip() . '|' . $identifier),
            ];
        });

        // Langkah kedua login admin: batasi tebakan kode TOTP.
        RateLimiter::for('two-factor', function (Request $request) {
            $sessionId = $request->session()->getId();

            return [
                Limit::perMinute(5)->by($sessionId),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Aksi staf (admin/agent) yang mengubah data: cegah klik berulang & scraping cepat.
        RateLimiter::for('staff-action', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        // Pengajuan seller: maksimal 3 per hari per akun.
        RateLimiter::for('seller-apply', function (Request $request) {
            return Limit::perDay(3)->by($request->user()?->id ?: $request->ip());
        });

        // Penawaran: maksimal 10 per jam per akun.
        RateLimiter::for('offer-create', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });

        // Upload listing properti: maksimal 10 per hari per akun.
        RateLimiter::for('property-create', function (Request $request) {
            return Limit::perDay(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
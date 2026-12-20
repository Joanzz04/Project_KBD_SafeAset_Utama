<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SanitizeInput;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->authenticateSessions();
        // Aktifkan sanitasi otomatis di semua request web
        $middleware->web(append: [
            SanitizeInput::class,
            SecurityHeaders::class,
            EnsureActiveAccount::class,
            EnsurePasswordChange::class,
        ]);

        // Daftarkan alias middleware untuk cek Role (Agent / Admin)
        $middleware->alias([
            'role' => EnsureRole::class,
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'nik', 'bank_account_number']);
        // Saat production (APP_DEBUG=false), jangan bocorkan stack trace,
        // query SQL, atau path file kepada pengguna. Log detail ke server,
        // tampilkan pesan umum saja.
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (config('app.debug')) {
                return null; // biarkan Laravel menampilkan detail saat development
            }

            // Jika ini HTTP exception dengan status code spesifik, biarkan
            // response bawaan Laravel (misal 403, 404, 419 CSRF).
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return null;
            }

            // Exception lain (500): log detail, balas pesan umum.
            \Illuminate\Support\Facades\Log::error('Exception tak terduaga: ' . $e->getMessage(), [
                'class' => get_class($e),
                'trace' => $e->getTraceAsString(),
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_id' => auth()->id(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Terjadi kesalahan sistem. Silakan coba lagi nanti.',
                ], 500);
            }

            return response('Terjadi kesalahan sistem. Silakan coba lagi nanti.', 500);
        });
    })->create();

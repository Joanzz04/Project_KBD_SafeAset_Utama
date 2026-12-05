<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Batasi akses hanya untuk user dengan role ADMIN berstatus ACTIVE
     * yang sudah melewati verifikasi dua langkah (TOTP).
     * Dipasang sebagai alias `admin` pada grup route, setelah middleware `auth`.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->isAdmin(),
            403,
            'Akses ditolak. Halaman ini hanya untuk Admin.'
        );

        // Sesi admin tanpa penanda 2FA (mis. sesi lama sebelum fitur ini aktif)
        // diputus, supaya tidak ada jalur masuk admin yang melewati TOTP.
        if ((int) $request->session()->get('2fa.verified') !== (int) $request->user()->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('auth.form')
                ->withErrors(['login' => 'Sesi admin berakhir. Silakan masuk ulang dan masukkan kode verifikasi.']);
        }

        return $next($request);
    }
}

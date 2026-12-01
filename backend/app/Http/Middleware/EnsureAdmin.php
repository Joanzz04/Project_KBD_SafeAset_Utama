<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Batasi akses hanya untuk user dengan role ADMIN berstatus ACTIVE.
     * Dipasang sebagai alias `admin` pada grup route, setelah middleware `auth`.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->isAdmin(),
            403,
            'Akses ditolak. Halaman ini hanya untuk Admin.'
        );

        return $next($request);
    }
}

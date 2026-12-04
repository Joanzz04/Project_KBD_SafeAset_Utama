<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('auth.form');
        }

        if ($user->status !== 'ACTIVE') {
            abort(403, 'Akun tidak aktif.');
        }

        if (! $user->hasAnyRole($roles)) {
            Log::warning('Akses role ditolak', [
                'user_id' => $user->id,
                'required' => $roles,
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
            ]);
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}

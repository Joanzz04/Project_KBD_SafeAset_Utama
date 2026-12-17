<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeInput
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Sanitasi semua input string: trim spasi berlebih dan hapus null byte
        // untuk mencegah inyeeksi karakter kontrol lewat parameter request.
        $request->merge($this->sanitize($request->all()));

        return $next($request);
    }

    /**
     * Sanitasi array input secara rekursif.
     */
    private function sanitize(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[$key] = $this->sanitize($value);
            } elseif (is_string($value)) {
                $result[$key] = str_replace("\0", '', trim($value));
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}

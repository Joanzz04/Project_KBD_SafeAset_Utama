<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Penulis audit trail terpusat.
 *
 * Aturan:
 * - Audit log tidak boleh memuat PII mentah (email, telepon, NIK, rekening).
 *   Nilai disamarkan sebelum disimpan.
 * - Kegagalan menulis audit tidak boleh menggagalkan aksi utama.
 */
class AuditLogger
{
    public function log(
        string $action,
        ?int $transactionId = null,
        ?int $actorId = null,
        ?string $actorRole = null,
        mixed $oldValue = null,
        mixed $newValue = null,
        ?string $ipAddress = null
    ): void {
        try {
            $user = Auth::user();

            if (! $user && $actorId) {
                $user = User::find($actorId);
            }

            // Aksi GUEST (mis. login username tidak dikenal) tidak boleh
            // menempel ke user yang kebetulan masih punya sesi.
            $actorId = $actorRole === 'GUEST' ? null : ($actorId ?? $user?->id);

            AuditLog::create([
                'transaction_id' => $transactionId,
                'actor_id'       => $actorId,
                'actor_role'     => $actorRole ?? $this->roleOf($user),
                'action_name'    => $action,
                'old_value'      => $this->encode($oldValue),
                'new_value'      => $this->encode($newValue),
                'ip_address'     => $ipAddress ?? request()->ip(),
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Audit log gagal ditulis', [
                'action' => $action,
                'error'  => $e->getMessage(),
            ]);
        }
    }

    private function roleOf(?object $user): string
    {
        if (! $user) {
            return 'GUEST';
        }

        // Satu user bisa punya beberapa role (mis. ADMIN + SELLER).
        // Audit harus mencatat role dengan hak tertinggi, bukan role pertama
        // yang kebetulan dikembalikan query.
        $roles = $user->roles()
            ->wherePivot('status', 'ACTIVE')
            ->pluck('role_name')
            ->all();

        $priority = [
            'ADMIN'  => 0,
            'AGENT'  => 1,
            'SELLER' => 2,
            'BUYER'  => 3,
        ];

        usort($roles, function (string $a, string $b) use ($priority): int {
            return ($priority[$a] ?? 99) <=> ($priority[$b] ?? 99);
        });

        return $roles[0] ?? 'USER';
    }

    private function encode(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = json_last_error() === JSON_ERROR_NONE ? $decoded : ['value' => $value];
        }

        return json_encode(
            $this->redact($value),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    private function redact(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $result = [];

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $result[$key] = $this->redact($item);
                continue;
            }

            $name = strtolower((string) $key);

            if (preg_match('/(password|passwd|token|secret|otp|pin)/', $name)) {
                $result[$key] = '[REDACTED]';
                continue;
            }

            if (is_string($item) && preg_match('/email/', $name)) {
                $result[$key] = $this->maskEmail($item);
                continue;
            }

            if (is_string($item) && preg_match('/(phone|telp|telepon|whatsapp|hp)/', $name)) {
                $result[$key] = $this->maskDigits($item);
                continue;
            }

            if (is_string($item) && preg_match('/(nik|ktp|rekening|account|card|va_number|iban)/', $name)) {
                $result[$key] = $this->maskDigits($item);
                continue;
            }

            $result[$key] = $item;
        }

        return $result;
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, 1) . '***@' . $domain;
    }

    private function maskDigits(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        if (strlen($digits) <= 4) {
            return '***';
        }

        return '***' . substr($digits, -4);
    }
}

<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/**
 * TOTP (RFC 6238) untuk 2FA admin, tanpa tabel/kolom baru.
 *
 * Skema DB tidak bisa diubah (akun aplikasi hanya punya DML), jadi rahasia
 * TOTP tidak disimpan di kolom baru melainkan diturunkan secara deterministik
 * dari APP_KEY + id user + nomor generasi:
 *
 *   secret = base32( HMAC-SHA256(APP_KEY, "safeaset:totp:{id}:{generasi}") )
 *
 * Status pendaftaran dibaca dari transaction_logs (append-only):
 * - ADMIN_2FA_ENROLLED  -> admin sudah memindai/memasukkan kunci
 * - ADMIN_2FA_RESET     -> pendaftaran dibatalkan, generasi naik (kunci lama mati)
 *
 * Konsekuensi yang harus disadari: siapa pun yang memegang APP_KEY bisa
 * menghitung kunci TOTP. Itu batas kepercayaan yang sama dengan kunci enkripsi
 * kolom sensitif, jadi tidak menambah permukaan serangan baru.
 */
class TotpService
{
    public const ACTION_ENROLLED = 'ADMIN_2FA_ENROLLED';
    public const ACTION_RESET = 'ADMIN_2FA_RESET';
    public const ACTION_VERIFIED = 'ADMIN_2FA_VERIFIED';
    public const ACTION_FAILED = 'ADMIN_2FA_FAILED';
    public const ACTION_CHALLENGE = 'ADMIN_2FA_CHALLENGE';
    public const ACTION_RECOVERY_USED = 'ADMIN_2FA_RECOVERY_USED';

    private const PERIOD = 30;
    private const DIGITS = 6;
    private const RECOVERY_COUNT = 8;
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Nomor generasi = berapa kali 2FA direset. Naik = kunci lama tidak berlaku. */
    public function generation(User $user): int
    {
        return AuditLog::where('action_name', self::ACTION_RESET)
            ->where('actor_id', $user->id)
            ->count();
    }

    public function isEnrolled(User $user): bool
    {
        $last = AuditLog::whereIn('action_name', [self::ACTION_ENROLLED, self::ACTION_RESET])
            ->where('actor_id', $user->id)
            ->orderByDesc('id')
            ->value('action_name');

        return $last === self::ACTION_ENROLLED;
    }

    public function secret(User $user): string
    {
        $material = hash_hmac(
            'sha256',
            'safeaset:totp:'.$user->id.':'.$this->generation($user),
            (string) config('app.key'),
            true
        );

        return $this->base32Encode(substr($material, 0, 20));
    }

    public function otpauthUri(User $user, string $secret): string
    {
        $issuer = rawurlencode((string) config('app.name', 'SafeAsset'));
        $account = rawurlencode($user->username);

        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $issuer,
            $account,
            $secret,
            $issuer,
            self::DIGITS,
            self::PERIOD
        );
    }

    public function currentStep(): int
    {
        return intdiv(time(), self::PERIOD);
    }

    /** Verifikasi kode 6 digit, toleran satu langkah waktu (30 detik) ke belakang/maju. */
    public function verifyCode(string $code, string $secret, int $window = 1): ?int
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($code) !== self::DIGITS) {
            return null;
        }

        $step = $this->currentStep();

        for ($offset = -$window; $offset <= $window; $offset++) {
            $candidate = $this->codeForStep($secret, $step + $offset);

            if (hash_equals($candidate, $code)) {
                return $step + $offset;
            }
        }

        return null;
    }

    /** @return array<int, string> kode pemulihan berformat XXXX-XXXX */
    public function recoveryCodes(User $user): array
    {
        $generation = $this->generation($user);
        $codes = [];

        for ($i = 0; $i < self::RECOVERY_COUNT; $i++) {
            $raw = strtoupper(substr(hash_hmac(
                'sha256',
                'safeaset:recovery:'.$user->id.':'.$generation.':'.$i,
                (string) config('app.key')
            ), 0, 8));

            $codes[$i] = substr($raw, 0, 4).'-'.substr($raw, 4, 4);
        }

        return $codes;
    }

    /**
     * Cocokkan kode pemulihan. Mengembalikan indeks kode, atau null bila tidak cocok
     * atau sudah pernah dipakai (pemakaian dicatat sebagai event audit).
     */
    public function matchRecoveryCode(User $user, string $input): ?int
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');

        if (strlen($normalized) !== 8) {
            return null;
        }

        foreach ($this->recoveryCodes($user) as $index => $code) {
            if (! hash_equals(str_replace('-', '', $code), $normalized)) {
                continue;
            }

            $alreadyUsed = AuditLog::where('action_name', self::ACTION_RECOVERY_USED)
                ->where('actor_id', $user->id)
                ->get(['new_value'])
                ->contains(function (AuditLog $log) use ($index): bool {
                    $payload = json_decode((string) $log->new_value, true);

                    return is_array($payload) && (int) ($payload['code_index'] ?? -1) === $index;
                });

            return $alreadyUsed ? null : $index;
        }

        return null;
    }

    private function codeForStep(string $secret, int $step): string
    {
        $key = $this->base32Decode($secret);
        $binary = pack('N*', 0, $step);
        $hash = hash_hmac('sha1', $binary, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $value, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        $output = '';

        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        foreach (str_split($bits, 5) as $chunk) {
            $output .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $output;
    }

    private function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[^A-Z2-7]/', '', $encoded) ?? '');
        $bits = '';

        foreach (str_split($encoded) as $char) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        $output = '';

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}

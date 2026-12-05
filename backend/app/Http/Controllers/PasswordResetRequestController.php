<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PasswordResetRequestController extends Controller
{
    public const ACTION_REQUESTED = 'PASSWORD_RESET_REQUESTED';

    /**
     * Permintaan reset kata sandi dari halaman login (publik).
     * Disimpan sebagai event di transaction_logs (append-only): tidak perlu tabel
     * baru, dan tidak ada UPDATE/DELETE yang bisa menghapus jejak permintaan.
     * Respons selalu seragam agar tidak membocorkan apakah akun terdaftar.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:255',
            'note'       => 'nullable|string|max:255',
        ]);

        $identifier = trim($data['identifier']);
        $identifierHash = hash('sha256', strtolower($identifier));

        $user = User::where('username', $identifier)
            ->orWhere('email_hash', $identifierHash)
            ->first();

        $genericMessage = 'Permintaan diteruskan ke admin. Jika akun Anda terdaftar dan aktif, admin akan menindaklanjuti.';

        if (! $user || $user->status !== 'ACTIVE') {
            // Catat percobaan tanpa menyimpan identifier mentah (PII).
            $this->audit('PASSWORD_RESET_REQUEST_IGNORED', [
                'reason'          => ! $user ? 'unknown_identifier' : 'inactive_account',
                'identifier_hash' => substr($identifierHash, 0, 16),
            ], $request->ip());

            return back()->with('reset_request_status', $genericMessage);
        }

        $created = DB::transaction(function () use ($user, $data, $request) {
            // Kunci baris user: dua permintaan bersamaan tidak boleh dobel.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            $alreadyPending = DB::table('transaction_logs as r')
                ->where('r.action_name', self::ACTION_REQUESTED)
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(r.new_value, '$.user_id')) = ?", [(string) $user->id])
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('transaction_logs as d')
                        ->whereIn('d.action_name', ['PASSWORD_RESET_APPROVED', 'PASSWORD_RESET_REJECTED'])
                        ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(d.new_value, '$.request_id')) = CAST(r.id AS CHAR)");
                })
                ->exists();

            if ($alreadyPending) {
                return false;
            }

            $this->audit(self::ACTION_REQUESTED, [
                'user_id'      => $user->id,
                'username'     => $user->username,
                'request_note' => $data['note'] ?? null,
                'requested_ip' => $request->ip(),
            ], $request->ip());

            return true;
        });

        if ($created) {
            Log::info('password_reset.requested', [
                'user_id' => $user->id,
                'ip'      => $request->ip(),
            ]);
        }

        return back()->with('reset_request_status', $genericMessage);
    }

    private function audit(string $action, array $newValue, ?string $ip): void
    {
        AuditLog::create([
            'transaction_id' => null,
            'actor_id'       => null,
            'actor_role'     => 'GUEST',
            'action_name'    => $action,
            'old_value'      => null,
            'new_value'      => json_encode($newValue),
            'ip_address'     => $ip,
            'created_at'     => now(),
        ]);
    }
}

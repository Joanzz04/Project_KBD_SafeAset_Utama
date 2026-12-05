<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan akun: registrasi tidak lagi aktif otomatis.
 * User dibuat dengan status PENDING_EMAIL dan baris user_roles berstatus PENDING.
 * Admin yang memutuskan: setujui (ACTIVE) atau tolak (REVOKED).
 */
class AdminAccountRequestController extends Controller
{
    private const TABS = [
        'ALL'      => 'Semua',
        'PENDING'  => 'Menunggu',
        'APPROVED' => 'Disetujui',
        'REJECTED' => 'Ditolak',
    ];

    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $tab = (string) $request->query('tab', 'PENDING');
        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'PENDING';
        }

        $query = User::query()
            ->select('users.*', 'user_roles.status as role_status', 'roles.role_name')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->orderByDesc('users.id');

        match ($tab) {
            'PENDING'  => $query->where('user_roles.status', 'PENDING'),
            'APPROVED' => $query->where('user_roles.status', 'ACTIVE'),
            'REJECTED' => $query->where('user_roles.status', 'REVOKED'),
            default    => null,
        };

        $requests = $query->paginate(20)->withQueryString();

        $requests->getCollection()->transform(function (User $user) {
            $user->setAttribute('safe_email', $this->safeAttribute($user, 'email'));
            $user->setAttribute('safe_phone', $this->safeAttribute($user, 'phone'));

            return $user;
        });

        $counts = [
            'ALL'      => DB::table('user_roles')->count(),
            'PENDING'  => DB::table('user_roles')->where('status', 'PENDING')->count(),
            'APPROVED' => DB::table('user_roles')->where('status', 'ACTIVE')->count(),
            'REJECTED' => DB::table('user_roles')->where('status', 'REVOKED')->count(),
        ];

        return view('admin.account-requests.index', [
            'requests' => $requests,
            'counts'   => $counts,
            'tabs'     => self::TABS,
            'tab'      => $tab,
        ]);
    }

    public function approve(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $result = DB::transaction(function () use ($request, $user) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $roleRow = DB::table('user_roles')
                ->where('user_id', $target->id)
                ->lockForUpdate()
                ->first();

            if (! $roleRow || $roleRow->status !== 'PENDING') {
                return ['status' => 'not_pending'];
            }

            $previousStatus = $target->status;

            $target->update([
                'status'                => 'ACTIVE',
                'failed_login_attempts' => 0,
                'lockout_until'         => null,
            ]);

            DB::table('user_roles')
                ->where('id', $roleRow->id)
                ->update(['status' => 'ACTIVE']);

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $request->user()->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => 'ACCOUNT_APPROVED',
                'old_value'      => json_encode([
                    'user_id'     => $target->id,
                    'status'      => $previousStatus,
                    'role_status' => 'PENDING',
                ]),
                'new_value'      => json_encode([
                    'user_id'     => $target->id,
                    'username'    => $target->username,
                    'status'      => 'ACTIVE',
                    'role_status' => 'ACTIVE',
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return ['status' => 'ok', 'username' => $target->username];
        });

        if ($result['status'] !== 'ok') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        return back()->with('success', "Akun {$result['username']} disetujui dan sudah bisa login.");
    }

    public function reject(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'note.required' => 'Alasan penolakan wajib diisi.',
            'note.min'      => 'Alasan penolakan minimal 5 karakter.',
            'note.max'      => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $result = DB::transaction(function () use ($request, $user, $validated) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $roleRow = DB::table('user_roles')
                ->where('user_id', $target->id)
                ->lockForUpdate()
                ->first();

            if (! $roleRow || $roleRow->status !== 'PENDING') {
                return ['status' => 'not_pending'];
            }

            DB::table('user_roles')
                ->where('id', $roleRow->id)
                ->update(['status' => 'REVOKED']);

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $request->user()->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => 'ACCOUNT_REJECTED',
                'old_value'      => json_encode([
                    'user_id'     => $target->id,
                    'status'      => $target->status,
                    'role_status' => 'PENDING',
                ]),
                'new_value'      => json_encode([
                    'user_id'     => $target->id,
                    'username'    => $target->username,
                    'status'      => $target->status,
                    'role_status' => 'REVOKED',
                    'reason'      => $validated['note'],
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return ['status' => 'ok', 'username' => $target->username];
        });

        if ($result['status'] !== 'ok') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        return back()->with('success', "Pengajuan akun {$result['username']} ditolak.");
    }

    private function safeAttribute(User $user, string $attribute): string
    {
        try {
            $value = $user->{$attribute};

            return is_string($value) && $value !== '' ? $value : '-';
        } catch (DecryptException) {
            return '[tidak dapat didekripsi]';
        }
    }
}

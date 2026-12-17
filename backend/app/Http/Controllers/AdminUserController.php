<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Services\AgentAccountService;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    private const ROLES = ['ADMIN', 'AGENT', 'SELLER', 'BUYER'];

    private const STATUSES = ['ACTIVE', 'PENDING_EMAIL', 'SUSPENDED'];

    public function index(Request $request, AgentAccountService $agentService)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $filters = $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'role'   => ['nullable', 'string', 'in:' . implode(',', self::ROLES)],
            'status' => ['nullable', 'string', 'in:' . implode(',', self::STATUSES)],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $role   = $filters['role'] ?? null;
        $status = $filters['status'] ?? null;

        $query = User::with(['roles' => fn ($q) => $q->orderBy('role_name')]);

        if ($search !== '') {
            $emailHash = hash('sha256', strtolower($search));

            $query->where(function ($q) use ($search, $emailHash) {
                $q->where('username', 'LIKE', '%' . $search . '%')
                    ->orWhere('email_hash', $emailHash);

                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($role) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('role_name', $role)
                    ->where('user_roles.status', 'ACTIVE');
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $users = $query->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Siapkan nilai email & phone yang aman jika ada baris lama gagal didekripsi
        $users->getCollection()->transform(function (User $user) {
            $user->setAttribute('safe_email', $this->safeAttribute($user, 'email'));
            $user->setAttribute('safe_phone', $this->safeAttribute($user, 'phone'));
            $user->setAttribute(
                'is_locked',
                $user->lockout_until !== null && Carbon::parse($user->lockout_until)->isFuture()
            );

            return $user;
        });

        $stats = [
            'total'     => User::count(),
            'active'    => User::where('status', 'ACTIVE')->count(),
            'suspended' => User::where('status', 'SUSPENDED')->count(),
            'locked'    => User::whereNotNull('lockout_until')
                ->where('lockout_until', '>', now())
                ->count(),
        ];

        $roleCounts = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.status', 'ACTIVE')
            ->select('roles.role_name', DB::raw('COUNT(*) as total'))
            ->groupBy('roles.role_name')
            ->pluck('total', 'role_name');

        $agentIds = $users->getCollection()
            ->filter(fn (User $u) => $u->roles->contains(
                fn ($r) => $r->role_name === 'AGENT' && ($r->pivot->status ?? 'ACTIVE') === 'ACTIVE'
            ))
            ->pluck('id')
            ->all();

        $agentWorkloads = $agentService->workloadsFor($agentIds);
        $replacementAgents = $agentService->activeAgents();

        return view('admin.users.index', [
            'users'             => $users,
            'stats'             => $stats,
            'roleCounts'        => $roleCounts,
            'roles'             => self::ROLES,
            'statuses'          => self::STATUSES,
            'agentWorkloads'    => $agentWorkloads,
            'replacementAgents' => $replacementAgents,
            'filters'           => [
                'q'      => $search,
                'role'   => $role,
                'status' => $status,
            ],
        ]);
    }


/**
 * Menampilkan akun aktif yang tidak digunakan selama minimal 3 bulan.
 */
public function inactiveIndex(Request $request)
{
    abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

    $cutoff = now()->subMonths(3);

    $users = User::where('status', 'ACTIVE')
        ->whereDoesntHave('roles', function ($q) {
            $q->where('role_name', 'ADMIN')
                ->where('user_roles.status', 'ACTIVE');
        })
        ->where(function ($q) use ($cutoff) {
            $q->where('last_login_at', '<=', $cutoff)
                ->orWhere(function ($q) use ($cutoff) {
                    $q->whereNull('last_login_at')
                        ->where('created_at', '<=', $cutoff);
                });
        })
        ->with('roles')
        ->orderBy('last_login_at')
        ->paginate(20);

    return view('admin.inactive-users.index', compact('users', 'cutoff'));
}

    /**
     * Menonaktifkan akun yang memenuhi syarat tidak aktif.
     */
    public function deactivateInactive(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $result = DB::transaction(function () use ($request, $user) {
            $target = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cutoff = now()->subMonths(3);

            $isAdmin = $target->roles()
                ->where('role_name', 'ADMIN')
                ->wherePivot('status', 'ACTIVE')
                ->exists();

            $isInactive = $target->status === 'ACTIVE'
                && ! $isAdmin
                && (
                    ($target->last_login_at !== null
                        && Carbon::parse($target->last_login_at)->lte($cutoff))
                    || ($target->last_login_at === null
                        && $target->created_at !== null
                        && Carbon::parse($target->created_at)->lte($cutoff))
                );

            if (! $isInactive) {
                return false;
            }

            $oldStatus = $target->status;

            $target->update([
                'status' => 'SUSPENDED',
            ]);

            // Putuskan sesi aktif pengguna jika session menggunakan database.
            $revokedSessions = 0;

            if (config('session.driver') === 'database') {
                $revokedSessions = DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->id)
                    ->delete();
            }

            AuditLog::create([
                'transaction_id' => null,
                'actor_id' => $request->user()->id,
                'actor_role' => 'ADMIN',
                'action_name' => 'INACTIVE_ACCOUNT_SUSPENDED',
                'old_value' => json_encode([
                    'user_id' => $target->id,
                    'status' => $oldStatus,
                    'last_login_at' => $target->last_login_at,
                ]),
                'new_value' => json_encode([
                    'user_id' => $target->id,
                    'username' => $target->username,
                    'status' => 'SUSPENDED',
                    'sessions_revoked' => $revokedSessions,
                    'reason' => 'Tidak aktif selama minimal 3 bulan.',
                ]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $result) {
            return back()->with(
                'error',
                'Akun tidak memenuhi syarat penonaktifan atau sudah tidak aktif.'
            );
        }

        Log::info('inactive_account.suspended', [
            'target_user_id' => $user->id,
            'admin_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return back()->with(
            'success',
            "Akun {$user->username} berhasil dinonaktifkan."
        );
    }


    public function revokeSeller(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $request->merge(['revoke_user_id' => $user->id]);

        $validated = $request->validate([
            'reason'              => ['required', 'string', 'min:10', 'max:500'],
            'deactivate_listings' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Alasan pencabutan role penjual wajib diisi.',
            'reason.min'      => 'Alasan pencabutan minimal 10 karakter.',
            'reason.max'      => 'Alasan pencabutan maksimal 500 karakter.',
        ]);

        $deactivateListings = $request->boolean('deactivate_listings');

        $result = DB::transaction(function () use ($request, $user, $validated, $deactivateListings) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $sellerRoleId = Role::where('role_name', 'SELLER')->value('id');
            if (! $sellerRoleId) {
                return ['status' => 'no_role'];
            }

            $activeSellerRole = DB::table('user_roles')
                ->where('user_id', $target->id)
                ->where('role_id', $sellerRoleId)
                ->where('status', 'ACTIVE')
                ->first();

            if (! $activeSellerRole) {
                return ['status' => 'not_seller'];
            }

            DB::table('user_roles')
                ->where('id', $activeSellerRole->id)
                ->update(['status' => 'REVOKED']);

            $removedListings = 0;
            if ($deactivateListings) {
                $removedListings = Property::where('seller_id', $target->id)
                    ->whereIn('status', ['PENDING_REVIEW', 'AVAILABLE'])
                    ->update(['status' => 'REMOVED']);
            }

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $request->user()->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => 'SELLER_ROLE_REVOKED',
                'old_value'      => json_encode([
                    'target_user_id' => $target->id,
                    'role'           => 'SELLER',
                    'role_status'    => 'ACTIVE',
                ]),
                'new_value'      => json_encode([
                    'target_user_id'          => $target->id,
                    'target_username'         => $target->username,
                    'role'                    => 'SELLER',
                    'role_status'             => 'REVOKED',
                    'reason'                  => $validated['reason'],
                    'removed_listings_count'  => $removedListings,
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return [
                'status'           => 'ok',
                'removed_listings' => $removedListings,
            ];
        });

        if ($result['status'] !== 'ok') {
            $message = $result['status'] === 'no_role'
                ? 'Role SELLER belum tersedia di tabel roles.'
                : "Pengguna {$user->username} saat ini tidak memiliki role SELLER aktif.";

            return back()->with('error', $message);
        }

        Log::info('seller_role.revoked', [
            'target_user_id'   => $user->id,
            'admin_id'         => $request->user()->id,
            'reason'           => $validated['reason'],
            'removed_listings' => $result['removed_listings'],
            'ip'               => $request->ip(),
        ]);

        app(\App\Services\Notifier::class)->sellerRevoked($user, $validated['reason'], $result['removed_listings']);

        $successMessage = "Role Penjual (Seller) untuk akun {$user->username} berhasil dicabut.";
        if ($result['removed_listings'] > 0) {
            $successMessage .= " {$result['removed_listings']} listing properti aktif/menunggu review juga dinonaktifkan.";
        }

        return back()->with('success', $successMessage);
    }

    /**
     * Reset kata sandi manual oleh admin: sistem membuat sandi sementara,
     * ditampilkan sekali ke admin, dan pengguna wajib menggantinya saat login.
     * Admin tidak pernah memilih kata sandi akhir pengguna.
     */
    public function resetPassword(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Untuk akun Anda sendiri, gunakan menu Ubah Kata Sandi.');
        }

        $tempPassword = Str::password(12, symbols: true);

        $result = DB::transaction(function () use ($request, $user, $tempPassword) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($target->status !== 'ACTIVE') {
                return ['status' => 'not_active'];
            }

            $target->update([
                'password_hash'         => Hash::make($tempPassword),
                'must_change_password'  => true,
                'failed_login_attempts' => 0,
                'lockout_until'         => null,
            ]);

            // Putuskan sesi aktif pengguna: sandi lama tidak boleh tetap berjalan.
            $revokedSessions = 0;
            if (config('session.driver') === 'database') {
                $revokedSessions = DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->id)
                    ->delete();
            }

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $request->user()->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => 'PASSWORD_RESET_BY_ADMIN',
                'old_value'      => json_encode([
                    'user_id'              => $target->id,
                    'must_change_password' => false,
                ]),
                'new_value'      => json_encode([
                    'user_id'              => $target->id,
                    'username'             => $target->username,
                    'must_change_password' => true,
                    'sessions_revoked'     => $revokedSessions,
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return [
                'status'   => 'ok',
                'username' => $target->username,
                'sessions' => $revokedSessions,
            ];
        });

        if ($result['status'] !== 'ok') {
            return back()->with('error', 'Kata sandi hanya bisa direset untuk akun berstatus Aktif.');
        }

        Log::info('password.reset_by_admin', [
            'target_user_id'  => $user->id,
            'admin_id'        => $request->user()->id,
            'sessions_revoked' => $result['sessions'],
            'ip'              => $request->ip(),
        ]);

        return back()
            ->with('success', "Kata sandi {$result['username']} direset. Sampaikan sandi sementara ke pengguna; ia wajib menggantinya saat login.")
            ->with('temp_password', $tempPassword)
            ->with('temp_password_username', $result['username']);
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

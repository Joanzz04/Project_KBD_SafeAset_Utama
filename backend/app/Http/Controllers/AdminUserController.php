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
use Illuminate\Support\Facades\Log;

class AdminUserController extends Controller
{
    private const ROLES = ['BUYER', 'SELLER', 'AGENT', 'ADMIN'];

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

<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan penghapusan/penonaktifan akun Agent serta pengalihan tugas aktifnya.
 *
 * Menjaga aturan integritas skema database SafeAset:
 * - Jika agent belum memiliki jejak di transaction_logs atau transactions (maupun relasi
 *   restriktif lain), akun dihapus permanen dari tabel users.
 * - Jika agent sudah memiliki riwayat audit log atau transaksi (ON DELETE RESTRICT),
 *   akun dinonaktifkan permanen (status SUSPENDED + role REVOKED + sesi dihapus)
 *   agar jejak audit dan histori transaksi tetap utuh.
 */
class AgentAccountService
{
    public const ACTIVE_LISTING_STATUSES = ['PENDING_REVIEW', 'AVAILABLE', 'RESERVED'];

    public const ACTIVE_TRANSACTION_STATUSES = [
        'AWAITING_ESCROW',
        'ESCROW_FUNDED',
        'IN_VERIFICATION',
        'DISPUTED',
    ];

    public function __construct(private readonly Notifier $notifier)
    {
    }

    /** Daftar agent aktif yang tersedia untuk pengalihan tugas. */
    public function activeAgents(): Collection
    {
        return User::withActiveRole('AGENT')
            ->orderBy('username')
            ->get(['id', 'username']);
    }

    /**
     * Hitung beban tugas aktif (listing dan transaksi) untuk sekumpulan agent ID.
     *
     * @param  array<int>  $agentIds
     * @return array{listings: array<int, int>, transactions: array<int, int>}
     */
    public function workloadsFor(array $agentIds): array
    {
        $ids = array_values(array_unique(array_filter($agentIds, fn ($id) => (int) $id > 0)));
        if ($ids === []) {
            return ['listings' => [], 'transactions' => []];
        }

        $listings = Schema::hasTable('properties')
            ? Property::whereIn('agent_id', $ids)
                ->whereIn('status', self::ACTIVE_LISTING_STATUSES)
                ->select('agent_id', DB::raw('COUNT(*) as total'))
                ->groupBy('agent_id')
                ->pluck('total', 'agent_id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $transactions = Schema::hasTable('transactions')
            ? DB::table('transactions')
                ->whereIn('agent_id', $ids)
                ->whereIn('status', self::ACTIVE_TRANSACTION_STATUSES)
                ->select('agent_id', DB::raw('COUNT(*) as total'))
                ->groupBy('agent_id')
                ->pluck('total', 'agent_id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        return [
            'listings'     => $listings,
            'transactions' => $transactions,
        ];
    }

    /**
     * Hapus atau nonaktifkan permanen akun Agent, serta alihkan tugas aktif jika ada.
     *
     * @return array<string, mixed>
     */
    public function removeAgent(
        User $actor,
        User $targetUser,
        string $reason,
        ?int $replacementAgentId,
        string $ipAddress
    ): array {
        $result = DB::transaction(function () use ($actor, $targetUser, $reason, $replacementAgentId, $ipAddress): array {
            $target = User::whereKey($targetUser->id)->lockForUpdate()->first();
            if (! $target) {
                return ['status' => 'not_found'];
            }

            if ((int) $target->id === (int) $actor->id) {
                return ['status' => 'self'];
            }

            if ($target->isAdmin()) {
                return ['status' => 'not_agent'];
            }

            $agentRoleId = Role::where('role_name', 'AGENT')->value('id');
            if (! $agentRoleId) {
                return ['status' => 'no_role'];
            }

            $agentRoleRow = DB::table('user_roles')
                ->where('user_id', $target->id)
                ->where('role_id', $agentRoleId)
                ->lockForUpdate()
                ->first();

            if (! $agentRoleRow) {
                return ['status' => 'not_agent'];
            }

            if ($agentRoleRow->status !== 'ACTIVE') {
                return ['status' => 'already_removed', 'username' => $target->username];
            }

            $activeListings = Schema::hasTable('properties')
                ? Property::where('agent_id', $target->id)
                    ->whereIn('status', self::ACTIVE_LISTING_STATUSES)
                    ->lockForUpdate()
                    ->get(['id'])
                : collect();

            $activeTransactions = Schema::hasTable('transactions')
                ? DB::table('transactions')
                    ->where('agent_id', $target->id)
                    ->whereIn('status', self::ACTIVE_TRANSACTION_STATUSES)
                    ->lockForUpdate()
                    ->get(['id', 'buyer_id', 'seller_id'])
                : collect();

            $activeListingCount = $activeListings->count();
            $activeTransactionCount = $activeTransactions->count();
            $replacement = null;

            if ($activeListingCount > 0 || $activeTransactionCount > 0) {
                if (! $replacementAgentId) {
                    $hasOtherAgent = User::withActiveRole('AGENT')
                        ->whereKeyNot($target->id)
                        ->exists();

                    return [
                        'status'              => $hasOtherAgent ? 'replacement_required' : 'no_replacement_available',
                        'active_listings'     => $activeListingCount,
                        'active_transactions' => $activeTransactionCount,
                    ];
                }

                if ($replacementAgentId === (int) $target->id) {
                    return ['status' => 'invalid_replacement'];
                }

                $replacement = User::withActiveRole('AGENT')
                    ->whereKey($replacementAgentId)
                    ->lockForUpdate()
                    ->first();

                if (! $replacement) {
                    return ['status' => 'invalid_replacement'];
                }

                foreach ($activeTransactions as $trx) {
                    if ((int) $trx->buyer_id === (int) $replacement->id || (int) $trx->seller_id === (int) $replacement->id) {
                        return ['status' => 'replacement_conflict'];
                    }
                }

                if ($activeListingCount > 0) {
                    Property::whereIn('id', $activeListings->pluck('id'))
                        ->update(['agent_id' => $replacement->id]);
                }

                if ($activeTransactionCount > 0) {
                    DB::table('transactions')
                        ->whereIn('id', $activeTransactions->pluck('id'))
                        ->update([
                            'agent_id'   => $replacement->id,
                            'updated_at' => now(),
                        ]);
                }
            }

            $targetSnapshot = [
                'id'       => $target->id,
                'username' => $target->username,
                'status'   => $target->status,
            ];

            $canHardDelete = ! $this->hasHistoricalReferences($target->id);

            $this->purgeEphemeralUserData($target->id);

            if ($canHardDelete) {
                if (Schema::hasTable('properties')) {
                    Property::where('agent_id', $target->id)->update(['agent_id' => null]);
                }

                DB::table('user_roles')->where('user_id', $target->id)->delete();
                $target->delete();
                $mode = 'DELETED';
            } else {
                DB::table('user_roles')
                    ->where('id', $agentRoleRow->id)
                    ->update(['status' => 'REVOKED']);

                $target->update([
                    'status'               => 'SUSPENDED',
                    'must_change_password' => false,
                ]);
                $mode = 'DEACTIVATED';
            }

            $newValue = [
                'target_user_id'          => $targetSnapshot['id'],
                'target_username'         => $targetSnapshot['username'],
                'mode'                    => $mode,
                'role'                    => 'AGENT',
                'role_status'             => $mode === 'DELETED' ? 'DELETED' : 'REVOKED',
                'user_status'             => $mode === 'DELETED' ? 'DELETED' : 'SUSPENDED',
                'reason'                  => $reason,
                'reassigned_listings'     => $activeListingCount,
                'reassigned_transactions' => $activeTransactionCount,
            ];

            if ($replacement) {
                $newValue['replacement_agent_id'] = $replacement->id;
                $newValue['replacement_agent_username'] = $replacement->username;
            }

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $actor->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => $mode === 'DELETED' ? 'AGENT_DELETED' : 'AGENT_DEACTIVATED',
                'old_value'      => json_encode([
                    'target_user_id'  => $targetSnapshot['id'],
                    'target_username' => $targetSnapshot['username'],
                    'role'            => 'AGENT',
                    'role_status'     => 'ACTIVE',
                    'user_status'     => $targetSnapshot['status'],
                ]),
                'new_value'      => json_encode($newValue),
                'ip_address'     => $ipAddress,
                'created_at'     => now(),
            ]);

            return [
                'status'                  => 'ok',
                'mode'                    => $mode,
                'target_id'               => $targetSnapshot['id'],
                'target_username'         => $targetSnapshot['username'],
                'reassigned_listings'     => $activeListingCount,
                'reassigned_transactions' => $activeTransactionCount,
                'replacement'             => $replacement,
            ];
        });

        if ($result['status'] !== 'ok') {
            return $result;
        }

        Log::info('agent_account.removed', [
            'mode'                    => $result['mode'],
            'target_user_id'          => $result['target_id'],
            'admin_id'                => $actor->id,
            'reason'                  => $reason,
            'reassigned_listings'     => $result['reassigned_listings'],
            'reassigned_transactions' => $result['reassigned_transactions'],
            'replacement_agent_id'    => $result['replacement']?->id,
            'ip'                      => $ipAddress,
        ]);

        if ($result['replacement'] && ($result['reassigned_listings'] > 0 || $result['reassigned_transactions'] > 0)) {
            $this->notifier->agentTasksReassigned(
                $result['replacement'],
                $result['target_username'],
                $result['reassigned_listings'],
                $result['reassigned_transactions']
            );
        }

        return $result;
    }

    /**
     * Cek apakah user memiliki referensi historis/restriktif yang mencegah hard DELETE.
     */
    private function hasHistoricalReferences(int $userId): bool
    {
        if (Schema::hasTable('transaction_logs') && DB::table('transaction_logs')->where('actor_id', $userId)->exists()) {
            return true;
        }

        if (Schema::hasTable('transactions') && DB::table('transactions')
            ->where(fn ($q) => $q
                ->where('agent_id', $userId)
                ->orWhere('buyer_id', $userId)
                ->orWhere('seller_id', $userId))
            ->exists()
        ) {
            return true;
        }

        if (Schema::hasTable('properties') && (
            DB::table('properties')->where('seller_id', $userId)->exists()
            || DB::table('properties')->where('agent_id', $userId)->where('status', 'SOLD')->exists()
        )) {
            return true;
        }

        if (Schema::hasTable('offers') && DB::table('offers')->where('buyer_id', $userId)->exists()) {
            return true;
        }

        if (Schema::hasTable('seller_applications') && DB::table('seller_applications')
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhere('reviewed_by', $userId))
            ->exists()
        ) {
            return true;
        }

        if (Schema::hasTable('user_identities') && DB::table('user_identities')->where('user_id', $userId)->exists()) {
            return true;
        }

        if (Schema::hasTable('bank_accounts') && DB::table('bank_accounts')->where('user_id', $userId)->exists()) {
            return true;
        }

        return false;
    }

    /** Hapus sesi aktif, token verifikasi, dan notifikasi agar akun langsung keluar dari sistem. */
    private function purgeEphemeralUserData(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }

        if (Schema::hasTable('email_verifications')) {
            DB::table('email_verifications')->where('user_id', $userId)->delete();
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->delete();
        }
    }
}

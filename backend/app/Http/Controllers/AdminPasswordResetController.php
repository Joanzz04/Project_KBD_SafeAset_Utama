<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminPasswordResetController extends Controller
{
    private const TABS = ['PENDING', 'APPROVED', 'REJECTED', 'ALL'];

    private const EXPIRY_HOURS = 24;

    private const ACTION_REQUESTED = 'PASSWORD_RESET_REQUESTED';

    private const ACTION_APPROVED = 'PASSWORD_RESET_APPROVED';

    private const ACTION_REJECTED = 'PASSWORD_RESET_REJECTED';

    /**
     * Antrean dibaca dari transaction_logs (append-only): permintaan = event
     * PASSWORD_RESET_REQUESTED, keputusan = event APPROVED/REJECTED yang
     * menyimpan request_id. Tidak perlu tabel tambahan.
     */
    public function index(Request $request)
    {
        $tab = strtoupper((string) $request->query('tab', 'PENDING'));
        if (! in_array($tab, self::TABS, true)) {
            $tab = 'PENDING';
        }

        $items = $this->buildItems();

        $counts = [
            'PENDING'  => $items->where('status', 'PENDING')->count(),
            'APPROVED' => $items->where('status', 'APPROVED')->count(),
            'REJECTED' => $items->where('status', 'REJECTED')->count(),
            'ALL'      => $items->count(),
        ];

        $filtered = $tab === 'ALL' ? $items : $items->where('status', $tab);

        $perPage = 20;
        $page = Paginator::resolveCurrentPage();
        $requests = new LengthAwarePaginator(
            $filtered->slice(($page - 1) * $perPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('admin.password-resets.index', compact('tab', 'counts', 'requests'));
    }

    public function approve(Request $request, int $id)
    {
        $admin = $request->user();
        $tempPassword = Str::password(12, symbols: true);

        $result = DB::transaction(function () use ($id, $admin, $tempPassword, $request) {
            $row = DB::table('transaction_logs')
                ->where('id', $id)
                ->where('action_name', self::ACTION_REQUESTED)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return ['status' => 'missing'];
            }

            if ($this->decisionFor($id)) {
                return ['status' => 'already'];
            }

            if (now()->greaterThan(Carbon::parse($row->created_at)->addHours(self::EXPIRY_HOURS))) {
                return ['status' => 'expired'];
            }

            $payload = json_decode((string) $row->new_value, true) ?: [];
            $user = User::whereKey((int) ($payload['user_id'] ?? 0))->lockForUpdate()->first();

            if (! $user || $user->status !== 'ACTIVE') {
                return ['status' => 'inactive'];
            }

            $user->update([
                'password_hash'         => Hash::make($tempPassword),
                'must_change_password'  => true,
                'failed_login_attempts' => 0,
                'lockout_until'         => null,
            ]);

            $revokedSessions = 0;
            if (config('session.driver') === 'database') {
                $revokedSessions = DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $admin->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => self::ACTION_APPROVED,
                'old_value'      => json_encode(['request_id' => $id, 'status' => 'PENDING']),
                'new_value'      => json_encode([
                    'request_id'           => $id,
                    'user_id'              => $user->id,
                    'username'             => $user->username,
                    'must_change_password' => true,
                    'sessions_revoked'     => $revokedSessions,
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return ['status' => 'ok', 'username' => $user->username, 'sessions' => $revokedSessions];
        });

        if ($result['status'] === 'missing') {
            return back()->with('error', 'Permintaan reset tidak ditemukan.');
        }
        if ($result['status'] === 'already') {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }
        if ($result['status'] === 'expired') {
            return back()->with('error', 'Permintaan sudah kedaluwarsa (lebih dari ' . self::EXPIRY_HOURS . ' jam). Tolak permintaan ini.');
        }
        if ($result['status'] === 'inactive') {
            return back()->with('error', 'Akun pemohon tidak aktif. Tolak permintaan ini.');
        }

        Log::info('password_reset.approved', [
            'request_id'       => $id,
            'admin_id'         => $admin->id,
            'sessions_revoked' => $result['sessions'],
        ]);

        return back()
            ->with('success', "Permintaan reset {$result['username']} disetujui. Sampaikan sandi sementara ke pemohon; ia wajib menggantinya saat login.")
            ->with('temp_password', $tempPassword)
            ->with('temp_password_username', $result['username']);
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate([
            'review_note' => 'required|string|min:5|max:500',
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.min'      => 'Alasan penolakan minimal 5 karakter.',
            'review_note.max'      => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $admin = $request->user();

        $result = DB::transaction(function () use ($id, $admin, $data, $request) {
            $row = DB::table('transaction_logs')
                ->where('id', $id)
                ->where('action_name', self::ACTION_REQUESTED)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return 'missing';
            }

            if ($this->decisionFor($id)) {
                return 'already';
            }

            $payload = json_decode((string) $row->new_value, true) ?: [];

            AuditLog::create([
                'transaction_id' => null,
                'actor_id'       => $admin->id,
                'actor_role'     => 'ADMIN',
                'action_name'    => self::ACTION_REJECTED,
                'old_value'      => json_encode(['request_id' => $id, 'status' => 'PENDING']),
                'new_value'      => json_encode([
                    'request_id'  => $id,
                    'user_id'     => (int) ($payload['user_id'] ?? 0),
                    'username'    => $payload['username'] ?? null,
                    'status'      => 'REJECTED',
                    'review_note' => $data['review_note'],
                ]),
                'ip_address'     => $request->ip(),
                'created_at'     => now(),
            ]);

            return 'ok';
        });

        if ($result === 'missing') {
            return back()->with('error', 'Permintaan reset tidak ditemukan.');
        }
        if ($result === 'already') {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        return back()->with('success', 'Permintaan reset ditolak dan alasannya tercatat di audit log.');
    }

    private function decisionFor(int $requestId): ?object
    {
        return DB::table('transaction_logs')
            ->whereIn('action_name', [self::ACTION_APPROVED, self::ACTION_REJECTED])
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_value, '$.request_id')) = ?", [(string) $requestId])
            ->orderByDesc('id')
            ->first();
    }

    private function buildItems()
    {
        $requests = DB::table('transaction_logs')
            ->where('action_name', self::ACTION_REQUESTED)
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $decisions = DB::table('transaction_logs')
            ->whereIn('action_name', [self::ACTION_APPROVED, self::ACTION_REJECTED])
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        $decisionByRequest = [];
        foreach ($decisions as $decision) {
            $payload = json_decode((string) $decision->new_value, true) ?: [];
            $requestId = (int) ($payload['request_id'] ?? 0);
            if ($requestId > 0 && ! isset($decisionByRequest[$requestId])) {
                $decisionByRequest[$requestId] = ['row' => $decision, 'payload' => $payload];
            }
        }

        $userIds = [];
        foreach ($requests as $row) {
            $payload = json_decode((string) $row->new_value, true) ?: [];
            if (! empty($payload['user_id'])) {
                $userIds[] = (int) $payload['user_id'];
            }
        }
        $userStatuses = DB::table('users')->whereIn('id', array_unique($userIds))->pluck('status', 'id');

        $reviewerIds = [];
        foreach ($decisionByRequest as $entry) {
            if (! empty($entry['row']->actor_id)) {
                $reviewerIds[] = (int) $entry['row']->actor_id;
            }
        }
        $reviewers = DB::table('users')->whereIn('id', array_unique($reviewerIds))->pluck('username', 'id');

        return collect($requests)->map(function ($row) use ($decisionByRequest, $userStatuses, $reviewers) {
            $payload = json_decode((string) $row->new_value, true) ?: [];
            $decision = $decisionByRequest[$row->id] ?? null;
            $userId = (int) ($payload['user_id'] ?? 0);

            $status = 'PENDING';
            $reviewNote = null;
            $reviewedAt = null;
            $reviewerUsername = null;

            if ($decision) {
                $status = $decision['row']->action_name === self::ACTION_APPROVED ? 'APPROVED' : 'REJECTED';
                $reviewNote = $decision['payload']['review_note'] ?? null;
                $reviewedAt = $decision['row']->created_at;
                $reviewerUsername = $reviewers[$decision['row']->actor_id] ?? null;
            }

            return (object) [
                'id'                => $row->id,
                'user_id'           => $userId,
                'username'          => $payload['username'] ?? '-',
                'user_status'       => $userStatuses[$userId] ?? 'TIDAK ADA',
                'request_note'      => $payload['request_note'] ?? null,
                'requested_ip'      => $payload['requested_ip'] ?? $row->ip_address,
                'created_at'        => $row->created_at,
                'status'            => $status,
                'review_note'       => $reviewNote,
                'reviewed_at'       => $reviewedAt,
                'reviewer_username' => $reviewerUsername,
                'expired'           => $status === 'PENDING'
                    && now()->greaterThan(Carbon::parse($row->created_at)->addHours(self::EXPIRY_HOURS)),
            ];
        });
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger)
    {
        // 1. Pemeriksaan hak akses ADMIN aktif (route juga sudah digate middleware admin)
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        // 2. Audit-the-auditor: catat setiap kali admin membuka log audit
        $auditLogger->log(
            action: 'VIEW_AUDIT_LOG',
            actorId: $request->user()->id,
            actorRole: 'ADMIN',
            oldValue: null,
            newValue: ['viewed_at' => now()->toISOString()],
            ipAddress: $request->ip(),
        );

        // 2. Validasi input filter
        $filters = $request->validate([
            'actor_id' => ['nullable', 'integer', 'exists:users,id'],
            'actor_role' => ['nullable', 'string', 'max:50'],
            'action_name' => ['nullable', 'string', 'max:100'],
            'ip_address' => ['nullable', 'ip'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // 3. Pastikan tanggal akhir tidak lebih awal dari tanggal awal
        if (
            !empty($filters['from']) &&
            !empty($filters['to']) &&
            $filters['to'] < $filters['from']
        ) {
            return back()
                ->withErrors(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.'])
                ->withInput();
        }

        // 4. Ambil data audit log
        $query = AuditLog::with('user');

        // 5. Terapkan filter
        $query->when($filters['actor_id'] ?? null, function ($q, $value) {
            $q->where('actor_id', $value);
        });

        $query->when($filters['actor_role'] ?? null, function ($q, $value) {
            $q->where('actor_role', $value);
        });

        $query->when($filters['action_name'] ?? null, function ($q, $value) {
            $q->where('action_name', 'LIKE', '%' . $value . '%');
        });

        $query->when($filters['ip_address'] ?? null, function ($q, $value) {
            $q->where('ip_address', $value);
        });

        $query->when($filters['from'] ?? null, function ($q, $value) {
            $q->whereDate('created_at', '>=', $value);
        });

        $query->when($filters['to'] ?? null, function ($q, $value) {
            $q->whereDate('created_at', '<=', $value);
        });

        // 6. Urutkan dan tampilkan 25 data per halaman
        $auditLogs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        // 7. Data dropdown pengguna yang pernah tercatat
        $actors = User::whereIn(
            'id',
            AuditLog::select('actor_id')->distinct()
        )
            ->orderBy('username')
            ->get(['id', 'username']);

        // 8. Daftar role dari catatan audit (mengecualikan 'GUEST' — bukan role asli, hanya pensandian aksi tanpa login)
        $roles = AuditLog::select('actor_role')
            ->whereNotNull('actor_role')
            ->where('actor_role', '!=', 'GUEST')
            ->where('actor_role', '!=', 'USER')
            ->distinct()
            ->orderBy('actor_role')
            ->pluck('actor_role');

        // 9. Tampilkan halaman frontend
        return view('audit', compact('auditLogs', 'actors', 'roles'));
    }
}

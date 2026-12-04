<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard khusus ADMIN: ringkasan pengguna, role, properti,
     * transaksi, dan aktivitas audit terbaru.
     *
     * Akses dijaga middleware `admin` di routes/web.php; pemeriksaan
     * di sini hanya lapisan pertahanan kedua.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        // ---------- 1. Statistik pengguna ----------
        $userStats = [
            'total'     => User::count(),
            'active'    => User::where('status', 'ACTIVE')->count(),
            'pending'   => User::where('status', 'PENDING_EMAIL')->count(),
            'suspended' => User::where('status', 'SUSPENDED')->count(),
            'locked'    => User::whereNotNull('lockout_until')
                                ->where('lockout_until', '>', now())
                                ->count(),
            'new_today' => User::whereDate('created_at', today())->count(),
        ];

        // ---------- 2. Distribusi role aktif ----------
        $roleStats = Schema::hasTable('user_roles')
            ? DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.status', 'ACTIVE')
                ->select('roles.role_name', DB::raw('COUNT(*) as total'))
                ->groupBy('roles.role_name')
                ->orderByRaw("FIELD(roles.role_name, 'ADMIN', 'AGENT', 'SELLER', 'BUYER')")
                ->get()
            : collect();

        $roleMax = (int) ($roleStats->max('total') ?? 0);

        // ---------- 3. Statistik audit log ----------
        $auditStats = [
            'total'        => AuditLog::count(),
            'today'        => AuditLog::whereDate('created_at', today())->count(),
            'last7'        => AuditLog::where('created_at', '>=', now()->subDays(7))->count(),
            'unique_actor' => AuditLog::distinct()->count('actor_id'),
        ];

        $recentLogs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $topActions = AuditLog::select('action_name', DB::raw('COUNT(*) as total'))
            ->groupBy('action_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // ---------- 4. Properti & transaksi (opsional, tergantung skema DB) ----------
        $propertyStats = Schema::hasTable('properties')
            ? DB::table('properties')
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->orderByDesc('total')
                ->get()
            : collect();

        $transactionStats = Schema::hasTable('transactions')
            ? DB::table('transactions')
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->orderByDesc('total')
                ->get()
            : collect();

        return view('admin.dashboard', compact(
            'userStats',
            'roleStats',
            'roleMax',
            'auditStats',
            'recentLogs',
            'topActions',
            'propertyStats',
            'transactionStats'
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SellerApplication;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SellerApplicationController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /**
     * User BUYER mengajukan diri menjadi SELLER.
     * Role tidak berubah sampai admin menyetujui.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'note.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $current = $user->roles()->first();

        if ($current && $current->pivot->status === 'ACTIVE') {
            if ($current->role_name === 'SELLER') {
                return back()->with('success', 'Akun Anda sudah menjadi Seller.');
            }

            if (in_array($current->role_name, ['ADMIN', 'AGENT'], true)) {
                return back()->withErrors([
                    'seller' => 'Role internal tidak dapat mengajukan Seller.',
                ]);
            }
        }

        $pending = SellerApplication::where('user_id', $user->id)
            ->where('status', 'PENDING')
            ->exists();

        if ($pending) {
            return back()->with('success', 'Pengajuan Anda sedang ditinjau admin.');
        }

        try {
            $application = SellerApplication::create([
                'user_id' => $user->id,
                'status'  => 'PENDING',
                'note'    => $validated['note'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Pengajuan seller gagal dibuat', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->withErrors([
                'seller' => 'Pengajuan gagal dikirim. Coba lagi beberapa saat.',
            ]);
        }

        $this->audit->log('SELLER_APPLICATION_SUBMITTED', null, $user->id, null, null, [
            'application_id' => $application->id,
            'status'         => 'PENDING',
        ], $request->ip());

        return back()->with('success', 'Pengajuan terkirim. Tunggu keputusan admin.');
    }

    /**
     * Daftar pengajuan untuk ADMIN.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $applications = SellerApplication::with(['user', 'reviewer'])
            ->orderByRaw("FIELD(status, 'PENDING', 'APPROVED', 'REJECTED')")
            ->orderByDesc('created_at')
            ->paginate(15);

        $stats = [
            'pending'  => SellerApplication::where('status', 'PENDING')->count(),
            'approved' => SellerApplication::where('status', 'APPROVED')->count(),
            'rejected' => SellerApplication::where('status', 'REJECTED')->count(),
        ];

        return view('admin.seller-applications', compact('applications', 'stats'));
    }

    /**
     * Setujui pengajuan: role user diganti menjadi SELLER ACTIVE.
     */
    public function approve(Request $request, SellerApplication $application)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        if ($application->status !== 'PENDING') {
            return back()->withErrors([
                'application' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        /** @var User $applicant */
        $applicant = $application->user;

        if (! $applicant) {
            return back()->withErrors([
                'application' => 'User pemohon tidak ditemukan.',
            ]);
        }

        $current = $applicant->roles()->first();

        if ($current && in_array($current->role_name, ['ADMIN', 'AGENT'], true)) {
            return back()->withErrors([
                'application' => 'Role internal tidak dapat diubah menjadi SELLER.',
            ]);
        }

        $roleSeller = Role::where('role_name', 'SELLER')->first();

        if (! $roleSeller) {
            Log::error('Role SELLER tidak ditemukan saat approval', [
                'application_id' => $application->id,
            ]);

            return back()->withErrors([
                'application' => 'Role SELLER tidak tersedia. Hubungi developer.',
            ]);
        }

        $oldRole = $current?->role_name;

        DB::transaction(function () use ($application, $applicant, $roleSeller, $request) {
            $locked = SellerApplication::whereKey($application->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'PENDING') {
                abort(409, 'Pengajuan sudah diproses.');
            }

            // Satu user satu role: ganti baris yang ada, jangan tambah.
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $applicant->id],
                ['role_id' => $roleSeller->id, 'status' => 'ACTIVE']
            );

            $locked->update([
                'status'      => 'APPROVED',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        $this->audit->log('SELLER_APPLICATION_APPROVED', null, $request->user()->id, null, [
            'application_id' => $application->id,
            'applicant_id'   => $applicant->id,
            'status'         => 'PENDING',
            'role'           => $oldRole,
        ], [
            'application_id' => $application->id,
            'applicant_id'   => $applicant->id,
            'status'         => 'APPROVED',
            'role'           => 'SELLER',
        ], $request->ip());

        return back()->with('success', 'Pengajuan disetujui. User sekarang menjadi Seller.');
    }

    /**
     * Tolak pengajuan: role user tidak berubah.
     */
    public function reject(Request $request, SellerApplication $application)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.max'      => 'Alasan maksimal 500 karakter.',
        ]);

        if ($application->status !== 'PENDING') {
            return back()->withErrors([
                'application' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        DB::transaction(function () use ($application, $validated, $request) {
            $locked = SellerApplication::whereKey($application->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'PENDING') {
                abort(409, 'Pengajuan sudah diproses.');
            }

            $locked->update([
                'status'      => 'REJECTED',
                'review_note' => $validated['review_note'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        $this->audit->log('SELLER_APPLICATION_REJECTED', null, $request->user()->id, null, [
            'application_id' => $application->id,
            'applicant_id'   => $application->user_id,
            'status'         => 'PENDING',
        ], [
            'application_id' => $application->id,
            'applicant_id'   => $application->user_id,
            'status'         => 'REJECTED',
            'review_note'    => $validated['review_note'],
        ], $request->ip());

        return back()->with('success', 'Pengajuan ditolak.');
    }
}

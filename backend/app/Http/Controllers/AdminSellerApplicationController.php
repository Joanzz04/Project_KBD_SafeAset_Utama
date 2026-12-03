<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Role;
use App\Models\SellerApplication;
use App\Models\UserIdentity;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminSellerApplicationController extends Controller
{
    private const STATUSES = ['PENDING', 'APPROVED', 'REJECTED', 'ALL'];

    public function index(Request $request)
    {
        $status = strtoupper((string) $request->query('status', 'PENDING'));
        if (! in_array($status, self::STATUSES, true)) {
            $status = 'PENDING';
        }

        $applications = SellerApplication::with('user')
            ->when($status !== 'ALL', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.seller-applications.index', compact('applications', 'status'));
    }

    public function show(SellerApplication $application)
    {
        $application->load(['user', 'reviewer']);

        $identity = UserIdentity::with('ktpFile')->where('user_id', $application->user_id)->first();
        $bank     = BankAccount::where('user_id', $application->user_id)->first();

        return view('admin.seller-applications.show', compact('application', 'identity', 'bank'));
    }

    /** Dekripsi lalu tampilkan foto KTP dari storage privat. Hanya admin (middleware `admin`). */
    public function ktp(SellerApplication $application)
    {
        $identity = UserIdentity::with('ktpFile')->where('user_id', $application->user_id)->first();
        $file     = $identity?->ktpFile;

        abort_unless($file && Storage::disk('local')->exists($file->file_path), 404);

        try {
            $binary = Crypt::decryptString(Storage::disk('local')->get($file->file_path));
        } catch (DecryptException $e) {
            // Terjadi jika APP_KEY berubah atau file rusak
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type'           => $file->mime_type,
            'Content-Disposition'    => 'inline; filename="ktp"',
            'Cache-Control'          => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, SellerApplication $application)
    {
        $request->validate(
            ['name_matched' => ['accepted']],
            ['name_matched.accepted' => 'Centang konfirmasi bahwa nama rekening sama dengan nama di KTP.']
        );

        $outcome = DB::transaction(function () use ($request, $application) {
            $app = SellerApplication::whereKey($application->id)->lockForUpdate()->first();

            if (! $app->isPending()) {
                return 'processed';
            }

            $hasIdentity = UserIdentity::where('user_id', $app->user_id)->exists();
            $bank        = BankAccount::where('user_id', $app->user_id)->first();

            if (! $hasIdentity || ! $bank || ! $bank->account_holder_name) {
                return 'incomplete';
            }

            $roleId = Role::where('role_name', 'SELLER')->value('id');
            if (! $roleId) {
                return 'no_role';
            }

            $app->update([
                'status'           => SellerApplication::STATUS_APPROVED,
                'rejection_reason' => null,
                'reviewed_by'      => $request->user()->id,
                'reviewed_at'      => now(),
            ]);

            // unique (user_id, role_id): update jika baris sudah ada (mis. REVOKED), insert jika belum
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $app->user_id, 'role_id' => $roleId],
                ['status' => 'ACTIVE']
            );

            return 'ok';
        });

        if ($outcome !== 'ok') {
            $message = match ($outcome) {
                'processed'  => 'Pengajuan ini sudah diproses.',
                'incomplete' => 'Data identitas atau rekening pemohon belum lengkap.',
                default      => 'Role SELLER belum ada di tabel roles.',
            };

            return back()->with('error', $message);
        }

        Log::info('seller_application.approved', [
            'application_id' => $application->id,
            'user_id'        => $application->user_id,
            'admin_id'       => $request->user()->id,
            'ip'             => $request->ip(),
        ]);

        return redirect()->route('admin.seller-applications.index')
            ->with('success', 'Pengajuan disetujui. Pengguna kini berstatus Penjual.');
    }

    public function reject(Request $request, SellerApplication $application)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 10 karakter.',
        ]);

        $done = DB::transaction(function () use ($request, $application, $validated) {
            $app = SellerApplication::whereKey($application->id)->lockForUpdate()->first();

            if (! $app->isPending()) {
                return false;
            }

            $app->update([
                'status'           => SellerApplication::STATUS_REJECTED,
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by'      => $request->user()->id,
                'reviewed_at'      => now(),
            ]);

            return true;
        });

        if (! $done) {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        Log::info('seller_application.rejected', [
            'application_id' => $application->id,
            'user_id'        => $application->user_id,
            'admin_id'       => $request->user()->id,
            'ip'             => $request->ip(),
        ]);

        return redirect()->route('admin.seller-applications.index')
            ->with('success', 'Pengajuan ditolak. Pemohon dapat melihat alasannya di halaman profil.');
    }
}

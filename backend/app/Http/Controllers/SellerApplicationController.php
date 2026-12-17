<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSellerApplicationRequest;
use App\Models\BankAccount;
use App\Models\SellerApplication;
use App\Models\UploadedFile;
use App\Models\User;
use App\Models\UserIdentity;
use App\Services\AuditLogger;
use App\Support\SellerTerms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SellerApplicationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /** Tampilkan form pengajuan, atau status pengajuan terakhir. */
    public function create(Request $request)
    {
        $user = $request->user();
        $isSeller = $user->hasRole('SELLER');
        $application = $user->latestSellerApplication;

        return view('seller.apply', compact('user', 'isSeller', 'application'));
    }

    public function store(StoreSellerApplicationRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $nikIndex = UserIdentity::blindIndex($data['nik']);

        // Satu NIK hanya boleh dipakai satu akun.
        $nikUsed = UserIdentity::where('nik_blind_index', $nikIndex)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($nikUsed) {
            return back()
                ->withErrors(['nik' => 'NIK ini sudah terdaftar pada akun lain.'])
                ->withInput($request->only('bank_name', 'bank_account_holder'));
        }

        $file = $request->file('ktp_photo');
        $path = null;
        $application = null;
        $oldPathToDelete = null;

        try {
            $result = DB::transaction(function () use ($user, $data, $nikIndex, $file, &$path, &$application, &$oldPathToDelete) {
                // Kunci baris user agar klik ganda tidak membuat dua pengajuan PENDING.
                User::whereKey($user->id)->lockForUpdate()->first();

                if ($user->isAdmin() || $user->isAgent()) {
                    return 'internal_role';
                }

                if ($user->hasRole('SELLER')) {
                    return 'already_seller';
                }

                if (SellerApplication::where('user_id', $user->id)
                    ->where('status', SellerApplication::STATUS_PENDING)->exists()) {
                    return 'pending';
                }

                // Disk 'local' = privat (storage/app/private), di luar web root (NFR-S05).
                // Isi file DIENKRIPSI sebelum ditulis (kunci: APP_KEY), jadi file mentah
                // di disk tidak bisa dibuka.
                $path = "kyc/{$user->id}/" . Str::uuid() . '.enc';
                Storage::disk('local')->put(
                    $path,
                    Crypt::encryptString(file_get_contents($file->getRealPath()))
                );

                $uploaded = UploadedFile::create([
                    // Nama asli file tidak disimpan karena bisa memuat nama orang
                    // (mis. KTP_Budi.jpg).
                    'file_name' => basename($path),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'file_path' => $path,
                ]);

                // Pengajuan ulang setelah ditolak: perbarui identitas lama.
                $identity = UserIdentity::where('user_id', $user->id)->first();
                $oldFile = $identity?->ktpFile;

                $identityData = [
                    'nik_encrypted'   => $data['nik'],
                    'nik_blind_index' => $nikIndex,
                    'ktp_file_id'     => $uploaded->id,
                ];

                if ($identity) {
                    $identity->update($identityData);
                } else {
                    UserIdentity::create($identityData + ['user_id' => $user->id]);
                }

                BankAccount::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'account_number_encrypted' => $data['bank_account_number'],
                        'masked_number'            => '****' . substr($data['bank_account_number'], -4),
                        'bank_name'                => $data['bank_name'],
                        'account_holder_name'      => trim($data['bank_account_holder']),
                    ]
                );

                $application = SellerApplication::create([
                    'user_id' => $user->id,
                    'status'  => SellerApplication::STATUS_PENDING,
                ]);

                // Hapus foto KTP lama setelah commit (jangan tinggalkan data yatim
                // jika transaksi gagal).
                if ($oldFile) {
                    $oldPathToDelete = $oldFile->file_path;
                    $oldFile->delete();
                }

                return 'ok';
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file yatim jika transaksi gagal.
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            report($e);

            return back()
                ->with('error', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.')
                ->withInput($request->only('bank_name', 'bank_account_holder'));
        }

        if ($result === 'ok' && $oldPathToDelete) {
            Storage::disk('local')->delete($oldPathToDelete);
        }

        if ($result === 'ok' && $application) {
            $this->audit->log('SELLER_APPLICATION_SUBMITTED', null, $user->id, null, null, [
                'application_id' => $application->id,
                'status'         => 'PENDING',
                'terms_version'  => SellerTerms::VERSION,
                'terms_accepted' => true,
            ], $request->ip());

            app(\App\Services\Notifier::class)->sellerApplicationSubmitted($application);
        }

        return match ($result) {
            'internal_role'  => redirect()->route('seller.apply')->withErrors([
                'seller' => 'Role internal tidak dapat mengajukan Seller.',
            ]),
            'already_seller' => redirect()->route('seller.apply')->with('success', 'Akun Anda sudah berstatus Penjual.'),
            'pending'        => redirect()->route('seller.apply')->with('error', 'Anda masih memiliki pengajuan yang sedang diproses.'),
            default          => redirect()->route('seller.apply')->with('success', 'Pengajuan terkirim. Admin akan memeriksanya dalam 1-2 hari kerja.'),
        };
    }
}

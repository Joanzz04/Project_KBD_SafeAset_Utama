<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\EmailVerification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    // 1. Tampilkan Halaman Home
    public function home()
    {
        // Mengambil properti yang statusnya AVAILABLE (saat ini masih kosong di DB)
        $properties = DB::table('properties')->where('status', 'AVAILABLE')->get();
        return view('home', compact('properties'));
    }

    // 2. Tampilkan Halaman Login / Register / Login Agent
    public function showAuthForm()
    {
        return view('auth');
    }

    // 3. Proses Login Terpadu (Untuk Buyer, Seller, Agent, dan Admin)
    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        // Buat hash SHA-256 dari input login (jika user memasukkan email)
        $loginHash = hash('sha256', strtolower(trim($request->login)));

        // Cari berdasarkan username ATAU email_hash
        $user = User::where('username', $request->login)
                    ->orWhere('email_hash', $loginHash)
                    ->first();

        // Pesan seragam: jangan bocorkan apakah username/email terdaftar.
        $invalidMessage = 'Username/email atau kata sandi salah.';

        if (!$user) {
            $this->audit->log(
                'LOGIN_FAILED_UNKNOWN',
                null,
                null,
                'GUEST',
                null,
                ['reason' => 'unknown_login'],
                $request->ip()
            );

            return back()->withErrors(['login' => $invalidMessage])->withInput();
        }

        if ($user->lockout_until && Carbon::now()->isBefore($user->lockout_until)) {
            $menit = Carbon::now()->diffInMinutes($user->lockout_until) + 1;

            $this->audit->log('LOGIN_BLOCKED_LOCKOUT', null, $user->id, null, null, [
                'lockout_until'     => $user->lockout_until,
                'remaining_minutes' => $menit,
            ], $request->ip());

            return back()->withErrors(['login' => "Akun terkunci sementara. Coba lagi dalam {$menit} menit."]);
        }

        if ($user->status === 'SUSPENDED') {
            $this->audit->log('LOGIN_BLOCKED_SUSPENDED', null, $user->id, null, null, [
                'status' => 'SUSPENDED',
            ], $request->ip());

            return back()->withErrors(['login' => 'Akun Anda sedang ditangguhkan.']);
        }

        if (Hash::check($request->password, $user->password_hash)) {
            if ($user->status === 'PENDING_EMAIL') {
                $user->update(['failed_login_attempts' => 0, 'lockout_until' => null]);

                $this->audit->log('LOGIN_BLOCKED_UNVERIFIED', null, $user->id, null, null, [
                    'status' => 'PENDING_EMAIL',
                ], $request->ip());

                return back()->withErrors([
                    'login' => 'Akun belum aktif. Cek email verifikasi atau kirim ulang link.',
                ])->withInput();
            }

            $previousAttempts = $user->failed_login_attempts;
            $user->update(['failed_login_attempts' => 0, 'lockout_until' => null]);

            Auth::login($user);
            $request->session()->regenerate();

            $this->audit->log('LOGIN_SUCCESS', null, $user->id, null, [
                'failed_login_attempts' => $previousAttempts,
            ], [
                'failed_login_attempts' => 0,
                'username'              => $user->username,
            ], $request->ip());

            // Opsional: jika nanti ada halaman khusus Agent, bisa diarahkan di sini
            // if ($user->hasRole('AGENT')) {
            //     return redirect()->route('agent.dashboard');
            // }

            return redirect()->route('home')->with('success', 'Selamat datang kembali, ' . $user->username . '!');
        }

        $percobaan = $user->failed_login_attempts + 1;
        $lockoutUntil = $percobaan >= 5 ? Carbon::now()->addMinutes(15) : null;

        $user->update([
            'failed_login_attempts' => $percobaan,
            'lockout_until' => $lockoutUntil,
        ]);

        $this->audit->log('LOGIN_FAILED', null, $user->id, null, [
            'failed_login_attempts' => $percobaan - 1,
            'lockout_until'         => null,
        ], [
            'failed_login_attempts' => $percobaan,
            'lockout_until'         => $lockoutUntil,
        ], $request->ip());

        return back()->withErrors(['login' => $invalidMessage])->withInput();
    }

    // 4. Proses Daftar Akun Baru (Enkripsi Email & Phone + Simpan Email Hash)
    public function register(Request $request)
    {
       $request->validate([
            'username' => 'required|string|max:100|unique:users,username',
            'email'    => 'required|email|max:255',
            'phone'    => ['required', 'regex:/^[0-9]+$/', 'min:11', 'max:15'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            // Pesan Error Kustom Bahasa Indonesia
            'phone.regex'        => 'Nomor telepon tidak valid! Mohon masukkan dengan angka saja.',
            'phone.min'          => 'Nomor telepon minimal harus 11 digit angka.',
            'phone.max'          => 'Nomor telepon maksimal 15 digit angka.',
            'password.min'       => 'Kata sandi minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.*'         => 'Kata sandi wajib mengandung kombinasi huruf besar, huruf kecil, angka, dan karakter spesial (seperti @, #, !, $).',
        ]);

        // Buat hash SHA-256 untuk mengecek apakah email sudah pernah terdaftar
        $emailHash = hash('sha256', strtolower(trim($request->email)));

        if (User::where('email_hash', $emailHash)->exists()) {
            return back()->withErrors(['email' => 'Alamat email ini sudah terdaftar.'])->withInput();
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'username'      => $request->username,
                'email'         => strtolower(trim($request->email)), // Otomatis dienkripsi oleh Model User
                'email_hash'    => $emailHash,                        // Disimpan dalam bentuk hash SHA-256
                'phone'         => $request->phone,                   // Otomatis dienkripsi oleh Model User
                'password_hash' => Hash::make($request->password),
                'status'        => 'PENDING_EMAIL',
            ]);

            $roleBuyer = Role::where('role_name', 'BUYER')->first();
            if ($roleBuyer) {
                // Satu user hanya punya satu role. updateOrInsert membuat
                // operasi idempoten tanpa melanggar unique(user_id).
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $user->id],
                    ['role_id' => $roleBuyer->id, 'status' => 'ACTIVE']
                );
            }

            $verificationToken = $this->issueVerificationToken($user);

            DB::commit();

            try {
                $this->sendVerificationMail($user, $verificationToken);
            } catch (\Throwable $e) {
                Log::error('Email verifikasi gagal dikirim', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }

            $this->audit->log('REGISTER', null, $user->id, 'BUYER', null, [
                'username' => $user->username,
                'email'    => strtolower(trim($request->email)),
                'role'     => 'BUYER',
                'status'   => 'PENDING_EMAIL',
            ], $request->ip());

            return redirect()->route('auth.form')->with(
                'success',
                'Pendaftaran berhasil. Cek email untuk link verifikasi (berlaku 30 menit).'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Registrasi gagal', ['error' => $e->getMessage()]);

            return back()->withErrors([
                'register' => 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.',
            ])->withInput();
        }
    }

    // 4b. Terbitkan token verifikasi. Token mentah hanya dikirim via email;
    // database hanya menyimpan hash SHA-256.
    private function issueVerificationToken(User $user): string
    {
        EmailVerification::where('user_id', $user->id)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $token = Str::random(64);

        EmailVerification::create([
            'user_id'    => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(30),
            'is_used'    => false,
            'created_at' => now(),
        ]);

        return $token;
    }

    private function sendVerificationMail(User $user, string $token): void
    {
        $url = route('email.verify', ['token' => $token]);

        Mail::raw(
            "Halo {$user->username},\n\n" .
            "Verifikasi akun SafeAset Anda dengan membuka link berikut:\n{$url}\n\n" .
            "Link berlaku 30 menit. Abaikan email ini jika Anda tidak mendaftar.",
            function ($message) use ($user) {
                $message->to($user->email)->subject('Verifikasi Email SafeAset');
            }
        );
    }

    // 4c. Verifikasi email dari link
    public function verifyEmail(string $token)
    {
        $record = EmailVerification::where('token_hash', hash('sha256', $token))
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (! $record) {
            return redirect()->route('auth.form')->withErrors([
                'login' => 'Link verifikasi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $user = User::find($record->user_id);

        if (! $user) {
            return redirect()->route('auth.form')->withErrors([
                'login' => 'Akun untuk link verifikasi ini tidak ditemukan.',
            ]);
        }

        DB::transaction(function () use ($record, $user) {
            $record->update(['is_used' => true]);

            if ($user->status === 'PENDING_EMAIL') {
                $user->update(['status' => 'ACTIVE']);
            }
        });

        $this->audit->log('EMAIL_VERIFIED', null, $user->id, null, [
            'status' => 'PENDING_EMAIL',
        ], [
            'status' => 'ACTIVE',
        ], request()->ip());

        return redirect()->route('auth.form')->with(
            'success',
            'Email berhasil diverifikasi. Silakan login.'
        );
    }

    // 4d. Kirim ulang link verifikasi. Respons selalu generik agar tidak
    // membocorkan apakah email terdaftar.
    public function resendVerification(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $emailHash = hash('sha256', strtolower(trim($request->email)));
        $user = User::where('email_hash', $emailHash)->first();

        if ($user && $user->status === 'PENDING_EMAIL') {
            $token = $this->issueVerificationToken($user);

            try {
                $this->sendVerificationMail($user, $token);
            } catch (\Throwable $e) {
                Log::error('Email verifikasi gagal dikirim ulang', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }

            $this->audit->log('RESEND_VERIFICATION', null, $user->id, null, null, [
                'email' => strtolower(trim($request->email)),
            ], $request->ip());
        }

        return back()->with(
            'success',
            'Jika email terdaftar dan belum aktif, link verifikasi sudah dikirim.'
        );
    }

    // 5. Proses Logout
    public function logout(Request $request)
    {
        $user = Auth::user();

        $this->audit->log('LOGOUT', null, $user?->id, null, null, [
            'username' => $user?->username,
        ], $request->ip());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
    // 6. Tampilkan Halaman Profil Pengguna
    public function profile()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $roles = $user->roles()->pluck('role_name')->toArray();
        return view('profile', compact('user', 'roles'));
    }

    // 7. Proses Upgrade Role dari Buyer menjadi Seller
    public function upgradeToSeller()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $current = $user->roles()->first();

        if ($current && $current->pivot->status === 'ACTIVE') {
            if ($current->role_name === 'SELLER') {
                return back()->with('success', 'Anda sudah memiliki akses sebagai Penjual (Seller).');
            }

            if (in_array($current->role_name, ['ADMIN', 'AGENT'], true)) {
                return back()->withErrors([
                    'seller' => 'Role ' . $current->role_name . ' tidak dapat diubah menjadi SELLER dari halaman ini.',
                ]);
            }
        }

        $roleSeller = Role::where('role_name', 'SELLER')->first();

        if (! $roleSeller) {
            Log::error('Role SELLER tidak ditemukan saat upgrade', [
                'user_id' => $user->id,
            ]);

            return back()->withErrors([
                'seller' => 'Layanan penjual sedang tidak tersedia. Hubungi admin.',
            ]);
        }

        $oldRoles = $user->roles()->pluck('role_name')->toArray();

        // Satu user satu role: baris yang ada diganti ke SELLER, bukan
        // ditambah. updateOrInsert memakai user_id sebagai kunci.
        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $user->id],
            ['role_id' => $roleSeller->id, 'status' => 'ACTIVE']
        );

        $newRoles = $user->roles()->pluck('role_name')->toArray();

        $this->audit->log('ROLE_UPGRADE_SELLER', null, $user->id, null, [
            'roles' => $oldRoles,
        ], [
            'roles' => array_values(array_unique(array_merge($newRoles, ['SELLER']))),
        ], request()->ip());

        return back()->with('success', 'Selamat! Akun Anda berhasil di-upgrade menjadi Penjual (Seller).');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // 1. Tampilkan Halaman Home
    public function home()
    {
        $properties = DB::table('properties')->where('status', 'AVAILABLE')->get();

        return view('home', compact('properties'));
    }

    // 2. Tampilkan Halaman Login / Register
    public function showAuthForm()
    {
        return view('auth');
    }

    // 3. Proses Login Terpadu
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        // Buat hash SHA-256 dari input login (jika user memasukkan email)
        $loginHash = hash('sha256', strtolower(trim($request->login)));

        // Cari berdasarkan username ATAU email_hash
        $user = User::where('username', $request->login)
            ->orWhere('email_hash', $loginHash)
            ->first();

        if (! $user) {
            return back()->withErrors(['login' => 'Akun tidak ditemukan.'])->withInput();
        }

        if ($user->lockout_until && Carbon::now()->isBefore($user->lockout_until)) {
            $menit = Carbon::now()->diffInMinutes($user->lockout_until) + 1;

            return back()->withErrors(['login' => "Akun terkunci sementara. Coba lagi dalam {$menit} menit."]);
        }

        if ($user->status !== 'ACTIVE') {
            return back()->withErrors(['login' => 'Akun belum aktif atau sedang ditangguhkan.']);
        }

        if (Hash::check($request->password, $user->password_hash)) {
            $user->update(['failed_login_attempts' => 0, 'lockout_until' => null]);

            Auth::login($user);
            $request->session()->regenerate();

            if ($user->must_change_password) {
                return redirect()->route('password.change.form')
                    ->with('success', 'Demi keamanan, silakan ganti password sementara Anda.');
            }

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard')
                    ->with('success', 'Selamat datang, Admin '.$user->username.'!');
            }
            if ($user->isAgent()) {
                return redirect()->route('agent.dashboard')
                    ->with('success', 'Selamat datang, Agent '.$user->username.'!');
            }

            return redirect()->route('home')->with('success', 'Selamat datang kembali, '.$user->username.'!');
        }

        $percobaan = $user->failed_login_attempts + 1;
        $user->update([
            'failed_login_attempts' => $percobaan,
            'lockout_until' => $percobaan >= 5 ? Carbon::now()->addMinutes(15) : null,
        ]);

        return back()->withErrors(['login' => 'Kata sandi yang Anda masukkan salah.'])->withInput();
    }

    // 4. Proses Daftar Akun Baru
    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:100|unique:users,username',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'regex:/^[0-9]+$/', 'min:11', 'max:15'],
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
            'phone.regex' => 'Nomor telepon tidak valid! Mohon masukkan dengan angka saja.',
            'phone.min' => 'Nomor telepon minimal harus 11 digit angka.',
            'phone.max' => 'Nomor telepon maksimal 15 digit angka.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.*' => 'Kata sandi wajib mengandung kombinasi huruf besar, huruf kecil, angka, dan karakter spesial (seperti @, #, !, $).',
        ]);

        $username = trim($validated['username']);
        $email = strtolower(trim($validated['email']));
        $emailHash = hash('sha256', $email);

        if (User::where('email_hash', $emailHash)->exists()) {
            return back()->withErrors(['email' => 'Alamat email ini sudah terdaftar.'])->withInput();
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'username' => $username,
                'email' => $email,
                'email_hash' => $emailHash,
                'phone' => $validated['phone'],
                'password_hash' => Hash::make($request->password),
                'status' => 'ACTIVE',
            ]);

            $roleBuyer = Role::where('role_name', 'BUYER')->first();
            if ($roleBuyer) {
                DB::table('user_roles')->insert([
                    'user_id' => $user->id,
                    'role_id' => $roleBuyer->id,
                    'status' => 'ACTIVE',
                ]);
            }

            DB::commit();
            Auth::login($user);

            return redirect()->route('home')->with('success', 'Pendaftaran berhasil! Anda terdaftar sebagai Pembeli (Buyer).');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['register' => 'Terjadi kesalahan saat mendaftar: '.$e->getMessage()])->withInput();
        }
    }

    // 5. Proses Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    // 6. Tampilkan Halaman Profil Pengguna
    public function profile()
    {
        $user = Auth::user();
        // Hanya role yang berstatus ACTIVE
        $roles = $user->roles()->wherePivot('status', 'ACTIVE')->pluck('role_name')->toArray();
        $application = $user->latestSellerApplication;
        $sellerRevoked = ! in_array('SELLER', $roles)
            && $user->roles()->where('role_name', 'SELLER')->wherePivot('status', 'REVOKED')->exists();

        return view('profile', compact('user', 'roles', 'application', 'sellerRevoked'));
    }

    // 7. Proses Upgrade Role dari Buyer menjadi Seller
    public function upgradeToSeller()
    {
        $user = Auth::user();

        if ($user->hasRole('SELLER')) {
            return back()->with(
                'success',
                'Anda sudah memiliki akses sebagai Penjual (Seller).'
            );
        }
        $roleSeller = Role::where('role_name', 'SELLER')->first();
        if ($roleSeller) {
            DB::table('user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => $roleSeller->id,
                'status' => 'ACTIVE',
            ]);
        }

        return back()->with('success', 'Selamat! Akun Anda berhasil di-upgrade menjadi Penjual (Seller).');
    }

    // ===== TAMBAHAN: Wajib Ganti Password Agent =====
    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'password.*' => 'Kata sandi wajib kombinasi huruf besar, kecil, angka, simbol.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = Auth::user();
        $user->update([
            'password_hash' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        $redirect = $user->isAgent()
            ? route('agent.dashboard')
            : ($user->isAdmin() ? route('admin.dashboard') : route('home'));

        return redirect($redirect)->with('success', 'Kata sandi berhasil diubah.');
    }
}
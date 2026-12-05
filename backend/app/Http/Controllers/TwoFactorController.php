<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Langkah kedua login admin: kode TOTP dari aplikasi authenticator.
 *
 * Alur: password benar -> session menyimpan id admin (belum login) ->
 * /two-factor menampilkan pendaftaran (kunjungan pertama) atau kolom kode ->
 * kode valid -> baru Auth::login() dijalankan.
 */
class TwoFactorController extends Controller
{
    private const PENDING_ID = '2fa.pending_id';
    private const PENDING_AT = '2fa.pending_at';
    private const VERIFIED = '2fa.verified';
    private const PENDING_TTL_SECONDS = 600;

    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditLogger $audit
    ) {
    }

    public function show(Request $request)
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('auth.form')
                ->withErrors(['login' => 'Sesi verifikasi kedaluwarsa. Silakan masuk ulang.']);
        }

        $enrolled = $this->totp->isEnrolled($user);
        $secret = $enrolled ? null : $this->totp->secret($user);
        $otpauthUri = $enrolled ? null : $this->totp->otpauthUri($user, $secret);
        $recoveryCodes = $enrolled ? [] : $this->totp->recoveryCodes($user);

        return view('auth.two-factor', compact('user', 'enrolled', 'secret', 'otpauthUri', 'recoveryCodes'));
    }

    public function verify(Request $request)
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('auth.form')
                ->withErrors(['login' => 'Sesi verifikasi kedaluwarsa. Silakan masuk ulang.']);
        }

        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
        ]);

        $input = (string) $request->input('code');
        $secret = $this->totp->secret($user);
        $enrolled = $this->totp->isEnrolled($user);
        $step = $this->totp->verifyCode($input, $secret);

        if ($step !== null) {
            // Tolak pemakaian ulang kode yang sama (replay dalam jendela 30 detik).
            $cacheKey = '2fa:step:'.$user->id;
            $lastStep = Cache::get($cacheKey);

            if ($lastStep !== null && $step <= (int) $lastStep) {
                $this->audit->log(TotpService::ACTION_FAILED, null, $user->id, null, null, [
                    'reason' => 'code_replay',
                ], $request->ip());

                return back()->withErrors(['code' => 'Kode sudah dipakai. Tunggu kode berikutnya.']);
            }

            Cache::put($cacheKey, $step, 120);

            if (! $enrolled) {
                $this->audit->log(TotpService::ACTION_ENROLLED, null, $user->id, null, null, [
                    'method'        => 'totp',
                    'generation'    => $this->totp->generation($user),
                    'recovery_count' => count($this->totp->recoveryCodes($user)),
                ], $request->ip());
            }

            $this->audit->log(TotpService::ACTION_VERIFIED, null, $user->id, null, null, [
                'method' => 'totp',
            ], $request->ip());

            return $this->completeLogin($request, $user);
        }

        $recoveryIndex = $this->totp->matchRecoveryCode($user, $input);

        if ($recoveryIndex !== null) {
            $this->audit->log(TotpService::ACTION_RECOVERY_USED, null, $user->id, null, null, [
                'code_index' => $recoveryIndex,
            ], $request->ip());

            return $this->completeLogin($request, $user);
        }

        $this->audit->log(TotpService::ACTION_FAILED, null, $user->id, null, null, [
            'reason' => 'invalid_code',
        ], $request->ip());

        return back()->withErrors(['code' => 'Kode verifikasi salah atau sudah kedaluwarsa.']);
    }

    public function cancel(Request $request)
    {
        $request->session()->forget([self::PENDING_ID, self::PENDING_AT]);

        return redirect()->route('auth.form')->with('success', 'Verifikasi dua langkah dibatalkan.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::PENDING_ID);
        $at = (int) $request->session()->get(self::PENDING_AT, 0);

        if (! $id || $at + self::PENDING_TTL_SECONDS < time()) {
            $request->session()->forget([self::PENDING_ID, self::PENDING_AT]);

            return null;
        }

        $user = User::find($id);

        if (! $user || ! $user->isAdmin() || $user->status !== 'ACTIVE') {
            $request->session()->forget([self::PENDING_ID, self::PENDING_AT]);

            return null;
        }

        return $user;
    }

    private function completeLogin(Request $request, User $user)
    {
        $previousAttempts = $user->failed_login_attempts;

        $user->update(['failed_login_attempts' => 0, 'lockout_until' => null]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::VERIFIED, $user->id);
        $request->session()->forget([self::PENDING_ID, self::PENDING_AT]);

        $this->audit->log('LOGIN_SUCCESS', null, $user->id, null, [
            'failed_login_attempts' => $previousAttempts,
        ], [
            'failed_login_attempts' => 0,
            'username'              => $user->username,
            'second_factor'         => 'totp',
        ], $request->ip());

        if ($user->must_change_password) {
            return redirect()->route('password.change.form')
                ->with('success', 'Verifikasi berhasil. Demi keamanan, ganti password sementara Anda.');
        }

        return redirect()->route('admin.dashboard')
            ->with('success', 'Selamat datang, Admin '.$user->username.'!');
    }
}

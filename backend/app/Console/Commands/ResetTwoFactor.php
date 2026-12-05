<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TotpService;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = '2fa:reset {username : Username admin} {--status : Hanya tampilkan status, tanpa reset}';

    protected $description = 'Tampilkan status 2FA admin, atau reset kunci TOTP-nya (kunci lama langsung mati).';

    public function handle(TotpService $totp, AuditLogger $audit): int
    {
        $user = User::where('username', $this->argument('username'))->first();

        if (! $user) {
            $this->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $user->isAdmin()) {
            $this->error('User ini bukan ADMIN.');

            return self::FAILURE;
        }

        $enrolled = $totp->isEnrolled($user);

        if ($this->option('status')) {
            $this->line('username  : '.$user->username);
            $this->line('terdaftar : '.($enrolled ? 'ya' : 'belum'));
            $this->line('generasi  : '.$totp->generation($user));

            return self::SUCCESS;
        }

        if ($enrolled) {
            $audit->log(TotpService::ACTION_RESET, null, $user->id, 'ADMIN', null, [
                'reason' => 'cli_reset',
            ], 'cli');

            $this->warn('2FA direset. Kunci lama tidak berlaku lagi.');
        }

        $secret = $totp->secret($user);

        $this->line('Kunci manual (Base32): '.$secret);
        $this->line('Tautan otpauth://    : '.$totp->otpauthUri($user, $secret));
        $this->line('Kode pemulihan baru  :');
        foreach ($totp->recoveryCodes($user) as $code) {
            $this->line('  - '.$code);
        }
        $this->newLine();
        $this->comment('Login admin berikutnya akan meminta kode dari kunci ini.');

        return self::SUCCESS;
    }
}

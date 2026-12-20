<?php

namespace App\Console\Commands;

use App\Services\EncryptionKeyRotator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

#[Signature('app:rotate-encryption-key {--apply : Re-encrypt data and files and invalidate all sessions}')]
#[Description('Rotate the application key without losing encrypted user data or certificate uniqueness checks.')]
class RotateEncryptionKey extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(EncryptionKeyRotator $rotator): int
    {
        if ($this->laravel->isDownForMaintenance()) {
            $this->error('Existing maintenance mode detected; complete that operation first.');

            return self::FAILURE;
        }
        $original = file_get_contents(base_path('.env'));
        $newKey = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
        $applying = (bool) $this->option('apply');
        $committed = false;
        try {
            if ($applying) {
                $this->call('down');
                $backup = 'security-recovery/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6));
                $disk = Storage::disk('local');
                if (! $disk->put($backup.'/environment.before', $original)) {
                    throw new RuntimeException('Could not back up environment.');
                }
                foreach (['users', 'bank_accounts', 'user_identities', 'properties'] as $table) {
                    if (Schema::hasTable($table) && ! $disk->put($backup.'/'.$table.'.json', DB::table($table)->orderBy('id')->get()->toJson(JSON_THROW_ON_ERROR))) {
                        throw new RuntimeException('Could not back up encrypted records.');
                    }
                }
                foreach ($disk->allFiles('kyc') as $path) {
                    if (! $disk->copy($path, $backup.'/'.$path)) {
                        throw new RuntimeException('Could not back up private files.');
                    }
                }
                $this->info('Private recovery snapshot created: '.$backup);
            }
            $result = $rotator->rotate($newKey, $applying, function (string $certificateKey) use ($original, $newKey): void {
                $environment = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$newKey, $original, 1, $count);
                if ($count !== 1) {
                    throw new RuntimeException('Expected exactly one APP_KEY entry.');
                }
                $environment = preg_replace('/^(APP_PREVIOUS_KEYS|CERTIFICATE_INDEX_KEY)=.*\r?\n?/m', '', $environment);
                $environment .= "\nAPP_PREVIOUS_KEYS=\nCERTIFICATE_INDEX_KEY=".$certificateKey."\n";
                if (file_put_contents(base_path('.env'), $environment, LOCK_EX) === false) {
                    throw new RuntimeException('Could not persist the new key.');
                }
            });
            $committed = $applying;
            if ($applying) {
                $this->call('config:clear');
                $this->call('up');
            }
            $this->info(($applying ? 'Rotated' : 'Validated').' encrypted rows: '.$result['rows'].'; private files: '.$result['files'].'. No keys or personal data printed.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if ($applying && ! $committed) {
                file_put_contents(base_path('.env'), $original, LOCK_EX);
            }
            $this->error('Key rotation stopped: '.get_class($exception).'. No key was printed. If applying, maintenance mode remains enabled for recovery.');

            return self::FAILURE;
        }
    }
}

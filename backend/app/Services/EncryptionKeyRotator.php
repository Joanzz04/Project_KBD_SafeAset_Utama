<?php

namespace App\Services;

use Closure;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class EncryptionKeyRotator
{
    public function rotate(string $newKey, bool $apply = false, ?Closure $persistConfiguration = null): array
    {
        $key = str_starts_with($newKey, 'base64:') ? base64_decode(substr($newKey, 7), true) : $newKey;
        $encrypter = new Encrypter($key, config('app.cipher'));
        $columns = [
            'users' => ['email', 'phone'],
            'bank_accounts' => ['account_number_encrypted', 'account_holder_name', 'bank_name', 'masked_number'],
            'user_identities' => ['nik_encrypted'],
            'properties' => ['full_address_encrypted'],
        ];
        $updates = [];
        foreach ($columns as $table => $attributes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $attributes = array_filter($attributes, fn (string $attribute): bool => Schema::hasColumn($table, $attribute));
            foreach (DB::table($table)->orderBy('id')->get() as $row) {
                $values = [];
                foreach ($attributes as $attribute) {
                    if ($row->{$attribute} === null) {
                        continue;
                    }
                    $plaintext = Crypt::decryptString($row->{$attribute});
                    $values[$attribute] = $encrypter->encryptString($plaintext);
                    if ($attribute === 'nik_encrypted') {
                        $values['nik_blind_index'] = hash_hmac('sha256', $plaintext, $newKey);
                    }
                }
                if ($values !== []) {
                    $updates[] = [$table, $row->id, $values];
                }
            }
        }
        $disk = Storage::disk('local');
        $files = [];
        foreach ($disk->allFiles('kyc') as $path) {
            if (str_ends_with($path, '.enc')) {
                $original = $disk->get($path);
                $files[$path] = [$original, $encrypter->encryptString(Crypt::decryptString($original))];
            }
        }
        $indexKey = config('app.certificate_index_key');
        $indexKey = $indexKey ? Crypt::decryptString($indexKey) : config('app.key');
        $result = ['rows' => count($updates), 'files' => count($files), 'certificate_index_key' => $encrypter->encryptString($indexKey)];
        if (! $apply) {
            return $result;
        }
        if ($persistConfiguration === null) {
            throw new RuntimeException('A configuration persistence callback is required.');
        }
        $written = [];
        try {
            DB::transaction(function () use ($updates, $files, $disk, $persistConfiguration, $result, &$written): void {
                foreach ($updates as [$table, $id, $values]) {
                    DB::table($table)->where('id', $id)->update($values);
                }
                foreach ($files as $path => [$original, $replacement]) {
                    $written[$path] = $original;
                    if (! $disk->put($path, $replacement)) {
                        throw new RuntimeException('Could not re-encrypt a private file.');
                    }
                }
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->delete();
                }
                $persistConfiguration($result['certificate_index_key']);
            });
        } catch (Throwable $exception) {
            foreach ($written as $path => $original) {
                if (! $disk->put($path, $original)) {
                    throw new RuntimeException('Private file rollback failed; keep maintenance mode enabled.', previous: $exception);
                }
            }
            throw $exception;
        }

        return $result;
    }
}

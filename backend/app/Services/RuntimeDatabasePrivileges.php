<?php

namespace App\Services;

use RuntimeException;

class RuntimeDatabasePrivileges
{
    public function forTable(string $table): array
    {
        return match ($table) {
            'roles', 'migrations' => ['SELECT'],
            'transaction_logs', 'escrow_ledger' => ['SELECT', 'INSERT'],
            'users', 'user_roles', 'seller_applications', 'bank_accounts', 'uploaded_files',
            'user_identities', 'properties', 'property_photos', 'offers', 'transactions',
            'escrow_accounts', 'offer_negotiations', 'transaction_documents', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
            'failed_jobs', 'notifications', 'password_reset_tokens', 'email_verifications' => ['SELECT', 'INSERT', 'UPDATE', 'DELETE'],
            default => throw new RuntimeException('Unrecognized table; review its runtime privileges before provisioning.'),
        };
    }

    public function assertGrants(array $grants, array $tables): void
    {
        $actual = [];
        foreach ($grants as $grant) {
            if ($grant === 'GRANT USAGE ON *.* TO `safeaset_runtime`@`localhost`') {
                continue;
            }
            if (! preg_match('/^GRANT ([A-Z, ]+) ON `safeaset_db`\.`([a-z_]+)` TO `safeaset_runtime`@`localhost`$/D', $grant, $matches)) {
                throw new RuntimeException('Unexpected global, database-wide, delegated, or inherited privileges.');
            }
            $expected = $this->forTable($matches[2]);
            $privileges = array_map('trim', explode(',', $matches[1]));
            sort($expected);
            sort($privileges);
            if ($privileges !== $expected) {
                throw new RuntimeException('Runtime table privileges do not match the policy.');
            }
            $actual[] = $matches[2];
        }
        foreach ($tables as $table) {
            $this->forTable($table);
            if (! in_array($table, $actual, true)) {
                throw new RuntimeException('A required table grant is missing.');
            }
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Services\RuntimeDatabasePrivileges;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('app:migrate {--admin-user=root : MySQL administrator username} {--force : Allow migrations in production}')]
#[Description('Run migrations with a private administrator password and retain restricted runtime credentials.')]
class MigrateWithAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RuntimeDatabasePrivileges $privileges): int
    {
        $runtime = config('database.connections.mysql');
        if (config('database.default') !== 'mysql' || ($runtime['database'] ?? null) !== 'safeaset_db' || ! empty($runtime['url'])) {
            $this->error('Use the safeaset_db MySQL connection with separate DB_* settings.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive() || ! $this->option('admin-user')) {
            $this->error('Run php artisan app:migrate --admin-user=root interactively; the password is requested privately.');

            return self::FAILURE;
        }

        $password = $this->secret('MySQL administrator password (not saved)', false);
        if (! is_string($password)) {
            $this->error('A private administrator password prompt is required.');

            return self::FAILURE;
        }

        $connectionName = 'safeaset_migration_admin';
        $previous = config('database.connections.'.$connectionName);
        config(['database.connections.'.$connectionName => array_replace($runtime, [
            'username' => $this->option('admin-user'),
            'password' => $password,
            'url' => null,
            'read' => null,
            'write' => null,
        ])]);
        unset($password);

        $migrated = false;
        try {
            DB::purge($connectionName);
            $admin = DB::connection($connectionName);
            $admin->getPdo();
            $result = $this->call('migrate', [
                '--database' => $connectionName,
                '--force' => (bool) $this->option('force'),
            ]);
            if ($result !== self::SUCCESS) {
                return $result;
            }
            $migrated = true;

            if ($runtime['username'] === 'safeaset_runtime') {
                foreach (['offer_negotiations', 'transaction_documents'] as $table) {
                    if ($admin->getSchemaBuilder()->hasTable($table)) {
                        $grants = implode(', ', $privileges->forTable($table));
                        $admin->statement('GRANT '.$grants.' ON `safeaset_db`.`'.$table."` TO 'safeaset_runtime'@'localhost'");
                    }
                }
            }

            $this->info('Migrations complete. Runtime credentials and .env are unchanged.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error($migrated
                ? 'Migrations completed, but runtime table grants failed. Use an administrator with GRANT privileges and rerun this command.'
                : 'Migration failed. Check the administrator password, DDL privileges, and database schema. No administrator password was saved.');

            return self::FAILURE;
        } finally {
            DB::purge($connectionName);
            config(['database.connections.'.$connectionName => $previous]);
        }
    }
}

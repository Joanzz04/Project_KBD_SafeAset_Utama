<?php

namespace App\Console\Commands;

use App\Services\RuntimeDatabasePrivileges;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;

#[Signature('app:secure-runtime-database {--apply : Create the restricted account and update the local environment} {--verify : Verify the current runtime account without changing data} {--admin-user= : MySQL administrator username; password is requested privately}')]
#[Description('Replace database administrator credentials with a dedicated runtime account.')]
class SecureRuntimeDatabase extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RuntimeDatabasePrivileges $privileges): int
    {
        if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'safeaset_db') {
            $this->error('This operation requires the safeaset_db MySQL database.');

            return self::FAILURE;
        }

        $this->info('Target: safeaset_db; runtime account: safeaset_runtime@localhost; no DDL or global privileges.');
        if (! $this->option('apply') && ! $this->option('verify')) {
            $this->line('Initial setup: --apply --admin-user=root (private password prompt). Audit: --verify.');

            return self::SUCCESS;
        }

        $created = false;
        $saved = false;
        $pdo = null;
        try {
            if ($this->option('apply') && $this->option('verify')) {
                throw new RuntimeException('Choose apply or verify, not both.');
            }
            if (config('database.connections.mysql.url')) {
                throw new RuntimeException('Use separate DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD settings, not DB_URL.');
            }
            if ($this->option('verify') || (config('database.connections.mysql.username') === 'safeaset_runtime' && ! $this->option('admin-user'))) {
                $this->verify(DB::connection()->getPdo(), $privileges);
                $this->info('PASS: exact table grants verified; audit and ledger writes restricted; no administrative privileges.');

                return self::SUCCESS;
            }
            if (! $this->option('admin-user') || ! $this->input->isInteractive()) {
                throw new RuntimeException('Initial setup needs --admin-user=root in an interactive terminal. Its password is never saved.');
            }
            $environment = file_get_contents(base_path('.env'));
            if ($environment === false || ! is_writable(base_path('.env'))) {
                throw new RuntimeException('The local environment file must be writable.');
            }
            $password = bin2hex(random_bytes(32));
            $environment = preg_replace('/^DB_USERNAME=.*$/m', 'DB_USERNAME=safeaset_runtime', $environment, 1, $users);
            $environment = preg_replace('/^DB_PASSWORD=.*$/m', 'DB_PASSWORD='.$password, $environment, 1, $passwords);
            if ($users !== 1 || $passwords !== 1) {
                throw new RuntimeException('Expected exactly one database username and password.');
            }
            $config = config('database.connections.mysql');
            if (! preg_match('/^[a-zA-Z0-9.\-:]+$/D', $config['host']) || ! ctype_digit((string) $config['port'])) {
                throw new RuntimeException('Invalid database host or port.');
            }
            $adminPassword = $this->secret('MySQL administrator password (not saved)', false);
            if (! is_string($adminPassword)) {
                throw new RuntimeException('A private administrator password prompt is required.');
            }
            $pdo = new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname=safeaset_db;charset=utf8mb4', $this->option('admin-user'), $adminPassword, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            unset($adminPassword);
            $tables = $this->tables($pdo);
            if (! in_array('users', $tables, true) || ! in_array('transaction_logs', $tables, true)) {
                throw new RuntimeException('Import the application schema before provisioning.');
            }
            foreach ($tables as $table) {
                $privileges->forTable($table);
            }
            $pdo->exec("CREATE USER 'safeaset_runtime'@'localhost' IDENTIFIED BY ".$pdo->quote($password).' WITH MAX_USER_CONNECTIONS 30');
            $created = true;
            foreach ($tables as $table) {
                $pdo->exec('GRANT '.implode(', ', $privileges->forTable($table)).' ON `safeaset_db`.`'.$table."` TO 'safeaset_runtime'@'localhost'");
            }
            $reader = new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname=safeaset_db;charset=utf8mb4', 'safeaset_runtime', $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $this->verify($reader, $privileges, $tables);
            if (file_put_contents(base_path('.env'), $environment, LOCK_EX) === false) {
                throw new RuntimeException('Could not update environment file.');
            }
            $saved = true;
            $this->call('config:clear');
            $this->info('Restricted runtime account verified and enabled. No password was printed.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if ($created && ! $saved && $pdo !== null) {
                try {
                    $pdo->exec("DROP USER 'safeaset_runtime'@'localhost'");
                } catch (Throwable) {
                    $this->error('Cleanup could not remove the newly created runtime account; an administrator must review it.');
                }
            }
            $message = $exception instanceof RuntimeException && ! $exception instanceof \PDOException
                ? $exception->getMessage()
                : 'Check MySQL credentials, permissions, and whether the runtime account already exists. No credentials were printed.';
            $this->error($message);

            return self::FAILURE;
        }
    }

    private function tables(PDO $pdo): array
    {
        return $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'safeaset_db' AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function verify(PDO $pdo, RuntimeDatabasePrivileges $privileges, ?array $tables = null): void
    {
        if ($pdo->query('SELECT CURRENT_USER()')->fetchColumn() !== 'safeaset_runtime@localhost') {
            throw new RuntimeException('The connected account must be safeaset_runtime@localhost.');
        }
        $privileges->assertGrants($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN), $tables ?? $this->tables($pdo));
        $pdo->query('SELECT id FROM users LIMIT 0');
        foreach (['EXPLAIN DELETE FROM transaction_logs WHERE id = 0', 'EXPLAIN UPDATE transaction_logs SET actor_id = actor_id WHERE id = 0', 'EXPLAIN DELETE FROM escrow_ledger WHERE id = 0', 'EXPLAIN UPDATE escrow_ledger SET amount = amount WHERE id = 0', 'EXPLAIN UPDATE roles SET role_name = role_name WHERE id = 0', 'SELECT User FROM mysql.user LIMIT 0'] as $query) {
            try {
                $pdo->query($query);
            } catch (\PDOException $exception) {
                if (in_array($exception->errorInfo[1] ?? null, [1044, 1142], true)) {
                    continue;
                }
                throw $exception;
            }
            throw new RuntimeException('Runtime account has excessive privileges.');
        }
    }
}

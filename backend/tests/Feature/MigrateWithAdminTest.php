<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\MySqlConnection;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\DB;
use Mockery;
use PDO;
use RuntimeException;
use Tests\TestCase;

class MigrateWithAdminTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'safeaset_db',
            'database.connections.mysql.username' => 'safeaset_runtime',
            'database.connections.mysql.password' => 'runtime-test-password',
            'database.connections.mysql.url' => null,
        ]);
    }

    public function test_rejects_noninteractive_execution_without_attempting_a_connection(): void
    {
        DB::shouldReceive('connection')->never();

        $this->artisan('app:migrate', ['--no-interaction' => true])
            ->expectsOutputToContain('interactively')
            ->assertExitCode(1);
    }

    public function test_rejects_a_different_database_without_attempting_a_connection(): void
    {
        config(['database.connections.mysql.database' => 'another_database']);
        DB::shouldReceive('connection')->never();

        $this->artisan('app:migrate')
            ->expectsOutputToContain('safeaset_db')
            ->assertExitCode(1);
    }

    public function test_uses_temporary_credentials_and_grants_only_table_access_after_migration(): void
    {
        $runtime = config('database.connections.mysql');
        $environment = file_get_contents(base_path('.env'));
        $admin = Mockery::mock(MySqlConnection::class);
        $admin->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        foreach (['offer_negotiations', 'transaction_documents'] as $table) {
            $admin->shouldReceive('getSchemaBuilder->hasTable')->with($table)->once()->andReturn(true);
            $admin->shouldReceive('statement')->with('GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.`'.$table."` TO 'safeaset_runtime'@'localhost'")->once()->andReturn(true);
        }
        DB::shouldReceive('purge')->with('safeaset_migration_admin')->twice();
        DB::shouldReceive('connection')->with('safeaset_migration_admin')->once()->andReturn($admin);
        $test = $this;
        $command = new ClosureCommand('migrate {--database=} {--force}', function () use ($test): int {
            $test->assertSame('safeaset_migration_admin', $this->option('database'));
            $test->assertTrue($this->option('force'));
            $test->assertSame('admin-for-test', config('database.connections.safeaset_migration_admin.username'));
            $test->assertSame('private-test-password', config('database.connections.safeaset_migration_admin.password'));
            $test->assertSame('safeaset_runtime', config('database.connections.mysql.username'));

            return 0;
        });
        $this->app[Kernel::class]->registerCommand($command);

        $this->artisan('app:migrate', ['--admin-user' => 'admin-for-test', '--force' => true])
            ->expectsQuestion('MySQL administrator password (not saved)', 'private-test-password')
            ->expectsOutputToContain('Migrations complete.')
            ->assertExitCode(0);

        $this->assertSame($runtime, config('database.connections.mysql'));
        $this->assertNull(config('database.connections.safeaset_migration_admin'));
        $this->assertSame($environment, file_get_contents(base_path('.env')));
    }

    public function test_failed_authentication_cleans_up_credentials_and_does_not_run_migrations(): void
    {
        $admin = Mockery::mock(MySqlConnection::class);
        $admin->shouldReceive('getPdo')->once()->andThrow(new RuntimeException('private-test-password'));
        DB::shouldReceive('purge')->with('safeaset_migration_admin')->twice();
        DB::shouldReceive('connection')->with('safeaset_migration_admin')->once()->andReturn($admin);

        $this->artisan('app:migrate')
            ->expectsQuestion('MySQL administrator password (not saved)', 'private-test-password')
            ->expectsOutputToContain('Migration failed.')
            ->doesntExpectOutputToContain('private-test-password')
            ->assertExitCode(1);

        $this->assertNull(config('database.connections.safeaset_migration_admin'));
        $this->assertSame('runtime-test-password', config('database.connections.mysql.password'));
    }

    public function test_failed_migration_returns_failure_without_granting_runtime_permissions(): void
    {
        $admin = Mockery::mock(MySqlConnection::class);
        $admin->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $admin->shouldReceive('statement')->never();
        DB::shouldReceive('purge')->with('safeaset_migration_admin')->twice();
        DB::shouldReceive('connection')->with('safeaset_migration_admin')->once()->andReturn($admin);
        $this->app[Kernel::class]->registerCommand(new ClosureCommand('migrate {--database=} {--force}', fn (): int => 1));

        $this->artisan('app:migrate')
            ->expectsQuestion('MySQL administrator password (not saved)', 'private-test-password')
            ->assertExitCode(1);

        $this->assertNull(config('database.connections.safeaset_migration_admin'));
        $this->assertSame('mysql', config('database.default'));
    }

    public function test_reports_completed_migrations_separately_if_runtime_grants_fail(): void
    {
        $admin = Mockery::mock(MySqlConnection::class);
        $admin->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $admin->shouldReceive('getSchemaBuilder->hasTable')->with('offer_negotiations')->once()->andReturn(true);
        $admin->shouldReceive('statement')->once()->andThrow(new RuntimeException('Grant denied'));
        DB::shouldReceive('purge')->with('safeaset_migration_admin')->twice();
        DB::shouldReceive('connection')->with('safeaset_migration_admin')->once()->andReturn($admin);
        $this->app[Kernel::class]->registerCommand(new ClosureCommand('migrate {--database=} {--force}', fn (): int => 0));

        $this->artisan('app:migrate')
            ->expectsQuestion('MySQL administrator password (not saved)', 'private-test-password')
            ->expectsOutputToContain('Migrations completed, but runtime table grants failed.')
            ->assertExitCode(1);

        $this->assertNull(config('database.connections.safeaset_migration_admin'));
    }
}

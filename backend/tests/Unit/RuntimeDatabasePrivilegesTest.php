<?php

namespace Tests\Unit;

use App\Services\RuntimeDatabasePrivileges;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RuntimeDatabasePrivilegesTest extends TestCase
{
    public function test_accepts_exact_table_grants_in_any_privilege_order(): void
    {
        $this->expectNotToPerformAssertions();
        $policy = new RuntimeDatabasePrivileges;

        $policy->assertGrants([
            'GRANT USAGE ON *.* TO `safeaset_runtime`@`localhost`',
            'GRANT DELETE, UPDATE, INSERT, SELECT ON `safeaset_db`.`users` TO `safeaset_runtime`@`localhost`',
            'GRANT SELECT ON `safeaset_db`.`roles` TO `safeaset_runtime`@`localhost`',
            'GRANT INSERT, SELECT ON `safeaset_db`.`transaction_logs` TO `safeaset_runtime`@`localhost`',
            'GRANT INSERT, SELECT ON `safeaset_db`.`escrow_ledger` TO `safeaset_runtime`@`localhost`',
        ], ['users', 'roles', 'transaction_logs', 'escrow_ledger']);
    }

    public function test_database_wide_permissions_cannot_be_hidden_by_narrower_table_grants(): void
    {
        $policy = new RuntimeDatabasePrivileges;
        $this->expectException(RuntimeException::class);

        $policy->assertGrants([
            'GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.* TO `safeaset_runtime`@`localhost`',
            'GRANT SELECT, INSERT ON `safeaset_db`.`transaction_logs` TO `safeaset_runtime`@`localhost`',
        ], ['transaction_logs']);
    }

    public static function excessiveGrants(): array
    {
        return [
            'administration' => ['GRANT ALL PRIVILEGES ON *.* TO `safeaset_runtime`@`localhost`'],
            'grant delegation' => ['GRANT SELECT ON `safeaset_db`.`roles` TO `safeaset_runtime`@`localhost` WITH GRANT OPTION'],
            'system accounts' => ['GRANT SELECT ON `mysql`.`user` TO `safeaset_runtime`@`localhost`'],
            'audit tampering' => ['GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.`transaction_logs` TO `safeaset_runtime`@`localhost`'],
            'ledger tampering' => ['GRANT SELECT, INSERT, UPDATE ON `safeaset_db`.`escrow_ledger` TO `safeaset_runtime`@`localhost`'],
            'role changes' => ['GRANT SELECT, UPDATE ON `safeaset_db`.`roles` TO `safeaset_runtime`@`localhost`'],
            'role inheritance' => ['GRANT `administrator`@`localhost` TO `safeaset_runtime`@`localhost`'],
            'unknown table' => ['GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.`new_secrets` TO `safeaset_runtime`@`localhost`'],
        ];
    }

    #[DataProvider('excessiveGrants')]
    public function test_rejects_excessive_or_unreviewed_privileges(string $grant): void
    {
        $policy = new RuntimeDatabasePrivileges;
        $this->expectException(RuntimeException::class);

        $policy->assertGrants([$grant], []);
    }

    public function test_rejects_missing_permissions_for_required_tables(): void
    {
        $policy = new RuntimeDatabasePrivileges;
        $this->expectException(RuntimeException::class);

        $policy->assertGrants(['GRANT USAGE ON *.* TO `safeaset_runtime`@`localhost`'], ['users']);
    }

    public function test_new_tables_require_review_before_receiving_permissions(): void
    {
        $policy = new RuntimeDatabasePrivileges;
        $this->expectException(RuntimeException::class);

        $policy->forTable('new_secrets');
    }

    public function test_accepts_runtime_access_to_negotiation_and_document_tables(): void
    {
        $this->expectNotToPerformAssertions();

        (new RuntimeDatabasePrivileges)->assertGrants([
            'GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.`offer_negotiations` TO `safeaset_runtime`@`localhost`',
            'GRANT SELECT, INSERT, UPDATE, DELETE ON `safeaset_db`.`transaction_documents` TO `safeaset_runtime`@`localhost`',
        ], ['offer_negotiations', 'transaction_documents']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityBoundaryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->text('email');
            $table->string('email_hash')->unique();
            $table->text('phone');
            $table->string('password_hash');
            $table->string('status');
            $table->boolean('must_change_password')->default(false);
            $table->integer('failed_login_attempts')->default(0);
            $table->dateTime('lockout_until')->nullable();
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name');
        });
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->string('status');
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity');
        });
    }

    private function createUser(string $role = 'BUYER', string $status = 'ACTIVE'): User
    {
        $user = User::create([
            'username' => 'account', 'email' => 'account@example.test',
            'email_hash' => hash('sha256', 'account@example.test'), 'phone' => '081234567890',
            'password_hash' => Hash::make('Original!123'), 'status' => $status,
        ]);
        $roleId = DB::table('roles')->insertGetId(['role_name' => $role]);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId, 'status' => 'ACTIVE']);

        return $user;
    }

    public static function unprivilegedRoles(): array
    {
        return ['buyer' => ['BUYER'], 'seller' => ['SELLER'], 'agent' => ['AGENT']];
    }

    #[DataProvider('unprivilegedRoles')]
    public function test_non_admin_cannot_read_admin_accounts_or_reset_passwords(string $role): void
    {
        $user = $this->createUser($role);

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->post('/admin/users/'.$user->id.'/reset-password')->assertForbidden();

        $this->assertTrue(Hash::check('Original!123', $user->fresh()->password_hash));
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public static function inactiveStatuses(): array
    {
        return ['suspended' => ['SUSPENDED'], 'pending' => ['PENDING_EMAIL']];
    }

    #[DataProvider('inactiveStatuses')]
    public function test_inactive_account_with_existing_session_is_logged_out(string $status): void
    {
        $user = $this->createUser('ADMIN', $status);

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();

        $this->assertGuest();
    }

    public function test_old_password_session_is_rejected(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->withSession(['password_hash_web' => Hash::make('Earlier!123')])
            ->get('/change-password')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_failed_login_does_not_flash_password(): void
    {
        $this->post('/login', ['login' => 'missing', 'password' => 'Private!123'])
            ->assertSessionHasErrors('login')
            ->assertSessionHas('_old_input.login', 'missing')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_password_change_revokes_other_sessions_and_preserves_other_users(): void
    {
        $user = $this->createUser();
        config(['session.driver' => 'database']);
        foreach (['stolen-session' => $user->id, 'unrelated-session' => 999] as $id => $userId) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
        }

        $this->actingAs($user)->post('/change-password', [
            'current_password' => 'Original!123', 'password' => 'Replacement!123',
            'password_confirmation' => 'Replacement!123',
        ])->assertRedirect(route('home'));

        $this->assertTrue(Hash::check('Replacement!123', $user->fresh()->password_hash));
        $this->assertDatabaseMissing('sessions', ['id' => 'stolen-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'unrelated-session']);
    }

    public function test_wrong_current_password_cannot_change_password(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->post('/change-password', [
            'current_password' => 'Wrong!123', 'password' => 'Replacement!123',
            'password_confirmation' => 'Replacement!123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Original!123', $user->fresh()->password_hash));
    }

    public function test_registration_cannot_assign_admin_role_or_active_status(): void
    {
        $buyerRole = DB::table('roles')->insertGetId(['role_name' => 'BUYER']);
        DB::table('roles')->insert(['role_name' => 'ADMIN']);

        $this->post('/register', [
            'username' => 'new_member', 'email' => 'new@example.test', 'phone' => '081234567890',
            'password' => 'NewAccount!123', 'password_confirmation' => 'NewAccount!123',
            'role' => 'ADMIN', 'status' => 'ACTIVE', 'role_id' => 2,
        ])->assertRedirect(route('auth.form'));

        $this->assertDatabaseHas('users', ['username' => 'new_member', 'status' => 'PENDING_EMAIL']);
        $user = User::where('username', 'new_member')->firstOrFail();
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'role_id' => $buyerRole, 'status' => 'PENDING']);
        $this->assertFalse($user->isAdmin());
    }

    public function test_user_cannot_download_another_sellers_certificate(): void
    {
        $user = $this->createUser();
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('certificate_file_id');
        });
        DB::table('properties')->insert(['id' => 1, 'seller_id' => 999, 'certificate_file_id' => 1]);

        $this->actingAs($user)->get('/properties/1/certificate')->assertForbidden();
    }

    public function test_certificate_owner_can_download_the_private_file(): void
    {
        $user = $this->createUser('SELLER');
        Storage::fake('local');
        Storage::disk('local')->put('certificates/private.pdf', 'private-document');
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('certificate_file_id');
        });
        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->string('file_path');
            $table->string('file_name');
        });
        DB::table('uploaded_files')->insert(['id' => 1, 'file_path' => 'certificates/private.pdf', 'file_name' => 'certificate.pdf']);
        DB::table('properties')->insert(['id' => 1, 'seller_id' => $user->id, 'certificate_file_id' => 1]);

        $this->actingAs($user)->get('/properties/1/certificate')->assertOk()->assertDownload('certificate.pdf');
    }
}

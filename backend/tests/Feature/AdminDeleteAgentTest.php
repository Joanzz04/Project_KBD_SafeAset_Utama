<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\UploadedFile as UploadedFileRecord;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDeleteAgentTest extends TestCase
{
    private User $admin;

    private User $buyer;

    private User $seller;

    private User $agentA;

    private User $agentB;

    private UploadedFileRecord $certFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();
        $this->seedFixtures();
    }

    private function createMinimalSchema(): void
    {
        foreach ([
            'notifications',
            'sessions',
            'email_verifications',
            'offers',
            'transactions',
            'properties',
            'bank_accounts',
            'user_identities',
            'uploaded_files',
            'seller_applications',
            'transaction_logs',
            'user_roles',
            'roles',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name')->unique();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->text('email');
            $table->string('email_hash', 64)->nullable()->unique();
            $table->text('phone');
            $table->string('password_hash');
            $table->string('status')->default('ACTIVE');
            $table->boolean('must_change_password')->default(false);
            $table->integer('failed_login_attempts')->default(0);
            $table->dateTime('lockout_until')->nullable();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('role_id');
            $table->string('status')->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role');
            $table->string('action_name');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('seller_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('PENDING');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
        });

        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->string('mime_type');
            $table->integer('file_size');
            $table->string('file_path');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('user_identities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('nik_encrypted');
            $table->string('nik_blind_index')->unique();
            $table->unsignedBigInteger('ktp_file_id');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('account_number_encrypted');
            $table->text('masked_number');
            $table->text('bank_name');
            $table->text('account_holder_name')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->string('title');
            $table->decimal('price', 15, 2);
            $table->string('city');
            $table->string('district');
            $table->text('full_address_encrypted');
            $table->text('description')->nullable();
            $table->string('certificate_number_blind_index')->unique();
            $table->unsignedBigInteger('certificate_file_id');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->string('status')->default('PENDING_REVIEW');
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('buyer_id');
            $table->decimal('offer_price', 15, 2);
            $table->string('status')->default('SUBMITTED');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('buyer_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('agent_id');
            $table->decimal('agreed_price', 15, 2);
            $table->string('status')->default('AWAITING_ESCROW');
            $table->timestamps();
        });

        Schema::create('email_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token_hash');
            $table->dateTime('expires_at');
            $table->boolean('is_used')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedFixtures(): void
    {
        foreach (['BUYER', 'SELLER', 'AGENT', 'ADMIN'] as $name) {
            Role::create(['role_name' => $name]);
        }

        $this->admin = $this->createUserWithRole('admin_utama', 'admin@example.com', 'ADMIN');
        $this->buyer = $this->createUserWithRole('buyer_satu', 'buyer@example.com', 'BUYER');
        $this->seller = $this->createUserWithRole('seller_satu', 'seller@example.com', 'SELLER');
        $this->agentA = $this->createUserWithRole('agent_alpha', 'alpha@example.com', 'AGENT');
        $this->agentB = $this->createUserWithRole('agent_beta', 'beta@example.com', 'AGENT');

        $this->certFile = UploadedFileRecord::create([
            'file_name' => 'sertifikat.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'file_path' => 'certificates/test.pdf',
        ]);
    }

    private function createUserWithRole(string $username, string $email, string $roleName): User
    {
        $user = User::create([
            'username'             => $username,
            'email'                => $email,
            'email_hash'           => hash('sha256', strtolower($email)),
            'phone'                => '081234567890',
            'password_hash'        => Hash::make('Password!123'),
            'status'               => 'ACTIVE',
            'must_change_password' => false,
        ]);

        $roleId = Role::where('role_name', $roleName)->value('id');
        DB::table('user_roles')->insert([
            'user_id'    => $user->id,
            'role_id'    => $roleId,
            'status'     => 'ACTIVE',
            'created_at' => now(),
        ]);

        return $user;
    }

    public function test_admin_sees_delete_agent_buttons_on_kelola_agent_and_daftar_akun(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.agents.index'))
            ->assertOk()
            ->assertSee($this->agentA->username)
            ->assertSee('Hapus Akun')
            ->assertSee(route('admin.agents.destroy', $this->agentA));

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($this->agentA->username)
            ->assertSee('Hapus Agent')
            ->assertSee(route('admin.agents.destroy', $this->agentA));
    }

    public function test_non_admin_cannot_delete_agent_account(): void
    {
        foreach ([$this->buyer, $this->seller, $this->agentB] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->delete(route('admin.agents.destroy', $this->agentA), [
                    'delete_reason' => 'Tidak lagi bekerja di perusahaan.',
                ])
                ->assertStatus(403);
        }

        $this->assertDatabaseHas('users', ['id' => $this->agentA->id]);
    }

    public function test_admin_can_permanently_delete_clean_agent_from_kelola_agent(): void
    {
        DB::table('sessions')->insert([
            'id'            => 'sess-agent-a',
            'user_id'       => $this->agentA->id,
            'ip_address'    => '127.0.0.1',
            'user_agent'    => 'PHPUnit',
            'payload'       => 'test',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason' => 'Agent sudah mengundurkan diri dari SafeAset.',
            ]);

        $response->assertRedirect(route('admin.agents.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $this->agentA->id]);
        $this->assertDatabaseMissing('user_roles', ['user_id' => $this->agentA->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $this->agentA->id]);

        $log = AuditLog::where('action_name', 'AGENT_DELETED')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, (int) $log->actor_id);
        $this->assertStringContainsString('agent_alpha', (string) $log->new_value);
    }

    public function test_admin_deactivates_agent_with_audit_history_from_daftar_akun(): void
    {
        AuditLog::create([
            'transaction_id' => null,
            'actor_id'       => $this->agentA->id,
            'actor_role'     => 'AGENT',
            'action_name'    => 'LOGIN_SUCCESS',
            'ip_address'     => '127.0.0.1',
            'created_at'     => now(),
        ]);

        DB::table('sessions')->insert([
            'id'            => 'sess-agent-a-hist',
            'user_id'       => $this->agentA->id,
            'ip_address'    => '127.0.0.1',
            'user_agent'    => 'PHPUnit',
            'payload'       => 'test',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.users.index', ['role' => 'AGENT']))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason' => 'Masa kontrak kerja agent telah berakhir.',
            ]);

        $response->assertRedirect(route('admin.users.index', ['role' => 'AGENT']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id'     => $this->agentA->id,
            'status' => 'SUSPENDED',
        ]);

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $this->agentA->id,
            'status'  => 'REVOKED',
        ]);

        $this->assertDatabaseMissing('sessions', ['user_id' => $this->agentA->id]);
        $this->assertDatabaseHas('transaction_logs', ['action_name' => 'AGENT_DEACTIVATED']);

        // Tidak lagi tampil di daftar agent aktif (setelah flash dikonsumsi) atau pilihan agent seller.
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Agent nonaktif');

        $this->actingAs($this->admin)
            ->get(route('admin.agents.index'))
            ->assertOk()
            ->assertDontSee($this->agentA->username);

        $this->actingAs($this->seller)
            ->get(route('properties.create'))
            ->assertOk()
            ->assertDontSee($this->agentA->username)
            ->assertSee($this->agentB->username);

        // Tidak dapat login maupun mengakses dashboard agent.
        $this->actingAs($this->agentA)
            ->get(route('agent.dashboard'))
            ->assertStatus(403);
    }

    public function test_deleting_agent_with_active_workload_requires_replacement_and_reassigns(): void
    {
        $property = Property::create([
            'seller_id'                      => $this->seller->id,
            'title'                          => 'Rumah Antrean Validasi',
            'price'                          => 750000000,
            'city'                           => 'Bandung',
            'district'                       => 'Coblong',
            'full_address_encrypted'         => 'Jl. Dago No. 10',
            'description'                    => 'Properti contoh',
            'certificate_number_blind_index' => hash('sha256', 'CERT-AGENT-A'),
            'certificate_file_id'            => $this->certFile->id,
            'agent_id'                       => $this->agentA->id,
            'status'                         => 'PENDING_REVIEW',
        ]);

        $transaction = Transaction::create([
            'property_id'  => $property->id,
            'buyer_id'     => $this->buyer->id,
            'seller_id'    => $this->seller->id,
            'agent_id'     => $this->agentA->id,
            'agreed_price' => 740000000,
            'status'       => Transaction::STATUS_AWAITING_ESCROW,
        ]);

        // Tanpa replacement_agent_id harus ditolak.
        $failResponse = $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason' => 'Agent keluar dari perusahaan.',
            ]);

        $failResponse->assertRedirect(route('admin.agents.index'));
        $failResponse->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->agentA->id, 'status' => 'ACTIVE']);

        // Dengan replacement_agent_id = agentB, tugas dialihkan dan agentA dinonaktifkan (karena punya transaksi).
        $okResponse = $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason'        => 'Agent keluar dari perusahaan dan tugas dialihkan.',
                'replacement_agent_id' => $this->agentB->id,
            ]);

        $okResponse->assertRedirect(route('admin.agents.index'));
        $okResponse->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'id'       => $property->id,
            'agent_id' => $this->agentB->id,
        ]);

        $this->assertDatabaseHas('transactions', [
            'id'       => $transaction->id,
            'agent_id' => $this->agentB->id,
        ]);

        // Karena seluruh tugas aktif sudah dialihkan dan belum ada histori audit/transaksi lain, akun terhapus bersih.
        $this->assertDatabaseMissing('users', [
            'id' => $this->agentA->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id'   => $this->agentB->id,
        ]);
    }

    public function test_deleting_agent_with_active_workload_and_completed_history_reassigns_and_deactivates(): void
    {
        $pendingProperty = Property::create([
            'seller_id'                      => $this->seller->id,
            'title'                          => 'Rumah Antrean Baru',
            'price'                          => 650000000,
            'city'                           => 'Surabaya',
            'district'                       => 'Gubeng',
            'full_address_encrypted'         => 'Jl. Gubeng No. 5',
            'description'                    => 'Properti menunggu validasi',
            'certificate_number_blind_index' => hash('sha256', 'CERT-PENDING-2'),
            'certificate_file_id'            => $this->certFile->id,
            'agent_id'                       => $this->agentA->id,
            'status'                         => 'PENDING_REVIEW',
        ]);

        $soldProperty = Property::create([
            'seller_id'                      => $this->seller->id,
            'title'                          => 'Rumah Sudah Terjual',
            'price'                          => 500000000,
            'city'                           => 'Jakarta',
            'district'                       => 'Tebet',
            'full_address_encrypted'         => 'Jl. Tebet No. 2',
            'description'                    => 'Properti selesai',
            'certificate_number_blind_index' => hash('sha256', 'CERT-SOLD-2'),
            'certificate_file_id'            => $this->certFile->id,
            'agent_id'                       => $this->agentA->id,
            'status'                         => 'SOLD',
        ]);

        $completedTrx = Transaction::create([
            'property_id'  => $soldProperty->id,
            'buyer_id'     => $this->buyer->id,
            'seller_id'    => $this->seller->id,
            'agent_id'     => $this->agentA->id,
            'agreed_price' => 500000000,
            'status'       => Transaction::STATUS_COMPLETED,
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason'        => 'Agent resign setelah menangani transaksi sebelumnya.',
                'replacement_agent_id' => $this->agentB->id,
            ])
            ->assertRedirect(route('admin.agents.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'id'       => $pendingProperty->id,
            'agent_id' => $this->agentB->id,
        ]);

        $this->assertDatabaseHas('transactions', [
            'id'       => $completedTrx->id,
            'agent_id' => $this->agentA->id,
        ]);

        $this->assertDatabaseHas('users', [
            'id'     => $this->agentA->id,
            'status' => 'SUSPENDED',
        ]);

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $this->agentA->id,
            'status'  => 'REVOKED',
        ]);
    }

    public function test_admin_cannot_delete_non_agent_or_self_and_short_reason_fails_validation(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.agents.destroy', $this->buyer), [
                'delete_reason' => 'Percobaan menghapus akun buyer.',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->buyer->id]);

        $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->admin), [
                'delete_reason' => 'Percobaan menghapus akun sendiri.',
            ])
            ->assertRedirect(route('admin.agents.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->from(route('admin.agents.index'))
            ->delete(route('admin.agents.destroy', $this->agentA), [
                'delete_reason' => 'pendek',
            ])
            ->assertRedirect(route('admin.agents.index'))
            ->assertSessionHasErrors('delete_reason');

        $this->assertDatabaseHas('users', ['id' => $this->agentA->id]);
    }
}

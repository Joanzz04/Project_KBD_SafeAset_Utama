<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Role;
use App\Models\SellerApplication;
use App\Models\UploadedFile as UploadedFileRecord;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    private User $admin;

    private User $buyer;

    private User $agent;

    private User $seller;

    private SellerApplication $application;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();
        $this->registerSqliteFieldFunction();
        $this->seedUsersAndFixtures();
    }

    private function createMinimalSchema(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('user_identities');
        Schema::dropIfExists('uploaded_files');
        Schema::dropIfExists('seller_applications');
        Schema::dropIfExists('transaction_logs');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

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
            $table->text('rejection_reason')->nullable();
            $table->text('note')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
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
    }

    private function registerSqliteFieldFunction(): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $index = array_search($value, $list, true);

            return $index === false ? 0 : $index + 1;
        });
    }

    private function seedUsersAndFixtures(): void
    {
        foreach (['BUYER', 'SELLER', 'AGENT', 'ADMIN'] as $name) {
            Role::create(['role_name' => $name]);
        }

        $this->admin = $this->createUserWithRole('admin_test', 'admin@example.com', 'ADMIN');
        $this->buyer = $this->createUserWithRole('buyer_test', 'buyer@example.com', 'BUYER');
        $this->agent = $this->createUserWithRole('agent_test', 'agent@example.com', 'AGENT');
        $this->seller = $this->createUserWithRole('seller_test', 'seller@example.com', 'SELLER');

        $this->application = SellerApplication::create([
            'user_id' => $this->buyer->id,
            'status' => 'PENDING',
        ]);

        $certFile = UploadedFileRecord::create([
            'file_name' => 'sertifikat.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'file_path' => 'certificates/test.pdf',
        ]);

        $this->property = Property::create([
            'seller_id' => $this->seller->id,
            'title' => 'Rumah Contoh SafeAsset',
            'price' => 500000000,
            'city' => 'Jakarta',
            'district' => 'Setiabudi',
            'full_address_encrypted' => 'Jl. Contoh No. 1',
            'description' => 'Deskripsi contoh',
            'certificate_number_blind_index' => hash('sha256', 'CERT-001'),
            'certificate_file_id' => $certFile->id,
            'status' => 'PENDING_REVIEW',
        ]);
    }

    private function createUserWithRole(string $username, string $email, string $roleName): User
    {
        $user = User::create([
            'username' => $username,
            'email' => $email,
            'email_hash' => hash('sha256', strtolower($email)),
            'phone' => '081234567890',
            'password_hash' => Hash::make('Password!123'),
            'status' => 'ACTIVE',
            'must_change_password' => false,
        ]);

        $roleId = Role::where('role_name', $roleName)->value('id');
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'status' => 'ACTIVE',
            'created_at' => now(),
        ]);

        return $user;
    }

    public function test_guest_and_buyer_can_access_public_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Protect Your Future.');

        $this->actingAs($this->buyer)
            ->get('/')
            ->assertOk()
            ->assertSee('Protect Your Future.');
    }

    public function test_admin_visiting_home_route_is_redirected_to_admin_dashboard(): void
    {
        $this->actingAs($this->admin)
            ->get('/')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_pages_do_not_expose_public_beranda_links(): void
    {
        $homeUrl = route('home');

        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.audit.log'),
            route('admin.agents.index'),
            route('admin.agents.create'),
            route('admin.properties'),
            route('admin.seller-applications.index'),
            route('admin.seller-applications.show', $this->application),
            route('profile'),
            route('properties.show', $this->property),
        ];

        foreach ($adminRoutes as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertDoesNotMatchRegularExpression(
                '/<a\b[^>]*href=["\']' . preg_quote($homeUrl, '/') . '["\']/i',
                $html,
                "Admin view at {$url} still contains a link to public home ({$homeUrl})."
            );
            $this->assertStringNotContainsString('Kembali ke Beranda', $html, "Unexpected 'Kembali ke Beranda' at {$url}");
        }

        // Verify property show back button points to admin.properties for admin
        $this->actingAs($this->admin)
            ->get(route('properties.show', $this->property))
            ->assertOk()
            ->assertSee('Kembali ke Verifikasi Properti')
            ->assertSee(route('admin.properties'));
    }

    public function test_agent_still_sees_beranda_link(): void
    {
        $this->actingAs($this->agent)
            ->get(route('agent.dashboard'))
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('href="' . route('home') . '"', false);
    }
}

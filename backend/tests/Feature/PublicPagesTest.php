<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    private User $buyer;

    private User $seller;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        $this->createUsers();
    }

    public function test_home_empty_state_has_no_register_property_button_and_renames_invest_property(): void
    {
        foreach ([null, $this->buyer] as $actor) {
            $request = $actor ? $this->actingAs($actor) : $this;

            $response = $request->get(route('home'));
            $response->assertOk()
                ->assertSee('Belum ada properti yang tersedia.')
                ->assertDontSee('Daftarkan Properti Pertama')
                ->assertDontSee('Invest Securely')
                ->assertSee('Invest Property')
                ->assertSee(route('properties.catalog'), false)
                ->assertSee(route('invest.property'), false);
        }
    }

    public function test_properties_catalog_displays_empty_state_when_no_available_listings(): void
    {
        $this->get(route('properties.catalog'))
            ->assertOk()
            ->assertSee('Daftar Properti Terverifikasi')
            ->assertSee('Belum ada properti yang tersedia.')
            ->assertDontSee('Daftarkan Properti Pertama');
    }

    public function test_properties_catalog_lists_only_available_properties_and_supports_filters(): void
    {
        $jakartaHouse = $this->createProperty('Rumah Minimalis Kemang', 900000000, 'Jakarta Selatan', 'Kemang', 'AVAILABLE', 'cert-1');
        $bandungVilla = $this->createProperty('Villa Asri Dago', 2200000000, 'Bandung', 'Coblong', 'AVAILABLE', 'cert-2');
        $this->createProperty('Ruko Pending Review', 800000000, 'Surabaya', 'Gubeng', 'PENDING_REVIEW', 'cert-3');
        $this->createProperty('Rumah Sudah Terjual', 700000000, 'Jakarta Barat', 'Kembangan', 'SOLD', 'cert-4');

        $this->get(route('properties.catalog'))
            ->assertOk()
            ->assertSee($jakartaHouse->title)
            ->assertSee($bandungVilla->title)
            ->assertDontSee('Ruko Pending Review')
            ->assertDontSee('Rumah Sudah Terjual');

        $this->get(route('properties.catalog', ['location' => 'Kemang']))
            ->assertOk()
            ->assertSee($jakartaHouse->title)
            ->assertDontSee($bandungVilla->title);

        $this->get(route('properties.catalog', ['price_range' => '1b_3b']))
            ->assertOk()
            ->assertSee($bandungVilla->title)
            ->assertDontSee($jakartaHouse->title);

        $this->get(route('properties.catalog', ['q' => 'TidakAdaPropertiIni']))
            ->assertOk()
            ->assertSee('Tidak ada properti yang cocok dengan pencarian Anda.');
    }

    public function test_invest_property_page_adapts_by_role_and_lets_seller_upload_property(): void
    {
        // Guest melihat ajakan masuk/daftar.
        $this->get(route('invest.property'))
            ->assertOk()
            ->assertSee('Invest Property')
            ->assertSee(route('auth.form'), false)
            ->assertDontSee('Invest Securely')
            ->assertDontSee('name="certificate_file"', false);

        // Buyer diminta verifikasi KYC Seller terlebih dahulu.
        $this->actingAs($this->buyer)
            ->get(route('invest.property'))
            ->assertOk()
            ->assertSee(route('seller.apply'), false)
            ->assertDontSee('name="certificate_file"', false);

        // Seller melihat form upload properti beserta pilihan agent aktif.
        $this->flushSession();
        $this->actingAs($this->seller)
            ->get(route('invest.property'))
            ->assertOk()
            ->assertSee('Upload &amp; Daftarkan Properti Baru', false)
            ->assertSee(route('properties.store'), false)
            ->assertSee($this->agent->username)
            ->assertSee('name="certificate_file"', false)
            ->assertSee('name="property_photos[]"', false);

        // Seller dapat langsung mengunggah properti dari halaman Invest Property.
        Storage::fake('local');

        $response = $this->actingAs($this->seller)
            ->from(route('invest.property'))
            ->post(route('properties.store'), [
                'title' => 'Rumah Siap Huni Cilacap',
                'agent_id' => $this->agent->id,
                'price' => 650000000,
                'certificate_number' => 'SHM 7788/2026',
                'city' => 'Cilacap',
                'district' => 'Cilacap Tengah',
                'full_address' => 'Jl. Ahmad Yani No. 15',
                'description' => 'Rumah strategis dekat pusat kota.',
                'certificate_file' => UploadedFile::fake()->create('sertifikat.pdf', 200, 'application/pdf'),
                'property_photos' => [
                    UploadedFile::fake()->image('depan.jpg', 800, 600),
                ],
            ]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'seller_id' => $this->seller->id,
            'agent_id' => $this->agent->id,
            'title' => 'Rumah Siap Huni Cilacap',
            'status' => 'PENDING_REVIEW',
        ]);
        $this->assertSame(1, DB::table('property_photos')->count());
    }

    private function createSchema(): void
    {
        foreach ([
            'notifications', 'transaction_logs', 'property_photos', 'properties',
            'seller_applications', 'uploaded_files', 'user_roles', 'roles', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('role_name')->unique();
        });

        Schema::create('users', function (Blueprint $table): void {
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

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->string('status')->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('seller_applications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('PENDING');
            $table->text('note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('uploaded_files', function (Blueprint $table): void {
            $table->id();
            $table->string('file_name')->default('certificate.pdf');
            $table->string('mime_type')->default('application/pdf');
            $table->integer('file_size')->default(1);
            $table->string('file_path')->default('certificates/test.pdf');
            $table->timestamp('created_at')->nullable();
        });
        DB::table('uploaded_files')->insert(['id' => 1]);

        Schema::create('properties', function (Blueprint $table): void {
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

        Schema::create('property_photos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('file_id');
            $table->timestamps();
        });

        Schema::create('transaction_logs', function (Blueprint $table): void {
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

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    private function createUsers(): void
    {
        foreach (['BUYER', 'SELLER', 'AGENT'] as $roleName) {
            Role::create(['role_name' => $roleName]);
        }

        $this->buyer = $this->createUserWithRole('buyer_public', 'BUYER');
        $this->seller = $this->createUserWithRole('seller_public', 'SELLER');
        $this->agent = $this->createUserWithRole('agent_public', 'AGENT');
    }

    private function createUserWithRole(string $username, string $roleName): User
    {
        $user = User::create([
            'username' => $username,
            'email' => $username.'@example.test',
            'email_hash' => hash('sha256', $username.'@example.test'),
            'phone' => '081234567890',
            'password_hash' => bcrypt('Password!123'),
            'status' => 'ACTIVE',
            'must_change_password' => false,
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => Role::where('role_name', $roleName)->value('id'),
            'status' => 'ACTIVE',
            'created_at' => now(),
        ]);

        return $user;
    }

    private function createProperty(
        string $title,
        float $price,
        string $city,
        string $district,
        string $status,
        string $certKey
    ): Property {
        return Property::create([
            'seller_id' => $this->seller->id,
            'title' => $title,
            'price' => $price,
            'city' => $city,
            'district' => $district,
            'full_address_encrypted' => 'Jl. Contoh No. 1',
            'description' => 'Properti terverifikasi untuk pengujian.',
            'certificate_number_blind_index' => hash('sha256', $certKey),
            'certificate_file_id' => 1,
            'status' => $status,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfferNegotiationTest extends TestCase
{
    private User $buyer;

    private User $seller;

    private User $agent;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        $this->createUsersAndProperty();
    }

    public function test_seller_counter_offer_updates_price_and_resets_the_72_hour_expiry(): void
    {
        $this->travelTo(now()->startOfSecond());
        $offer = $this->createOffer();

        $this->actingAs($this->seller)
            ->post(route('offers.counter', $offer), ['counter_price' => 450000000])
            ->assertSessionHas('success');

        $offer->refresh();
        $this->assertSame(Offer::STATUS_COUNTERED, $offer->status);
        $this->assertSame('450000000.00', $offer->counter_price);
        $this->assertSame(now()->addHours(72)->toDateTimeString(), $offer->expires_at->toDateTimeString());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->buyer->id,
        ]);
    }

    public function test_initial_offer_expires_after_72_hours(): void
    {
        $this->travelTo(now()->startOfSecond());

        $this->actingAs($this->buyer)
            ->post(route('offers.store', $this->property), ['offer_price' => 400000000])
            ->assertRedirect(route('offers.mine'));

        $offer = Offer::query()->sole();
        $this->assertSame(Offer::STATUS_SUBMITTED, $offer->status);
        $this->assertSame(now()->addHours(72)->toDateTimeString(), $offer->expires_at->toDateTimeString());
    }

    public function test_offer_migration_backfills_expiry_for_existing_active_offers(): void
    {
        $createdAt = now()->subHours(80)->startOfSecond();

        Schema::drop('offers');
        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('buyer_id');
            $table->decimal('offer_price', 15, 2);
            $table->string('status')->default('SUBMITTED');
            $table->timestamps();
        });

        $offerId = DB::table('offers')->insertGetId([
            'property_id' => $this->property->id,
            'buyer_id' => $this->buyer->id,
            'offer_price' => 400000000,
            'status' => Offer::STATUS_SUBMITTED,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $migration = require database_path('migrations/2026_12_05_145503_add_counter_price_and_expiry_to_offers_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('offers', 'counter_price'));
        $this->assertTrue(Schema::hasColumn('offers', 'expires_at'));
        $this->assertTrue(Schema::hasIndex('offers', 'idx_offers_status_expires_at'));
        $this->assertDatabaseHas('offers', [
            'id' => $offerId,
            'expires_at' => $createdAt->copy()->addHours(72)->toDateTimeString(),
        ]);
    }

    public function test_buyer_accepting_counter_offer_starts_transaction_at_counter_price(): void
    {
        $offer = $this->createOffer([
            'status' => Offer::STATUS_COUNTERED,
            'counter_price' => 475000000,
        ]);

        $this->actingAs($this->buyer)
            ->post(route('offers.accept-counter', $offer))
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'property_id' => $this->property->id,
            'buyer_id' => $this->buyer->id,
            'seller_id' => $this->seller->id,
            'agent_id' => $this->agent->id,
            'agreed_price' => '475000000.00',
            'status' => 'AWAITING_ESCROW',
        ]);
        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'status' => Offer::STATUS_ACCEPTED,
        ]);
        $this->assertDatabaseHas('properties', [
            'id' => $this->property->id,
            'status' => 'RESERVED',
        ]);
    }

    public function test_expire_offers_command_marks_elapsed_counter_offer_expired(): void
    {
        $offer = $this->createOffer([
            'status' => Offer::STATUS_COUNTERED,
            'counter_price' => 475000000,
            'expires_at' => now()->subSecond(),
        ]);

        Artisan::call('app:expire-offers');

        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'status' => Offer::STATUS_EXPIRED,
        ]);
        $this->assertDatabaseHas('transaction_logs', [
            'action_name' => 'OFFER_EXPIRED',
        ]);
    }

    public function test_buyer_cannot_accept_an_expired_counter_offer(): void
    {
        $offer = $this->createOffer([
            'status' => Offer::STATUS_COUNTERED,
            'counter_price' => 475000000,
            'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($this->buyer)
            ->post(route('offers.accept-counter', $offer))
            ->assertSessionHas('error', 'Masa berlaku penawaran sudah berakhir.');

        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'status' => Offer::STATUS_EXPIRED,
        ]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_seller_cannot_accept_or_reject_offer_after_expiry(): void
    {
        $acceptOffer = $this->createOffer(['expires_at' => now()->subSecond()]);
        $rejectOffer = $this->createOffer([
            'buyer_id' => $this->createUserWithRole('other-buyer-test', 'BUYER')->id,
            'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($this->seller)
            ->post(route('offers.accept', $acceptOffer))
            ->assertSessionHas('error', 'Masa berlaku penawaran sudah berakhir.');
        $this->assertDatabaseHas('offers', [
            'id' => $acceptOffer->id,
            'status' => Offer::STATUS_EXPIRED,
        ]);

        $this->actingAs($this->seller)
            ->post(route('offers.reject', $rejectOffer))
            ->assertSessionHas('error', 'Masa berlaku penawaran sudah berakhir.');
        $this->assertDatabaseHas('offers', [
            'id' => $rejectOffer->id,
            'status' => Offer::STATUS_EXPIRED,
        ]);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_offer_lists_show_due_pending_offers_as_expired(): void
    {
        $offer = $this->createOffer(['expires_at' => now()->subSecond()]);

        $this->actingAs($this->buyer)
            ->get(route('offers.mine'))
            ->assertOk()
            ->assertSee('Kedaluwarsa');

        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'status' => Offer::STATUS_EXPIRED,
        ]);
    }

    public function test_offer_lists_expire_only_one_hundred_due_offers_per_request(): void
    {
        $offers = [];
        for ($index = 0; $index < 105; $index++) {
            $offers[] = [
                'property_id' => $this->property->id,
                'buyer_id' => $this->buyer->id,
                'offer_price' => 400000000 + $index,
                'status' => Offer::STATUS_SUBMITTED,
                'expires_at' => now()->subMinute(),
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ];
        }
        DB::table('offers')->insert($offers);

        $this->actingAs($this->buyer)->get(route('offers.mine'))->assertOk();

        $this->assertSame(100, DB::table('offers')->where('status', Offer::STATUS_EXPIRED)->count());
        $this->assertSame(5, DB::table('offers')->where('status', Offer::STATUS_SUBMITTED)->count());
    }

    public function test_buyer_can_decline_counter_offer_and_seller_is_notified(): void
    {
        $offer = $this->createOffer([
            'status' => Offer::STATUS_COUNTERED,
            'counter_price' => 475000000,
        ]);

        $this->actingAs($this->buyer)
            ->post(route('offers.withdraw', $offer))
            ->assertSessionHas('success', 'Tawaran balik ditolak.');

        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'status' => Offer::STATUS_REJECTED,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->seller->id,
            'type' => 'App\\Notifications\\InAppNotification',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function createOffer(array $attributes = []): Offer
    {
        return Offer::create(array_merge([
            'property_id' => $this->property->id,
            'buyer_id' => $this->buyer->id,
            'offer_price' => 400000000,
            'status' => Offer::STATUS_SUBMITTED,
            'expires_at' => now()->addHours(Offer::VALIDITY_HOURS),
        ], $attributes));
    }

    private function createUsersAndProperty(): void
    {
        foreach (['BUYER', 'SELLER', 'AGENT'] as $roleName) {
            Role::create(['role_name' => $roleName]);
        }

        $this->buyer = $this->createUserWithRole('buyer-test', 'BUYER');
        $this->seller = $this->createUserWithRole('seller-test', 'SELLER');
        $this->agent = $this->createUserWithRole('agent-test', 'AGENT');

        $this->property = Property::create([
            'seller_id' => $this->seller->id,
            'title' => 'Rumah Uji',
            'price' => 500000000,
            'city' => 'Jakarta',
            'district' => 'Setiabudi',
            'full_address_encrypted' => 'Alamat Uji',
            'certificate_number_blind_index' => hash('sha256', Str::random()),
            'certificate_file_id' => 1,
            'agent_id' => $this->agent->id,
            'status' => 'AVAILABLE',
        ]);
    }

    private function createUserWithRole(string $username, string $roleName): User
    {
        $user = User::create([
            'username' => $username,
            'email' => $username.'@example.test',
            'email_hash' => hash('sha256', $username),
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

    private function createSchema(): void
    {
        foreach ([
            'notifications', 'transaction_logs', 'transactions', 'offers', 'properties',
            'uploaded_files', 'user_roles', 'roles', 'users',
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

        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('buyer_id');
            $table->decimal('offer_price', 15, 2);
            $table->decimal('counter_price', 15, 2)->nullable();
            $table->string('status')->default('SUBMITTED');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('buyer_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('agent_id');
            $table->decimal('agreed_price', 15, 2);
            $table->string('status')->default('AWAITING_ESCROW');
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
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
}

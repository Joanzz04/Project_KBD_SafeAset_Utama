<?php

namespace Tests\Feature;

use App\Services\EncryptionKeyRotator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class EncryptionKeyRotationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32)), 'app.certificate_index_key' => null]);
        Crypt::swap(new Encrypter(str_repeat('t', 32), 'AES-256-CBC'));
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->text('email');
            $table->text('phone')->nullable();
        });
        Schema::create('user_identities', function (Blueprint $table) {
            $table->id();
            $table->text('nik_encrypted');
            $table->string('nik_blind_index');
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
        });
    }

    private function createFixtures(): array
    {
        Storage::fake('local');
        $encryptedEmail = Crypt::encryptString('member@example.test');
        DB::table('users')->insert(['id' => 1, 'email' => $encryptedEmail, 'phone' => null]);
        DB::table('user_identities')->insert([
            'id' => 1, 'nik_encrypted' => Crypt::encryptString('0000000000000001'),
            'nik_blind_index' => hash_hmac('sha256', '0000000000000001', config('app.key')),
        ]);
        DB::table('sessions')->insert(['id' => 'existing-session']);
        $encryptedFile = Crypt::encryptString('private-image-content');
        Storage::disk('local')->put('kyc/1/identity.enc', $encryptedFile);

        return [$encryptedEmail, $encryptedFile];
    }

    public function test_rotation_preserves_plaintext_updates_indexes_and_revokes_sessions(): void
    {
        $this->createFixtures();
        $oldKey = config('app.key');
        $newKey = 'base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));
        $new = new Encrypter(base64_decode(substr($newKey, 7)), 'AES-256-CBC');
        $certificateKey = null;

        app(EncryptionKeyRotator::class)->rotate($newKey, true, function (string $key) use (&$certificateKey): void {
            $certificateKey = $key;
        });

        $email = DB::table('users')->value('email');
        $this->assertSame('member@example.test', $new->decryptString($email));
        $this->assertSame('private-image-content', $new->decryptString(Storage::disk('local')->get('kyc/1/identity.enc')));
        $this->assertSame($oldKey, $new->decryptString($certificateKey));
        $this->assertDatabaseHas('user_identities', ['nik_blind_index' => hash_hmac('sha256', '0000000000000001', $newKey)]);
        $this->assertDatabaseMissing('sessions', ['id' => 'existing-session']);
        $this->expectException(DecryptException::class);
        Crypt::decryptString($email);
    }

    public function test_preview_does_not_modify_data_files_or_sessions(): void
    {
        [$email, $file] = $this->createFixtures();
        $newKey = 'base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));

        $result = app(EncryptionKeyRotator::class)->rotate($newKey);

        $this->assertSame(2, $result['rows']);
        $this->assertSame(1, $result['files']);
        $this->assertDatabaseHas('users', ['email' => $email]);
        $this->assertDatabaseHas('sessions', ['id' => 'existing-session']);
        $this->assertSame($file, Storage::disk('local')->get('kyc/1/identity.enc'));
    }

    public function test_configuration_failure_restores_database_and_private_files(): void
    {
        [$email, $file] = $this->createFixtures();
        $newKey = 'base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));

        try {
            app(EncryptionKeyRotator::class)->rotate($newKey, true, function (): void {
                throw new RuntimeException('Simulated configuration write failure.');
            });
            $this->fail('Expected configuration failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated configuration write failure.', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['email' => $email]);
        $this->assertDatabaseHas('sessions', ['id' => 'existing-session']);
        $this->assertSame($file, Storage::disk('local')->get('kyc/1/identity.enc'));
    }
}

<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Membuat (atau menyegarkan) satu akun ADMIN.
     *
     * Kenapa seeder, bukan INSERT di file SQL? Kolom email & phone memakai
     * cast 'encrypted' yang bergantung pada APP_KEY tiap mesin, jadi ciphertext
     * tidak bisa dibagi lewat dump SQL. Seeder memakai model User sehingga
     * enkripsi dilakukan oleh aplikasi.
     *
     * Kredensial bisa diatur lewat .env:
     *   ADMIN_USERNAME, ADMIN_EMAIL, ADMIN_PASSWORD, ADMIN_PHONE
     * Kalau ADMIN_PASSWORD kosong dan akun belum ada, password acak dibuat
     * dan ditampilkan sekali. Seeding ulang tidak mengubah password lama.
     */
    public function run(): void
    {
        $username = env('ADMIN_USERNAME', 'admin');
        $email    = env('ADMIN_EMAIL', 'admin.safeaset@gmail.com');
        $phone    = env('ADMIN_PHONE', '081200000000');
        $envPass  = env('ADMIN_PASSWORD');

        $role = Role::firstOrCreate(['role_name' => 'ADMIN']);

        $user   = User::firstOrNew(['username' => $username]);
        $isNew  = ! $user->exists;
        $useEnv = filled($envPass);

        $user->email      = $email;
        $user->email_hash = hash('sha256', strtolower(trim($email)));
        $user->phone      = $phone;
        $user->status     = 'ACTIVE';

        // Password hanya diset saat akun baru dibuat atau saat ADMIN_PASSWORD
        // diisi eksplisit — supaya seeding ulang tidak mereset password.
        $generated = false;
        $plain     = null;

        if ($useEnv) {
            $plain = $envPass;
            $user->password_hash = Hash::make($plain);
        } elseif ($isNew) {
            $plain     = Str::password(14, symbols: false); // tanpa simbol agar mudah disalin
            $generated = true;
            $user->password_hash = Hash::make($plain);
        }

        $user->save();

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $user->id],
            ['role_id' => $role->id, 'status' => 'ACTIVE']
        );

        $this->command?->info('Akun ADMIN siap dipakai:');
        $this->command?->line('  username : ' . $username);
        $this->command?->line('  email    : ' . $email);

        if ($generated) {
            $this->command?->line('  password : ' . $plain . '   <- dibuat otomatis, simpan sekarang');
            $this->command?->warn('Ganti password ini setelah login pertama.');
        } elseif ($useEnv) {
            $this->command?->line('  password : sesuai ADMIN_PASSWORD di .env');
        } else {
            $this->command?->line('  password : tidak diubah (pakai password lama akun ini)');
        }
    }
}

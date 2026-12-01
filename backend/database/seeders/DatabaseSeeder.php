<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Catatan: factory bawaan Laravel tidak dipakai karena tabel `users`
     * proyek ini memakai skema sendiri (username, phone, password_hash),
     * bukan kolom `name`/`password` bawaan Laravel.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
    }
}

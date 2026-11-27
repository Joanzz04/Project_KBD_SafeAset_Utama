<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hapus UNIQUE dari ciphertext email.
            $table->dropUnique('email');

            // Ciphertext membutuhkan ruang lebih besar.
            $table->text('email')->nullable(false)->change();
            $table->text('phone')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Kembalikan struktur sebelumnya.
            $table->string('email', 255)->nullable(false)->change();
            $table->string('phone', 50)->nullable(false)->change();

            // Pulihkan indeks lama.
            $table->unique('email', 'email');
        });
    }
};

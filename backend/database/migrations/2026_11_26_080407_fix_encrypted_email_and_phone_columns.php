<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        // 1. Lepas index UNIQUE pada email, apa pun nama index-nya
        //    (DB baru: users_email_unique; DB dari safeaset.sql: email).
        $emailUnique = collect(Schema::getIndexes('users'))->first(
            fn (array $index) => $index['unique'] && $index['columns'] === ['email']
        );

        if ($emailUnique) {
            Schema::table('users', function (Blueprint $table) use ($emailUnique) {
                $table->dropUnique($emailUnique['name']);
            });
        }

        // 2. Ubah email & phone ke TEXT hanya kalau tipenya belum TEXT.
        $columns = collect(Schema::getColumns('users'))->keyBy('name');

        $toText = collect(['email', 'phone'])
            ->filter(fn (string $col) => isset($columns[$col]) && $columns[$col]['type_name'] !== 'text')
            ->all();

        if ($toText === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($toText, $columns) {
            foreach ($toText as $col) {
                $table->text($col)->nullable((bool) $columns[$col]['nullable'])->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $columns = collect(Schema::getColumns('users'))->keyBy('name');

        Schema::table('users', function (Blueprint $table) use ($columns) {
            // Kembalikan struktur sebelumnya (perhatikan: data > panjang kolom akan terpotong).
            if (($columns['email']['type_name'] ?? null) === 'text') {
                $table->string('email', 255)->nullable((bool) $columns['email']['nullable'])->change();
            }
            if (($columns['phone']['type_name'] ?? null) === 'text') {
                $table->string('phone', 50)->nullable((bool) $columns['phone']['nullable'])->change();
            }
        });

        // Pulihkan indeks unik email hanya kalau belum ada.
        $hasEmailUnique = collect(Schema::getIndexes('users'))->contains(
            fn (array $index) => $index['unique'] && $index['columns'] === ['email']
        );

        if (! $hasEmailUnique) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email', 'email');
            });
        }
    }
};

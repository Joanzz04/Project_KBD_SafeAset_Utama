<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Idempoten: lewati kalau kolom sudah ada (mis. DB dibuat dari safeaset.sql).
        if (Schema::hasColumn('users', 'email_hash')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)
                  ->nullable()
                  ->unique();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'email_hash')) {
            return;
        }

        // Lepas index unik dulu kalau ada, supaya dropColumn tidak gagal.
        $unique = collect(Schema::getIndexes('users'))->first(
            fn (array $index) => $index['unique'] && $index['columns'] === ['email_hash']
        );

        Schema::table('users', function (Blueprint $table) use ($unique) {
            if ($unique) {
                $table->dropUnique($unique['name']);
            }
            $table->dropColumn('email_hash');
        });
    }
};

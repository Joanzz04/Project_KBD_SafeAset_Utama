<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan kolom public_id (UUID)
        Schema::table('properties', function (Blueprint $table) {
            $table->uuid('public_id')->nullable()->unique()->after('id');
        });

        // 2. Isi public_id untuk data properti yang sudah ada di database
        $properties = DB::table('properties')->get();
        foreach ($properties as $property) {
            DB::table('properties')
                ->where('id', $property->id)
                ->update(['public_id' => (string) Str::uuid()]);
        }

        // 3. Wajibkan kolom public_id (tidak boleh null lagi)
        Schema::table('properties', function (Blueprint $table) {
            $table->uuid('public_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('public_id');
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('properties', 'public_id')) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->string('public_id', 32)->unique()->nullable()->after('id');
                $table->index('public_id', 'idx_properties_public_id');
            });
        }

        \App\Models\Property::whereNull('public_id')
            ->chunkById(500, function ($properties) {
                foreach ($properties as $property) {
                    $property->update(['public_id' => 'PROP-' . Str::random(12)]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasIndex('properties', 'idx_properties_public_id')) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->dropIndex('idx_properties_public_id');
            });
        }

        if (Schema::hasColumn('properties', 'public_id')) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->dropColumn('public_id');
            });
        }
    }
};

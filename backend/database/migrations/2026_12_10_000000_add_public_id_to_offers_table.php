<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('offers', 'public_id')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->string('public_id', 32)->unique()->nullable()->after('id');
                $table->index('public_id', 'idx_offers_public_id');
            });
        }

        // Backfill offers yang belum punya public_id
        \App\Models\Offer::whereNull('public_id')
            ->chunkById(500, function ($offers) {
                foreach ($offers as $offer) {
                    $offer->update(['public_id' => 'OFF-' . Str::random(12)]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasIndex('offers', 'idx_offers_public_id')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->dropIndex('idx_offers_public_id');
            });
        }

        if (Schema::hasColumn('offers', 'public_id')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->dropColumn('public_id');
            });
        }
    }
};

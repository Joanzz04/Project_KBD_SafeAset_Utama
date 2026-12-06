<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('offers', 'counter_price')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->decimal('counter_price', 15, 2)->nullable()->after('offer_price');
            });
        }

        if (! Schema::hasColumn('offers', 'expires_at')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->timestamp('expires_at')->nullable()->after('status');
            });
        }

        if (! Schema::hasIndex('offers', 'idx_offers_status_expires_at')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->index(['status', 'expires_at'], 'idx_offers_status_expires_at');
            });
        }

        DB::table('offers')
            ->whereIn('status', ['SUBMITTED', 'COUNTERED'])
            ->whereNull('expires_at')
            ->orderBy('id')
            ->chunkById(500, function ($offers): void {
                foreach ($offers as $offer) {
                    DB::table('offers')
                        ->where('id', $offer->id)
                        ->update([
                            'expires_at' => Carbon::parse($offer->created_at)
                                ->addHours(72)
                                ->toDateTimeString(),
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('offers', 'idx_offers_status_expires_at')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->dropIndex('idx_offers_status_expires_at');
            });
        }

        $columns = array_values(array_filter(
            ['counter_price', 'expires_at'],
            fn (string $column): bool => Schema::hasColumn('offers', $column)
        ));

        if ($columns !== []) {
            Schema::table('offers', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};

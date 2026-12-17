<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transactions', 'public_id')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->string('public_id', 32)->unique()->nullable()->after('id');
                $table->index('public_id', 'idx_transactions_public_id');
            });
        }

        \App\Models\Transaction::whereNull('public_id')
            ->chunkById(500, function ($transactions) {
                foreach ($transactions as $transaction) {
                    $transaction->update(['public_id' => 'TXN-' . Str::random(12)]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasIndex('transactions', 'idx_transactions_public_id')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropIndex('idx_transactions_public_id');
            });
        }

        if (Schema::hasColumn('transactions', 'public_id')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropColumn('public_id');
            });
        }
    }
};

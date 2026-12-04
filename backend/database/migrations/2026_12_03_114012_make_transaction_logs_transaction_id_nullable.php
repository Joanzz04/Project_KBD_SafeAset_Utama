<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $foreignKey = collect(Schema::getForeignKeys('transaction_logs'))
            ->first(fn (array $key): bool => $key['columns'] === ['transaction_id']);

        if ($foreignKey !== null) {
            Schema::table('transaction_logs', function (Blueprint $table) use ($foreignKey): void {
                $table->dropForeign($foreignKey['name']);
            });
        }

        Schema::table('transaction_logs', function (Blueprint $table): void {
            $table->bigInteger('transaction_id')->nullable()->change();
            $table->foreign('transaction_id')
                ->references('id')
                ->on('transactions')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('transaction_logs')->whereNull('transaction_id')->exists()) {
            throw new RuntimeException(
                'Cannot make transaction_logs.transaction_id required while audit rows have no transaction.'
            );
        }

        $foreignKey = collect(Schema::getForeignKeys('transaction_logs'))
            ->first(fn (array $key): bool => $key['columns'] === ['transaction_id']);

        if ($foreignKey !== null) {
            Schema::table('transaction_logs', function (Blueprint $table) use ($foreignKey): void {
                $table->dropForeign($foreignKey['name']);
            });
        }

        Schema::table('transaction_logs', function (Blueprint $table): void {
            $table->bigInteger('transaction_id')->nullable(false)->change();
            $table->foreign('transaction_id')
                ->references('id')
                ->on('transactions')
                ->cascadeOnDelete();
        });
    }
};

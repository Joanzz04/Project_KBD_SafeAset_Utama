<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Memastikan hanya ada 1 transaksi "AKTIF" untuk setiap properti.
        Schema::table('transactions', function (Blueprint $table) {
            $table->unique(
                ['property_id', 'status'], 
                'unique_active_transaction'
            )->whereIn('status', [
                'AWAITING_ESCROW', 
                'ESCROW_FUNDED', 
                'IN_VERIFICATION', 
                'DISPUTED'
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('unique_active_transaction');
        });
    }
};
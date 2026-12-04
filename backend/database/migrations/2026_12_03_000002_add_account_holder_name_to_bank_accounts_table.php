<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama pemilik rekening (terenkripsi aplikasi, jadi TEXT).
     * Dipakai admin untuk mencocokkan dengan nama di KTP saat verifikasi seller.
     * Nullable agar baris lama tidak error. Idempoten untuk DB dari safeaset.sql.
     */
    public function up(): void
    {
        if (! Schema::hasTable('bank_accounts') || Schema::hasColumn('bank_accounts', 'account_holder_name')) {
            return;
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->text('account_holder_name')->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bank_accounts') || ! Schema::hasColumn('bank_accounts', 'account_holder_name')) {
            return;
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn('account_holder_name');
        });
    }
};

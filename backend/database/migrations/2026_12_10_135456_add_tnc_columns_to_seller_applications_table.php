<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_applications', function (Blueprint $table) {
            $table->string('tnc_version', 20)->nullable()->after('status');
            $table->timestamp('tnc_accepted_at')->nullable()->after('tnc_version');
            $table->string('tnc_ip', 45)->nullable()->after('tnc_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('seller_applications', function (Blueprint $table) {
            $table->dropColumn(['tnc_version', 'tnc_accepted_at', 'tnc_ip']);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto properti yang diunggah seller saat pengajuan listing.
     * Satu properti boleh memiliki banyak foto (1 properti : N property_photos).
     */
    public function up(): void
    {
        if (Schema::hasTable('property_photos')) {
            return;
        }

        Schema::create('property_photos', function (Blueprint $table) {
            $table->id(); // PK sendiri, bukan target FK

            // properties.id dan uploaded_files.id bertipe BIGINT SIGNED (safeaset.sql).
            // Jangan pakai foreignId() (UNSIGNED) agar tidak error 3780.
            $table->bigInteger('property_id');
            $table->bigInteger('file_id');

            $table->timestamps();

            $table->index('property_id');
            $table->index('file_id');

            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->foreign('file_id')->references('id')->on('uploaded_files')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_photos');
    }
};

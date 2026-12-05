<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel notifikasi bawaan Laravel (database notifications).
     * Isi `data` hanya berisi judul, pesan singkat, dan tautan. JANGAN memasukkan PII
     * (email, telepon, NIK, rekening) ke dalamnya karena kolom ini tidak terenkripsi.
     *
     * Idempoten: dilewati kalau tabel sudah ada (mis. DB dibuat dari safeaset.sql).
     */
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
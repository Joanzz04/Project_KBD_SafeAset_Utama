<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengajuan upgrade BUYER -> SELLER.
     *
     * Data identitas dan rekening TIDAK disimpan di sini, tapi memakai tabel yang
     * sudah ada di safeaset.sql: user_identities (NIK + foto KTP), uploaded_files, bank_accounts.
     * Tabel ini hanya menyimpan status review.
     *
     * Idempoten: dilewati kalau tabel sudah ada (mis. DB dibuat dari safeaset.sql).
     */
    public function up(): void
    {
        if (Schema::hasTable('seller_applications')) {
            // DB lama (dibuat dari safeaset.sql) sudah punya tabel, tetapi belum
            // punya kolom rejection_reason. Tambahkan tanpa membuat ulang tabel.
            if (! Schema::hasColumn('seller_applications', 'rejection_reason')) {
                Schema::table('seller_applications', function (Blueprint $table) {
                    $table->text('rejection_reason')->nullable()->after('status');
                });
            }

            return;
        }

        Schema::create('seller_applications', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED, cukup karena tidak jadi target FK

            // PENTING: users.id di safeaset.sql bertipe BIGINT SIGNED.
            // Jangan pakai foreignId() (UNSIGNED), karena MySQL menolak FK beda tipe (error 3780).
            $table->bigInteger('user_id');

            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->text('rejection_reason')->nullable();

            $table->bigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('seller_applications')) {
            return;
        }

        // Jangan drop tabel lama yang dibuat dari safeaset.sql; cukup lepas
        // kolom yang ditambahkan migrasi ini.
        if (Schema::hasColumn('seller_applications', 'review_note')) {
            if (Schema::hasColumn('seller_applications', 'rejection_reason')) {
                Schema::table('seller_applications', function (Blueprint $table) {
                    $table->dropColumn('rejection_reason');
                });
            }

            return;
        }

        Schema::dropIfExists('seller_applications');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * bank_name dan masked_number kini terenkripsi aplikasi (cast 'encrypted' di model BankAccount).
     * Hasil enkripsi jauh lebih panjang dari VARCHAR(100)/VARCHAR(50), jadi kolom dilebarkan ke TEXT.
     * Idempoten: dilewati jika sudah TEXT (mis. DB dibuat dari safeaset.sql terbaru).
     */
    public function up(): void
    {
        if (! Schema::hasTable('bank_accounts')) {
            return;
        }

        $columns = collect(Schema::getColumns('bank_accounts'))->keyBy('name');

        $toText = collect(['bank_name', 'masked_number'])
            ->filter(fn (string $col) => isset($columns[$col]) && $columns[$col]['type_name'] !== 'text')
            ->all();

        if ($toText === []) {
            return;
        }

        Schema::table('bank_accounts', function (Blueprint $table) use ($toText) {
            foreach ($toText as $col) {
                $table->text($col)->change(); // tetap NOT NULL
            }
        });
    }

    public function down(): void
    {
        // Sengaja kosong: data terenkripsi tidak muat di kolom lama dan akan terpotong/rusak.
    }
};

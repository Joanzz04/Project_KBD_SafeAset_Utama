<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_negotiations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('offer_id'); // Tanpa constrained()
            $table->unsignedBigInteger('actor_id'); // Tanpa constrained()
            $table->enum('actor_role', ['BUYER', 'SELLER']);
            $table->decimal('price', 15, 2);
            $table->timestamps();
            
            // Index manual untuk performa
            $table->index('offer_id');
            $table->index('actor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_negotiations');
    }
};
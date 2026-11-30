<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resultado do sorteio: um número vencedor por prêmio. O mesmo número
     * pode ganhar vários prêmios.
     */
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prize_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('drawn_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draws');
    }
};

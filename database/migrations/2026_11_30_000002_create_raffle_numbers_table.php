<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uma linha por número da ação solidária, com o estado atual dele. É essa tabela
     * que garante que um número nunca fica com dois compradores: reservar é
     * um UPDATE condicional "só se ainda estiver disponível".
     */
    public function up(): void
    {
        Schema::create('raffle_numbers', function (Blueprint $table) {
            $table->unsignedInteger('number')->primary();
            $table->string('status', 10)->default('available');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('sold_at')->nullable();

            $table->index('status');
            $table->index('order_id');
        });

        foreach (array_chunk(range(1, 1500), 500) as $chunk) {
            DB::table('raffle_numbers')->insert(array_map(fn (int $n) => ['number' => $n], $chunk));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('raffle_numbers');
    }
};

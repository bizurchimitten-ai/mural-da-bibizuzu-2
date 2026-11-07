<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            // "auto" = filtro automático, "manual" = ocultada no painel
            $table->string('hidden_reason', 20)->nullable()->after('hidden_at');
            $table->index(['hidden_reason', 'hidden_at']);
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['hidden_reason', 'hidden_at']);
            $table->dropColumn('hidden_reason');
        });
    }
};

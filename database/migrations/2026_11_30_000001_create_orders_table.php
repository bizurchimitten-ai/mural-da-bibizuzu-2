<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->string('buyer_name', 80);
            $table->string('buyer_phone', 20);
            $table->string('buyer_email', 120);
            $table->timestamp('consented_at');

            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedInteger('amount_cents');

            $table->string('status', 20)->default('pending');
            $table->string('mp_payment_id')->nullable()->unique();
            $table->text('pix_qr_code')->nullable();
            $table->longText('pix_qr_code_base64')->nullable();
            $table->timestamp('reserved_until');
            $table->timestamp('pix_expires_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            // Pago, mas algum número não pôde ser vendido (precisa de atenção manual)
            $table->timestamp('needs_attention_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'reserved_until']);
            $table->index('buyer_phone');
            $table->index('buyer_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

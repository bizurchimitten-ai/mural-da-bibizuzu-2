<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();

            // Identificador público (vai na URL da tela do QR e no polling).
            // Não expomos o id sequencial para ninguém conseguir enumerar doações.
            $table->ulid('public_id')->unique();

            // Dados que o doador preenche
            $table->string('donor_name', 60)->nullable();
            $table->text('message')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->boolean('is_anonymous')->default(false); // esconde o nome no mural
            $table->boolean('hide_amount')->default(false);  // mostra nome/mensagem, mas não o valor
            $table->string('payer_email')->nullable();       // exigido pelo MP; nunca aparece no site
            $table->timestamp('consented_at');               // aceite (LGPD) para publicar no mural

            // Estado do pagamento
            $table->string('status', 20)->default('pending');
            $table->string('mp_payment_id')->nullable()->unique();
            $table->text('pix_qr_code')->nullable();         // "copia e cola"
            $table->longText('pix_qr_code_base64')->nullable(); // imagem do QR
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('approved_at')->nullable();

            // Moderação: ocultar não apaga a doação, ela continua somando no total
            $table->timestamp('hidden_at')->nullable();

            $table->timestamps();

            // Consultas do mural: "mais recentes" e "maiores doações"
            $table->index(['status', 'approved_at']);
            $table->index(['status', 'amount_cents']);
            // Job que expira Pix vencidos
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};

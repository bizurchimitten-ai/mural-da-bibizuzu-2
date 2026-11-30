<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('position');
            $table->string('title', 160);
            $table->string('description', 500)->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();

            $table->index('position');
        });

        // Lista inicial (30/11/2026). Daqui em diante, tudo é editado pelo painel.
        $titles = [
            'Cesta Natura (R$ 500 em produtos)',
            'Nosso Butiá (2 risotos de alcatra)',
            'Cesta de café da manhã',
            'Grill (Ferragem Recanto)',
            'Santo Regalo (pizza calabresa)',
            'Don Genaro (voucher R$ 200)',
            'Design de sobrancelhas (Carolaine Gomes)',
            'Bolo decorado de aniversário (Vania Henzel)',
            'Flash de 10 cm (Karen Tattoo)',
            'Ensaio fotográfico (estúdio – Ana Alice)',
            'Banho, tosa / estética (Pet Show)',
            'Kit Cerveja Roleta Russa (Rinaldo do lado do apto)',
            'Voucher R$ 50,00 Docura Cakes (Ariadne)',
            'Cesta de Natal (Lu do pai)',
            'Voucher R$ 300 Tatuagem (Murilo Midias)',
            'Sessão de Arteterapia (Marcio Badia)',
            'Hidratação capilar + escova (Meraki)',
            'Corte + tratamento (Carol arte studio)',
            'Voucher de R$ 100,00 (Casa de Lua)',
            'Kit Caramello Café (Ricardo)',
            'Caixa de sabonete Natura + Tapetes croche (Dinda e mãe da giovana)',
            'Bolsa de praia de croche (linharte)',
            '2 procedimentos unhas classica (Ana Paula Kirst)',
            '35 brigadeiros gourmet (Açucaradus)',
            'Perfuração com joia de titanio (Kauana Pereira)',
            'Voucher de um solar select, de R$349.00 (VEXXO)',
            'Voucher de R$50,00 (Palitana Pelotas)',
            'Pudim tradicional tamanho familia (merece pudim)',
            'Caderno personalizado capa preta (amiga do pai)',
            'Voucher de R$100,00 (PKC)',
            'Voucher de R$100,00 (PKC)',
            'Dois Fones Bluetooth (Tec Jose)',
            'Corte de cabelo (Carol amiga da dinda)',
            'Kit Molhim (Alexandre Ruivo)',
            'Banho e tosa (TokeseRetokes_dafran)',
            'Voucher R$ 350,00 (FC fashion store)',
            'Vela Flor de Lotus (Velas Flor e Capim)',
            'Voucher de R$ 200,00 (Claudini)',
            'Mateirimha uma cuia e uma bomba (querencia gaucha)',
            'Conjunto de xícaras coloridos (piarcere)',
            'Kit Hinode (Regina)',
            'Voucher de R$ 200,00 (Queixo Atado)',
        ];

        $now = now();
        foreach ($titles as $i => $title) {
            DB::table('prizes')->insert(['position' => $i + 1, 'title' => $title, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prizes');
    }
};

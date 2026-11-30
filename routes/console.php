<?php

use App\Actions\Payments\RefreshPendingPayment;
use App\Actions\Raffle\ReserveNumbers;
use App\Enums\OrderStatus;
use App\Exceptions\NumbersUnavailableException;
use App\Models\Donation;
use App\Models\Draw;
use App\Models\Order;
use App\Models\RaffleNumber;
use App\Support\RaffleBoard;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

/*
| Fim do prazo de pagamento (compras de números e doações). Para cada Pix
| vencido: confere no MP se foi pago; se não, cancela o Pix (compras) e
| devolve os números à venda.
*/
Artisan::command('payments:expire', function (RefreshPendingPayment $refresh) {
    $count = 0;

    Order::query()
        ->where('status', OrderStatus::Pending)
        ->where('reserved_until', '<', now())
        ->each(function (Order $order) use ($refresh, &$count) {
            $refresh->handle($order);
            $count++;
        });

    Donation::query()->overdue()->each(function (Donation $donation) use ($refresh, &$count) {
        $refresh->handle($donation);
        $count++;
    });

    $this->info("{$count} pagamento(s) vencido(s) verificado(s).");
})->purpose('Verifica, cancela e expira os Pix que passaram do prazo');

Schedule::command('payments:expire')->everyMinute()->withoutOverlapping();

/*
| Só para desenvolvimento: no sandbox do MP o Pix não pode ser pago de verdade,
| então este comando simula a aprovação (compra ou doação).
*/
Artisan::command('payments:simulate-approval {public_id}', function (string $public_id) {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $payable = Order::query()->where('public_id', $public_id)->first()
        ?? Donation::query()->where('public_id', $public_id)->firstOrFail();

    $payable->markApproved()
        ? $this->info("{$public_id} aprovado (simulação).")
        : $this->warn('Nada mudou: o pagamento não estava pendente.');

    return 0;
})->purpose('[DEV] Simula a aprovação do Pix de uma compra ou doação');

/*
| Backup consistente do banco SQLite. Copiar o arquivo com a aplicação
| rodando pode pegar o banco pela metade (modo WAL); VACUUM INTO gera uma
| cópia íntegra. Mantém os últimos N backups.
|
| Em produção: php artisan db:backup  → /var/data/backups/backup-AAAAMMDD-HHMMSS.sqlite
*/
Artisan::command('db:backup {--keep=7 : Quantos backups manter}', function () {
    $database = config('database.connections.sqlite.database');
    $dir = dirname($database).'/backups';
    File::ensureDirectoryExists($dir);

    $file = $dir.'/backup-'.now()->format('Ymd-His').'.sqlite';
    DB::statement('VACUUM INTO ?', [$file]);

    $backups = collect(File::glob($dir.'/backup-*.sqlite'))->sort()->values();
    $backups->slice(0, max(0, $backups->count() - (int) $this->option('keep')))->each(fn ($old) => File::delete($old));

    $this->info('Backup criado: '.$file.' ('.round(filesize($file) / 1024).' KB)');
})->purpose('Gera uma cópia consistente do banco SQLite');

Schedule::command('db:backup')->dailyAt('04:00');

/*
| Só para desenvolvimento: popula o mural com doações de demonstração
| (já confirmadas), para ver o letreiro e o mural sem pagar Pix.
| Ficam marcadas com mp_payment_id "demo-..." e saem com donations:demo-clear.
*/
Artisan::command('donations:demo {quantidade=12}', function (int $quantidade) {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $recados = [
        'Bia, você é a pessoa mais forte que eu conheço. Estamos todos torcendo por você! 💗',
        'Que essa cirurgia traga a leveza que você merece. Conta com a gente sempre.',
        'Força, Bianca!',
        'Minha querida, logo logo vai estar dançando de novo.',
        'Vai dar tudo certo! Compartilhei com o pessoal do trabalho também.',
        'Admiro demais tua coragem de pedir ajuda. Um abraço enorme!',
        'Bia do céu, quero te ver correndo atrás de mim no próximo carnaval 😂❤️',
        'Contribuí com o que pude, com todo carinho do mundo.',
        'Que venham dias com menos dor e mais liberdade. Estamos juntos!',
        'Torcendo daqui de Pelotas! 🙌',
        null, // algumas doações sem mensagem, como na vida real
    ];

    foreach (range(1, $quantidade) as $i) {
        $donation = Donation::factory()->create([
            'message' => $recados[array_rand($recados)],
            'is_anonymous' => random_int(1, 6) === 1,
            'hide_amount' => random_int(1, 5) === 1,
            'amount_cents' => fake()->randomElement([500, 1000, 2000, 2500, 5000, 10000, 20000]),
        ]);
        $donation->forceFill(['mp_payment_id' => 'demo-'.$donation->public_id])->save();
        $donation->markApproved(now()->subMinutes(random_int(1, 60 * 24 * 5)));
    }

    $this->info("{$quantidade} doações de demonstração criadas.");

    return 0;
})->purpose('[DEV] Cria doações confirmadas de demonstração para o mural');

Artisan::command('donations:demo-clear', function () {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $apagadas = Donation::query()->where('mp_payment_id', 'like', 'demo-%')->delete();
    $this->info("{$apagadas} doações de demonstração removidas.");

    return 0;
})->purpose('[DEV] Remove as doações criadas por donations:demo');

/*
| Só para desenvolvimento: vende números para compradores fictícios, para ver a
| grade cheia e testar o sorteio sem pagar Pix. Os compradores usam e-mails
| @demo.local e saem com raffle:demo-clear.
*/
Artisan::command('raffle:demo {compras=40}', function (int $compras) {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $reserve = app(ReserveNumbers::class);
    $nomes = ['Ana Paula Silva', 'Bruno Costa', 'Carla Mendes', 'Diego Rocha', 'Elisa Martins', 'Fábio Lima', 'Gabriela Souza', 'Henrique Alves'];
    $vendidas = 0;

    foreach (range(1, $compras) as $i) {
        try {
            $order = $reserve->handle([
                'buyer_name' => $nomes[array_rand($nomes)],
                'buyer_phone' => '539'.str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT),
                'buyer_email' => "comprador{$i}@demo.local",
            ], [], random_int(1, 8));

            random_int(1, 10) === 1 ? null : $order->markApproved(); // ~10% ficam reservadas
            $vendidas++;
        } catch (NumbersUnavailableException) {
            break;
        }
    }

    $this->info("{$vendidas} compras de demonstração criadas.");

    return 0;
})->purpose('[DEV] Cria compras fictícias para testar a grade e o sorteio');

Artisan::command('raffle:demo-clear', function () {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $ids = Order::query()->where('buyer_email', 'like', '%@demo.local')->pluck('id');
    RaffleNumber::query()->whereIn('order_id', $ids)->update(['status' => 'available', 'order_id' => null, 'sold_at' => null]);
    Draw::query()->whereIn('order_id', $ids)->delete();
    Order::query()->whereIn('id', $ids)->delete();
    RaffleBoard::forget();

    $this->info($ids->count().' compras de demonstração removidas.');

    return 0;
})->purpose('[DEV] Remove as compras criadas por raffle:demo');

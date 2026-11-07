<?php

use App\Actions\Donations\RefreshPendingDonation;
use App\Models\Donation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

/*
| Expira os Pix vencidos. Antes de expirar, confere no MP se não foram pagos
| (caso o webhook tenha se perdido).
*/
Artisan::command('donations:expire', function (RefreshPendingDonation $refresh) {
    $count = 0;

    Donation::query()->overdue()->each(function (Donation $donation) use ($refresh, &$count) {
        $refresh->handle($donation);
        $count++;
    });

    $this->info("{$count} doação(ões) pendente(s) vencida(s) verificada(s).");
})->purpose('Verifica e expira os Pix pendentes que passaram do prazo');

Schedule::command('donations:expire')->everyMinute()->withoutOverlapping();

/*
| Só para desenvolvimento: no sandbox do MP o Pix não pode ser pago de verdade,
| então este comando simula a aprovação para ver o fluxo completo na tela.
*/
Artisan::command('donations:simulate-approval {public_id}', function (string $public_id) {
    if (app()->isProduction()) {
        $this->error('Comando bloqueado em produção.');

        return 1;
    }

    $donation = Donation::query()->where('public_id', $public_id)->firstOrFail();

    $donation->markApproved()
        ? $this->info("Doação {$public_id} aprovada (simulação).")
        : $this->warn("Nada mudou: status atual é {$donation->status->value}.");

    return 0;
})->purpose('[DEV] Simula a aprovação do Pix de uma doação');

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

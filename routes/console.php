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

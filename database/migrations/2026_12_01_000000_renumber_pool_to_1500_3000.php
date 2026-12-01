<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FIRST = 1500;

    private const TOTAL = 1501; // 1500 a 3000

    /**
     * Muda a numeração de 1 a 1500 para 1500 a 3000.
     *
     * Só renumera se nenhum número tiver sido reservado ou vendido. Se já houver
     * movimento, não mexe em nada (renumerar mudaria o número de quem comprou);
     * nesse caso a faixa continua a antiga e pode ser ajustada no painel.
     */
    public function up(): void
    {
        $hasActivity = DB::table('raffle_numbers')->where('status', '!=', 'available')->exists()
            || DB::table('order_numbers')->exists();

        if ($hasActivity) {
            $first = (int) DB::table('raffle_numbers')->min('number');
            $total = (int) DB::table('raffle_numbers')->count();
            $this->saveSettings($first, $total);

            return;
        }

        DB::table('raffle_numbers')->delete();

        foreach (array_chunk(range(self::FIRST, self::FIRST + self::TOTAL - 1), 500) as $chunk) {
            DB::table('raffle_numbers')->insert(array_map(fn (int $n) => ['number' => $n], $chunk));
        }

        $this->saveSettings(self::FIRST, self::TOTAL);
    }

    public function down(): void
    {
        // Sem volta automática: a faixa pode ser ajustada pelo painel.
    }

    private function saveSettings(int $first, int $total): void
    {
        $now = now();

        foreach (['raffle.first_number' => $first, 'raffle.total_numbers' => $total] as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value, 'created_at' => $now, 'updated_at' => $now]);
            Cache::forget("setting:{$key}");
        }

        Cache::forget('raffle:board');
    }
};

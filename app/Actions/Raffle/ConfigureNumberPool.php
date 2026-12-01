<?php

namespace App\Actions\Raffle;

use App\Enums\NumberStatus;
use App\Models\RaffleNumber;
use App\Support\RaffleBoard;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Define a faixa de números da ação solidária: do primeiro número até
 * primeiro + quantidade − 1 (ex.: 1500 e 1501 → 1500 a 3000).
 *
 * Números novos da faixa são criados como disponíveis. Números que ficam fora
 * da nova faixa são removidos, mas só se estiverem disponíveis: um número
 * reservado ou vendido nunca some nem muda de valor.
 */
class ConfigureNumberPool
{
    public const MAX_NUMBER = 100_000;

    public function handle(int $first, int $total): void
    {
        $last = $first + $total - 1;

        if ($first < 0 || $total < 1 || $last > self::MAX_NUMBER) {
            throw new InvalidArgumentException('Faixa de números inválida.');
        }

        DB::transaction(function () use ($first, $last) {
            $busy = RaffleNumber::query()
                ->where(fn ($q) => $q->where('number', '<', $first)->orWhere('number', '>', $last))
                ->where('status', '!=', NumberStatus::Available)
                ->orderBy('number')
                ->value('number');

            if ($busy !== null) {
                throw new InvalidArgumentException(
                    "Não dá para usar a faixa de {$first} a {$last}: o número {$busy} já está reservado ou vendido e ficaria de fora."
                );
            }

            RaffleNumber::query()
                ->where(fn ($q) => $q->where('number', '<', $first)->orWhere('number', '>', $last))
                ->delete();

            $existing = array_flip(array_map('intval', RaffleNumber::query()->pluck('number')->all()));
            $missing = array_values(array_filter(range($first, $last), fn (int $n) => ! isset($existing[$n])));

            foreach (array_chunk($missing, 500) as $chunk) {
                RaffleNumber::query()->insert(array_map(
                    fn (int $n) => ['number' => $n, 'status' => NumberStatus::Available->value],
                    $chunk,
                ));
            }
        });

        RaffleBoard::forget();
    }
}

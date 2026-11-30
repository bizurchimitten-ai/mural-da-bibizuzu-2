<?php

namespace App\Actions\Raffle;

use App\Enums\NumberStatus;
use App\Models\RaffleNumber;
use App\Support\RaffleBoard;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Ajusta a quantidade de números da ação solidária. Aumentar sempre pode; diminuir só
 * se todos os números que sairiam ainda estiverem disponíveis.
 */
class ResizeNumberPool
{
    public function handle(int $total): void
    {
        if ($total < 1 || $total > 100_000) {
            throw new InvalidArgumentException('Quantidade de números inválida.');
        }

        DB::transaction(function () use ($total) {
            $current = (int) RaffleNumber::query()->max('number');

            if ($total > $current) {
                foreach (array_chunk(range($current + 1, $total), 500) as $chunk) {
                    RaffleNumber::query()->insert(array_map(fn (int $n) => ['number' => $n, 'status' => NumberStatus::Available->value], $chunk));
                }
            } elseif ($total < $current) {
                $busy = RaffleNumber::query()->where('number', '>', $total)->where('status', '!=', NumberStatus::Available)->min('number');

                if ($busy !== null) {
                    throw new InvalidArgumentException("Não dá para reduzir para {$total}: o número {$busy} já está reservado ou vendido.");
                }

                RaffleNumber::query()->where('number', '>', $total)->delete();
            }
        });

        RaffleBoard::forget();
    }
}

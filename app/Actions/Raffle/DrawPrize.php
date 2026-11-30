<?php

namespace App\Actions\Raffle;

use App\Enums\NumberStatus;
use App\Models\Draw;
use App\Models\Prize;
use App\Models\RaffleNumber;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Sorteia o número vencedor de um prêmio entre TODOS os números vendidos
 * (um número pode ganhar mais de um prêmio). random_int usa o gerador
 * criptográfico do sistema: nenhum número tem mais chance que outro.
 */
class DrawPrize
{
    public function handle(Prize $prize): Draw
    {
        return DB::transaction(function () use ($prize) {
            if (Draw::query()->where('prize_id', $prize->id)->exists()) {
                throw new RuntimeException('Este prêmio já foi sorteado. Desfaça o resultado antes de sortear de novo.');
            }

            $sold = RaffleNumber::query()
                ->where('status', NumberStatus::Sold)
                ->orderBy('number')
                ->get(['number', 'order_id']);

            if ($sold->isEmpty()) {
                throw new RuntimeException('Nenhum número foi vendido ainda.');
            }

            $winner = $sold[random_int(0, $sold->count() - 1)];

            return Draw::create([
                'prize_id' => $prize->id,
                'number' => $winner->number,
                'order_id' => $winner->order_id,
                'drawn_at' => now(),
            ]);
        });
    }
}

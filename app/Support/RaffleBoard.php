<?php

namespace App\Support;

use App\Enums\NumberStatus;
use App\Models\RaffleNumber;
use Illuminate\Support\Facades\Cache;

/**
 * Estado da grade de números num formato compacto para a página pública:
 * uma letra por número, na ordem (a = disponível, r = reservado, s = vendido),
 * começando no primeiro número da faixa ("first"). 1501 números = 1501 caracteres. Fica em cache por poucos segundos porque
 * toda visita e todo polling leem isso.
 */
class RaffleBoard
{
    private const CACHE_KEY = 'raffle:board';

    private const CACHE_SECONDS = 3;

    /** @return array{state: string, first: int, last: int, total: int, available: int, reserved: int, sold: int} */
    public function snapshot(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, function () {
            $state = RaffleNumber::query()
                ->orderBy('number')
                ->pluck('status')
                ->map(fn (NumberStatus $status) => $status->code())
                ->implode('');

            $first = (int) RaffleNumber::query()->min('number');

            return [
                'state' => $state,
                'first' => $first,
                'last' => $first + strlen($state) - 1,
                'total' => strlen($state),
                'available' => substr_count($state, 'a'),
                'reserved' => substr_count($state, 'r'),
                'sold' => substr_count($state, 's'),
            ];
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

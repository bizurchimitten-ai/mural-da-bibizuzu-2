<?php

namespace App\Enums;

enum NumberStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';

    /** Código de 1 letra usado no estado compacto da grade (ver RaffleBoard). */
    public function code(): string
    {
        return match ($this) {
            self::Available => 'a',
            self::Reserved => 'r',
            self::Sold => 's',
        };
    }
}

<?php

namespace App\Enums;

/**
 * pending  → números reservados, aguardando o Pix
 * approved → pago: números vendidos
 * expired  → reserva acabou sem pagamento: números voltaram à venda
 * refunded → pagamento estornado: números voltaram à venda
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Expired = 'expired';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Approved => 'Paga',
            self::Expired => 'Expirada',
            self::Refunded => 'Estornada',
        };
    }
}

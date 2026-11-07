<?php

namespace App\Enums;

/**
 * Ciclo de vida de uma doação.
 *
 * pending  → Pix gerado, aguardando pagamento
 * approved → pagamento confirmado pelo Mercado Pago (só estas aparecem no mural e somam no total)
 * expired  → Pix venceu, foi cancelado ou rejeitado sem pagamento
 * refunded → pagamento devolvido/estornado depois de aprovado (sai do mural e do total)
 */
enum DonationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Expired = 'expired';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Approved => 'Confirmada',
            self::Expired => 'Expirada',
            self::Refunded => 'Estornada',
        };
    }

    /** Estados finais: nenhuma transição automática sai deles, exceto Approved → Refunded. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Expired, self::Refunded], true);
    }
}

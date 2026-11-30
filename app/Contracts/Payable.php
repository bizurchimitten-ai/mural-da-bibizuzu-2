<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

/**
 * Algo que é pago via Pix do Mercado Pago (compra de números ou doação).
 */
interface Payable
{
    /** Identificador público, enviado ao MP como external_reference. */
    public function paymentReference(): string;

    public function paymentAmountCents(): int;

    public function paymentPayerEmail(): string;

    /** Texto que aparece no extrato e no painel do MP. */
    public function paymentDescription(): string;

    /** Validade do Pix enviada ao MP. */
    public function paymentPixExpiresAt(): ?CarbonInterface;

    public function paymentId(): ?string;

    public function isAwaitingPayment(): bool;

    /** O prazo para pagar acabou (Pix deve ser cancelado/expirado). */
    public function isPaymentOverdue(): bool;

    public function markApproved(?CarbonInterface $approvedAt = null): bool;

    public function markExpired(): bool;

    public function markRefunded(): bool;
}

<?php

namespace App\Actions\Payments;

use App\Contracts\Payable;
use App\Models\Donation;
use App\Models\Order;
use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Consulta um pagamento no Mercado Pago e aplica o status no registro
 * correspondente (compra de números ou doação). Usado pelo webhook, pelo
 * polling da tela do Pix e pelo job de expiração.
 */
class SyncPayment
{
    public function __construct(private readonly MercadoPagoClient $mercadoPago) {}

    /**
     * @return Payable|null o registro atualizado, ou null se o pagamento não é nosso
     *
     * @throws MercadoPagoException
     */
    public function handle(string $paymentId): ?Payable
    {
        $payment = $this->mercadoPago->getPayment($paymentId);

        $payable = $this->find($payment['external_reference'] ?? null);

        if ($payable === null) {
            // Pagamento de outra origem na mesma conta MP (ex.: link manual). Ignora.
            Log::info('MP: pagamento sem registro correspondente', ['payment_id' => $paymentId]);

            return null;
        }

        if (! $this->matches($payable, $payment)) {
            Log::warning('MP: pagamento não confere com o registro', [
                'payment_id' => $paymentId,
                'reference' => $payable->paymentReference(),
            ]);

            return null;
        }

        $this->apply($payable, $payment);

        return $payable;
    }

    /**
     * Mapa de status do MP → nosso status.
     *
     * @param  array<string, mixed>  $payment
     */
    public function apply(Payable $payable, array $payment): void
    {
        match ($payment['status'] ?? null) {
            'approved' => $payable->markApproved(
                isset($payment['date_approved']) && is_string($payment['date_approved']) ? Carbon::parse($payment['date_approved']) : null,
            ),
            'refunded', 'charged_back' => $payable->markRefunded(),
            'cancelled', 'rejected' => $payable->markExpired(),
            // pending, in_process, in_mediation...: nada muda ainda
            default => null,
        };
    }

    private function find(mixed $reference): ?Payable
    {
        if (! is_string($reference) || $reference === '') {
            return null;
        }

        return Order::query()->where('public_id', $reference)->first()
            ?? Donation::query()->where('public_id', $reference)->first();
    }

    /**
     * Confere que o pagamento é mesmo deste registro e do valor certo.
     *
     * @param  array<string, mixed>  $payment
     */
    private function matches(Payable $payable, array $payment): bool
    {
        $paymentId = is_scalar($payment['id'] ?? null) ? (string) $payment['id'] : '';
        $sameId = $payable->paymentId() === null || $payable->paymentId() === $paymentId;

        $amount = $payment['transaction_amount'] ?? 0;
        $paidCents = (int) round((is_numeric($amount) ? (float) $amount : 0.0) * 100);

        return $sameId && $paidCents === $payable->paymentAmountCents();
    }
}

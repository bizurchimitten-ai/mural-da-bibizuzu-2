<?php

namespace App\Actions\Donations;

use App\Models\Donation;
use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Consulta um pagamento no Mercado Pago e aplica o status na doação.
 * Usado pelo webhook, pelo polling da tela do QR e pelo job de expiração.
 */
class SyncDonationPayment
{
    public function __construct(private readonly MercadoPagoClient $mercadoPago) {}

    /**
     * @return Donation|null a doação atualizada, ou null se o pagamento não é nosso
     *
     * @throws MercadoPagoException
     */
    public function handle(string $paymentId): ?Donation
    {
        $payment = $this->mercadoPago->getPayment($paymentId);

        $donation = Donation::query()
            ->where('public_id', $payment['external_reference'] ?? null)
            ->first();

        if ($donation === null) {
            // Pagamento de outra origem na mesma conta MP (ex.: link manual). Ignora.
            Log::info('Webhook MP: pagamento sem doação correspondente', ['payment_id' => $paymentId]);

            return null;
        }

        if (! $this->matches($donation, $payment)) {
            Log::warning('Webhook MP: pagamento não confere com a doação', [
                'payment_id' => $paymentId,
                'donation' => $donation->public_id,
            ]);

            return null;
        }

        $this->apply($donation, $payment);

        return $donation;
    }

    /**
     * Confere que o pagamento é mesmo desta doação e do valor certo.
     *
     * @param  array<string, mixed>  $payment
     */
    private function matches(Donation $donation, array $payment): bool
    {
        $sameId = $donation->mp_payment_id === null
            || $donation->mp_payment_id === (string) $payment['id'];

        $paidCents = (int) round(((float) ($payment['transaction_amount'] ?? 0)) * 100);

        return $sameId && $paidCents === $donation->amount_cents;
    }

    /**
     * Mapa de status do MP → nosso status.
     *
     * @param  array<string, mixed>  $payment
     */
    private function apply(Donation $donation, array $payment): void
    {
        match ($payment['status'] ?? null) {
            'approved' => $donation->markApproved(
                isset($payment['date_approved']) ? Carbon::parse($payment['date_approved']) : null,
            ),
            'refunded', 'charged_back' => $donation->markRefunded(),
            'cancelled', 'rejected' => $donation->markExpired(),
            // pending, in_process, in_mediation...: nada muda ainda
            default => null,
        };
    }
}

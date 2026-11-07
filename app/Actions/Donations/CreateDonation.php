<?php

namespace App\Actions\Donations;

use App\Actions\Moderation\ContentFilter;
use App\Models\Donation;
use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\MercadoPagoException;

/**
 * Registra a doação como pendente e gera o Pix no Mercado Pago.
 */
class CreateDonation
{
    public function __construct(
        private readonly MercadoPagoClient $mercadoPago,
        private readonly ContentFilter $filter,
    ) {}

    /**
     * @param  array{donor_name: ?string, message: ?string, amount_cents: int, is_anonymous: bool, hide_amount: bool, payer_email: string}  $data
     *
     * @throws MercadoPagoException
     */
    public function handle(array $data): Donation
    {
        $donation = Donation::create([
            ...$data,
            'consented_at' => now(),
            'expires_at' => now()->addMinutes(config('donations.pix_expiration_minutes')),
        ]);

        // Mensagem suspeita: a doação vale normalmente, mas o texto nasce oculto
        // e espera revisão no painel. (Nome anônimo nunca aparece, então não conta.)
        if ($this->filter->isOffensive($donation->is_anonymous ? null : $donation->donor_name, $donation->message)) {
            $donation->hide(Donation::HIDDEN_AUTO);
        }

        try {
            $payment = $this->mercadoPago->createPixPayment($donation);
        } catch (MercadoPagoException $e) {
            // Sem Pix não há o que pagar: encerra a doação para não ficar pendente à toa
            $donation->markExpired();

            throw $e;
        }

        $transaction = data_get($payment, 'point_of_interaction.transaction_data', []);

        $donation->forceFill([
            'mp_payment_id' => (string) $payment['id'],
            'pix_qr_code' => $transaction['qr_code'] ?? null,
            'pix_qr_code_base64' => $transaction['qr_code_base64'] ?? null,
        ])->save();

        return $donation;
    }
}

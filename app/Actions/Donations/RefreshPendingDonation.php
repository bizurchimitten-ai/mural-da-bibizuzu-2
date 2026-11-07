<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Support\Facades\Log;

/**
 * Rede de segurança para quando o webhook atrasa ou se perde:
 * pergunta ao MP como está o pagamento e, se o prazo passou sem
 * pagamento, marca a doação como expirada.
 */
class RefreshPendingDonation
{
    public function __construct(private readonly SyncDonationPayment $sync) {}

    public function handle(Donation $donation): Donation
    {
        if ($donation->status !== DonationStatus::Pending) {
            return $donation;
        }

        if ($donation->mp_payment_id !== null) {
            try {
                $this->sync->handle($donation->mp_payment_id);
                $donation->refresh();
            } catch (MercadoPagoException $e) {
                // MP fora do ar: não expira ainda, tenta de novo na próxima rodada
                Log::warning('Falha ao consultar pagamento no MP', [
                    'donation' => $donation->public_id,
                    'error' => $e->getMessage(),
                ]);

                return $donation;
            }
        }

        if ($donation->status === DonationStatus::Pending && $donation->expires_at?->isPast()) {
            $donation->markExpired();
        }

        return $donation;
    }
}

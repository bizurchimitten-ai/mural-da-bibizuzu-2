<?php

namespace App\Actions\Payments;

use App\Contracts\Payable;
use App\Models\Order;
use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Support\Facades\Log;

/**
 * Rede de segurança para webhooks atrasados ou perdidos, e o fim da reserva.
 *
 * 1. Pergunta ao MP como está o pagamento (pode já ter sido pago).
 * 2. Se o prazo acabou sem pagamento:
 *    - compra de números: CANCELA o Pix no MP antes de devolver os números à
 *      venda. Assim nunca existe um Pix pagável para números de outra pessoa.
 *      Se o MP disser que já foi pago, a compra é confirmada.
 *    - doação: expira (pagamento atrasado ainda é aceito depois).
 *
 * Se o MP estiver fora do ar, nada muda e tenta de novo na próxima rodada.
 */
class RefreshPendingPayment
{
    public function __construct(
        private readonly SyncPayment $sync,
        private readonly MercadoPagoClient $mercadoPago,
    ) {}

    public function handle(Payable $payable): void
    {
        if (! $payable->isAwaitingPayment()) {
            return;
        }

        $paymentId = $payable->paymentId();

        if ($paymentId === null) {
            if ($payable->isPaymentOverdue()) {
                $payable->markExpired();
            }

            return;
        }

        try {
            $this->sync->handle($paymentId);

            if (! $this->stillOverdue($payable)) {
                return;
            }

            if ($payable instanceof Order) {
                $this->cancelOrder($payable, $paymentId);
            } else {
                $payable->markExpired();
            }
        } catch (MercadoPagoException $e) {
            Log::warning('Falha ao consultar/cancelar pagamento no MP', [
                'reference' => $payable->paymentReference(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** Reavalia depois da sincronização, que pode ter mudado o status. */
    private function stillOverdue(Payable $payable): bool
    {
        return $payable->isAwaitingPayment() && $payable->isPaymentOverdue();
    }

    /** @throws MercadoPagoException */
    private function cancelOrder(Order $order, string $paymentId): void
    {
        try {
            $this->sync->apply($order, $this->mercadoPago->cancelPayment($paymentId));
        } catch (MercadoPagoException $e) {
            // O MP recusa cancelar o que já foi pago: consulta e aplica o status real
            $this->sync->handle($paymentId);

            if ($order->isAwaitingPayment()) {
                throw $e;
            }
        }
    }
}

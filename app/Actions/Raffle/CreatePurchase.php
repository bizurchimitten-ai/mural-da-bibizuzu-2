<?php

namespace App\Actions\Raffle;

use App\Exceptions\NumbersUnavailableException;
use App\Exceptions\SalesClosedException;
use App\Models\Order;
use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\MercadoPagoException;

/**
 * Compra de números: reserva (transação curta no banco) e depois gera o Pix
 * no Mercado Pago. A chamada ao MP fica FORA da transação para não segurar a
 * trava do banco durante uma requisição de rede.
 */
class CreatePurchase
{
    public function __construct(
        private readonly ReserveNumbers $reserve,
        private readonly MercadoPagoClient $mercadoPago,
    ) {}

    /**
     * @param  array{buyer_name: string, buyer_phone: string, buyer_email: string}  $buyer
     * @param  list<int>  $numbers
     *
     * @throws NumbersUnavailableException
     * @throws SalesClosedException
     * @throws MercadoPagoException
     */
    public function handle(array $buyer, array $numbers = [], int $randomCount = 0): Order
    {
        $order = $this->reserve->handle($buyer, $numbers, $randomCount);

        try {
            $payment = $this->mercadoPago->createPixPayment($order);
        } catch (MercadoPagoException $e) {
            // Sem Pix não há o que pagar: devolve os números à venda na hora
            $order->markExpired();

            throw $e;
        }

        $transaction = data_get($payment, 'point_of_interaction.transaction_data', []);

        $order->forceFill([
            'mp_payment_id' => is_scalar($payment['id'] ?? null) ? (string) $payment['id'] : null,
            'pix_qr_code' => is_array($transaction) ? ($transaction['qr_code'] ?? null) : null,
            'pix_qr_code_base64' => is_array($transaction) ? ($transaction['qr_code_base64'] ?? null) : null,
        ])->save();

        return $order;
    }
}

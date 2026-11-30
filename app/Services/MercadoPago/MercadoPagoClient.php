<?php

namespace App\Services\MercadoPago;

use App\Contracts\Payable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Conversa com a API de Payments do Mercado Pago (/v1/payments).
 * Só faz HTTP e devolve arrays; regras de negócio ficam nas Actions.
 */
class MercadoPagoClient
{
    public function __construct(
        private readonly ?string $accessToken,
        private readonly string $baseUrl,
        private readonly int $timeout = 10,
    ) {}

    /**
     * Cria um pagamento Pix (compra de números ou doação).
     *
     * @return array<string, mixed> resposta do MP (id, status, point_of_interaction...)
     */
    public function createPixPayment(Payable $payable): array
    {
        $payload = [
            'transaction_amount' => round($payable->paymentAmountCents() / 100, 2),
            'description' => $payable->paymentDescription(),
            'payment_method_id' => 'pix',
            // Liga o pagamento do MP ao nosso registro; conferido de volta no webhook
            'external_reference' => $payable->paymentReference(),
            'payer' => ['email' => $payable->paymentPayerEmail()],
        ];

        if ($payable->paymentPixExpiresAt() !== null) {
            // Formato exigido pelo MP: 2026-11-06T17:30:00.000-03:00
            $payload['date_of_expiration'] = $payable->paymentPixExpiresAt()->format('Y-m-d\TH:i:s.vP');
        }

        // A chave de idempotência faz o MP devolver o MESMO pagamento se a
        // requisição for repetida (retry de rede, duplo clique...).
        return $this->send(
            fn (PendingRequest $http) => $http
                ->withHeaders(['X-Idempotency-Key' => $payable->paymentReference()])
                ->post('/v1/payments', $payload),
            'criar pagamento Pix',
        );
    }

    /**
     * Cancela um Pix ainda não pago. Depois disso ele não pode mais ser pago.
     * Se já tiver sido pago, o MP recusa; quem chama deve consultar o pagamento.
     *
     * @return array<string, mixed>
     */
    public function cancelPayment(string $paymentId): array
    {
        return $this->send(
            fn (PendingRequest $http) => $http->put('/v1/payments/'.rawurlencode($paymentId), ['status' => 'cancelled']),
            "cancelar pagamento {$paymentId}",
        );
    }

    /**
     * Busca o estado atual de um pagamento. É a fonte da verdade: o webhook só
     * avisa "algo mudou", quem diz o que mudou é esta consulta.
     *
     * @return array<string, mixed>
     */
    public function getPayment(string $paymentId): array
    {
        return $this->send(
            fn (PendingRequest $http) => $http->get('/v1/payments/'.rawurlencode($paymentId)),
            "consultar pagamento {$paymentId}",
        );
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     * @return array<string, mixed>
     */
    private function send(callable $request, string $operation): array
    {
        if (blank($this->accessToken)) {
            throw new MercadoPagoException('MERCADOPAGO_ACCESS_TOKEN não configurado.');
        }

        $http = Http::baseUrl($this->baseUrl)
            ->withToken($this->accessToken)
            ->acceptJson()
            ->timeout($this->timeout)
            // Repete só em falha de conexão; erro 4xx/5xx do MP não adianta repetir
            ->retry(2, 500, fn (Throwable $e) => $e instanceof ConnectionException);

        try {
            return $request($http)->throw()->json();
        } catch (RequestException $e) {
            $body = $e->response->json('message') ?? $e->response->body();

            throw new MercadoPagoException(
                "Mercado Pago recusou {$operation} (HTTP {$e->response->status()}): {$body}",
                previous: $e,
            );
        } catch (ConnectionException $e) {
            throw new MercadoPagoException("Sem conexão com o Mercado Pago ao {$operation}.", previous: $e);
        }
    }
}

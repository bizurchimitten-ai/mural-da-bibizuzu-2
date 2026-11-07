<?php

namespace App\Services\MercadoPago;

use App\Models\Donation;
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
     * Cria um pagamento Pix para a doação.
     *
     * @return array<string, mixed> resposta do MP (id, status, point_of_interaction...)
     */
    public function createPixPayment(Donation $donation): array
    {
        $payload = [
            'transaction_amount' => round($donation->amount_cents / 100, 2),
            'description' => 'Doação - '.config('app.name'),
            'payment_method_id' => 'pix',
            // Liga o pagamento do MP à nossa doação; conferido de volta no webhook
            'external_reference' => $donation->public_id,
            'payer' => ['email' => $donation->payer_email],
        ];

        if ($donation->expires_at !== null) {
            // Formato exigido pelo MP: 2026-11-06T17:30:00.000-03:00
            $payload['date_of_expiration'] = $donation->expires_at->format('Y-m-d\TH:i:s.vP');
        }

        // A chave de idempotência faz o MP devolver o MESMO pagamento se a
        // requisição for repetida (retry de rede, duplo clique...).
        return $this->send(
            fn (PendingRequest $http) => $http
                ->withHeaders(['X-Idempotency-Key' => $donation->public_id])
                ->post('/v1/payments', $payload),
            'criar pagamento Pix',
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

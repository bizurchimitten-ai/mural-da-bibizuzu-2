<?php

namespace App\Http\Controllers;

use App\Actions\Donations\SyncDonationPayment;
use App\Services\MercadoPago\MercadoPagoException;
use App\Services\MercadoPago\WebhookSignature;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Recebe as notificações do Mercado Pago (evento "Pagamentos").
 *
 * Nunca confia no corpo da notificação: usa só o ID para consultar o
 * pagamento na API. Mesmo que alguém forje um webhook, o máximo que
 * consegue é nos fazer consultar o MP.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, WebhookSignature $signature, SyncDonationPayment $sync): Response
    {
        // O MP manda ?data.id=...&type=payment (o PHP converte o ponto em "_")
        $dataId = (string) ($request->query('data_id') ?? $request->input('data.id') ?? '');
        $type = $request->query('type') ?? $request->input('type') ?? $request->query('topic');

        if ($signature->isConfigured()) {
            $valid = $signature->isValid(
                $request->header('x-signature'),
                $request->header('x-request-id'),
                $dataId,
            );

            if (! $valid) {
                Log::warning('Webhook MP com assinatura inválida', ['ip' => $request->ip()]);

                return response('invalid signature', 401);
            }
        } elseif (app()->isProduction()) {
            Log::error('MERCADOPAGO_WEBHOOK_SECRET não configurado em produção; webhook recusado.');

            return response('webhook secret not configured', 500);
        }

        // Outros tipos de evento ou notificação sem ID: responde 200 para o MP não reenviar
        if ($type !== 'payment' || $dataId === '') {
            return response('ignored', 200);
        }

        try {
            $sync->handle($dataId);
        } catch (MercadoPagoException $e) {
            // 500 faz o MP tentar de novo mais tarde
            Log::error('Webhook MP: falha ao consultar pagamento', ['payment_id' => $dataId, 'error' => $e->getMessage()]);

            return response('retry later', 500);
        }

        return response('ok', 200);
    }
}

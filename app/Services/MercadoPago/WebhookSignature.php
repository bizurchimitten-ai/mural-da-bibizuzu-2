<?php

namespace App\Services\MercadoPago;

/**
 * Valida o header x-signature dos webhooks do Mercado Pago.
 *
 * O MP assina o texto  "id:{data.id};request-id:{x-request-id};ts:{ts};"
 * com HMAC-SHA256 usando a "assinatura secreta" do painel.
 * Header: x-signature: ts=1704908010,v1=<hash hex>
 */
class WebhookSignature
{
    public function __construct(private readonly ?string $secret) {}

    public function isConfigured(): bool
    {
        return filled($this->secret);
    }

    public function isValid(?string $signatureHeader, ?string $requestId, ?string $dataId): bool
    {
        if (! $this->isConfigured() || blank($signatureHeader)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $piece) {
            [$key, $value] = array_pad(explode('=', trim($piece), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key] = $value;
            }
        }

        $ts = $parts['ts'] ?? null;
        $hash = $parts['v1'] ?? null;

        if (blank($ts) || blank($hash)) {
            return false;
        }

        // Partes ausentes são omitidas do manifesto (regra da documentação do MP).
        // IDs alfanuméricos vêm em minúsculo.
        $manifest = '';
        if (filled($dataId)) {
            $manifest .= 'id:'.(ctype_alnum($dataId) ? strtolower($dataId) : $dataId).';';
        }
        if (filled($requestId)) {
            $manifest .= "request-id:{$requestId};";
        }
        $manifest .= "ts:{$ts};";

        $expected = hash_hmac('sha256', $manifest, (string) $this->secret);

        return hash_equals($expected, strtolower($hash));
    }
}

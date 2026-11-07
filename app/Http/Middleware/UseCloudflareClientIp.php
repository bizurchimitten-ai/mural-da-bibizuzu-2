<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * O Render fica atrás da Cloudflare. Nesse caminho, o IP que chega ao
 * Laravel pode ser o do servidor da Cloudflare, e não o do visitante, e
 * aí o rate limit por IP juntaria muita gente no mesmo "IP".
 *
 * A Cloudflare sempre preenche (e sobrescreve, se o visitante tentar
 * forjar) o cabeçalho CF-Connecting-IP com o IP real. Quando ele vem e é
 * um IP válido, passa a ser o IP da requisição para todo o sistema.
 * Sem o cabeçalho, nada muda.
 */
class UseCloudflareClientIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->headers->get('CF-Connecting-IP');

        if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $ip);
            // Sem isso, o Laravel continuaria calculando o IP pela cadeia X-Forwarded-For
            $request->headers->remove('X-Forwarded-For');
        }

        return $next($request);
    }
}

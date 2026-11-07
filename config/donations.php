<?php

return [

    /*
    | Valores em centavos (inteiro) para evitar erro de arredondamento.
    | Mínimo evita spam de mensagens; máximo é uma trava de sanidade contra digitação errada.
    */
    'min_amount_cents' => (int) env('DONATION_MIN_CENTS', 500),        // R$ 5,00
    'max_amount_cents' => (int) env('DONATION_MAX_CENTS', 1_000_000),  // R$ 10.000,00

    // Tempo de validade do Pix gerado
    'pix_expiration_minutes' => (int) env('DONATION_PIX_EXPIRATION_MINUTES', 30),

    // Limites de texto
    'name_max_length' => 60,
    'message_max_length' => 280,

];

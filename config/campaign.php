<?php

/*
| Dados da campanha exibidos na página pública.
*/
return [

    'beneficiary' => 'Bianca',

    'title' => 'Ajude a Bianca a viver com menos dor',

    'summary' => 'Duas cirurgias no quadril para recuperar a qualidade de vida. Doe via Pix e deixe sua mensagem no mural.',

    // Meta total da campanha (R$ 120.000,00)
    'goal_cents' => (int) env('CAMPAIGN_GOAL_CENTS', 12_000_000),

    // Prazo para o valor da primeira cirurgia
    'deadline_label' => 'início de dezembro de 2026',

    'vakinha_url' => 'https://www.vakinha.com.br/6433590',

    // Chave Pix pessoal dela (doações por aqui não passam pelo site nem aparecem no mural)
    'direct_pix_key' => 'bizurchimitten@gmail.com',

    // Valores sugeridos no formulário (em reais)
    'suggested_amounts' => [10, 25, 50, 100, 200],

    /*
    | Letreiro de recados logo após o topo da página.
    | Só aparece quando já existem pelo menos "min_messages" recados no mural,
    | para não ficar um letreiro com 1 ou 2 cards se repetindo.
    */
    'marquee' => [
        'min_messages' => 5,
        'limit' => 15,
        'seconds_per_card' => 9, // ~34 px/s: tempo de ler cada recado
    ],

];

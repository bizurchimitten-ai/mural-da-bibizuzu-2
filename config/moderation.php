<?php

/*
| Filtro automático de mensagens do mural.
|
| Se o nome ou a mensagem tiver algum destes termos (ou um link), a doação
| é confirmada normalmente e soma no total, mas a mensagem nasce OCULTA e
| fica esperando revisão no painel (Doações → "Ocultadas pelo filtro").
|
| Comparação ignora maiúsculas, acentos, letras repetidas ("porraaa") e
| troca de letras por números ("m3rd4"). Só pega palavras inteiras, então
| "cu" não pega "cuidar". Pode acrescentar ou remover termos à vontade.
*/
return [

    'blocked_words' => [
        // palavrões
        'porra', 'caralho', 'merda', 'bosta', 'foda', 'fodase', 'foder', 'fodido', 'fudido',
        'puta', 'putaria', 'puto', 'cu', 'cuzao', 'buceta', 'boceta', 'pica', 'piroca', 'rola',
        'cacete', 'arrombado', 'arrombada', 'desgraca', 'desgracado', 'desgracada',
        'vagabunda', 'vagabundo', 'piranha', 'safada', 'safado',
        'pqp', 'vsf', 'tnc', 'fdp', 'krl', 'crl',
        // ofensas
        'idiota', 'imbecil', 'otario', 'otaria', 'retardado', 'retardada', 'babaca', 'escroto', 'escrota',
        'golpe', 'golpista', 'farsa', 'mentirosa', 'mentiroso', 'aleijada', 'aleijado',
        'viado', 'veado', 'bicha', 'sapatao', 'traveco', 'macaco', 'macaca',
    ],

    // Mensagens com links costumam ser spam ou golpe
    'block_links' => true,

];

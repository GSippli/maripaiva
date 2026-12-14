<?php

/*
|--------------------------------------------------------------------------
| WhatsApp (somente API oficial: Meta WhatsApp Cloud API)
|--------------------------------------------------------------------------
|
| driver "log":  envio simulado. A mensagem vai para storage/logs/whatsapp-*.log
|                e a notificação fica com status "simulado". É o padrão.
| driver "meta": envio real pela Cloud API (graph.facebook.com).
|
| O token é um segredo: só no .env. O número (phone_number_id), o idioma e os
| nomes dos modelos aprovados ficam na configuração de cada cliente
| (tenants.configuracoes.whatsapp); o phone_number_id do .env é só o padrão.
*/

return [
    'driver' => env('WHATSAPP_DRIVER', 'log'),

    'meta' => [
        'token' => env('WHATSAPP_META_TOKEN'),
        'phone_number_id' => env('WHATSAPP_META_PHONE_NUMBER_ID'),
        'versao_api' => env('WHATSAPP_META_VERSAO_API', 'v23.0'),
        'url_base' => 'https://graph.facebook.com',
        'timeout_segundos' => 15,
    ],
];

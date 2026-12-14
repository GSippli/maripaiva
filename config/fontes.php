<?php

/*
|--------------------------------------------------------------------------
| Catálogo de fontes disponíveis para os clientes
|--------------------------------------------------------------------------
|
| Cada cliente (tenant) escolhe uma fonte para títulos e outra para textos,
| usando a chave deste catálogo. Para adicionar uma fonte nova:
|   1. npm install -D @fontsource-variable/NOME (ou coloque os arquivos .woff2 no projeto)
|   2. crie resources/css/fontes/NOME.css importando a fonte
|   3. adicione a entrada abaixo
|
| Todas as fontes devem ter licença que permita uso na web (ex.: SIL OFL).
*/

return [

    'amarna' => [
        'nome' => 'Amarna',
        'familia' => "'Amarna Variable', 'Gill Sans', 'Segoe UI', sans-serif",
        'arquivo' => 'resources/css/fontes/amarna.css',
    ],

    'plus-jakarta-sans' => [
        'nome' => 'Plus Jakarta Sans',
        'familia' => "'Plus Jakarta Sans Variable', ui-sans-serif, system-ui, 'Segoe UI', Roboto, sans-serif",
        'arquivo' => 'resources/css/fontes/plus-jakarta-sans.css',
    ],

];

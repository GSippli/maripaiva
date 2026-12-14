<?php

namespace App\Support;

final class Nome
{
    /**
     * Padroniza nomes digitados: espaços extras e maiúsculas/minúsculas.
     * "  maria  DA silva " => "Maria da Silva"
     */
    public static function normalizar(?string $nome): string
    {
        $nome = mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $nome))), MB_CASE_TITLE);

        // Partículas comuns em nomes brasileiros ficam em minúsculas (exceto no início).
        return preg_replace_callback('/(?<=\s)(Da|De|Do|Das|Dos|E)(?=\s)/u', fn ($m) => mb_strtolower($m[1]), $nome);
    }
}

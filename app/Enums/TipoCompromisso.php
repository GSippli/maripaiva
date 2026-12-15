<?php

namespace App\Enums;

enum TipoCompromisso: string
{
    case Plantao = 'plantao';
    case Compromisso = 'compromisso';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Plantao => 'Plantão',
            self::Compromisso => 'Compromisso pessoal',
            self::Outro => 'Outro',
        };
    }
}

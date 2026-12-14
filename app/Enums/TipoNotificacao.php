<?php

namespace App\Enums;

enum TipoNotificacao: string
{
    case Confirmacao = 'confirmacao';
    case Lembrete = 'lembrete';

    public function rotulo(): string
    {
        return match ($this) {
            self::Confirmacao => 'Confirmação',
            self::Lembrete => 'Lembrete da véspera',
        };
    }
}

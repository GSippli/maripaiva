<?php

namespace App\Enums;

enum StatusAgendamento: string
{
    case Agendado = 'agendado';
    case Confirmado = 'confirmado';
    case Compareceu = 'compareceu';
    case Faltou = 'faltou';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Agendado => 'Agendado',
            self::Confirmado => 'Confirmado',
            self::Compareceu => 'Compareceu',
            self::Faltou => 'Faltou',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * Status que ocupam o horário na agenda (todos, menos cancelado).
     *
     * @return list<self>
     */
    public static function ocupamHorario(): array
    {
        return [self::Agendado, self::Confirmado, self::Compareceu, self::Faltou];
    }
}

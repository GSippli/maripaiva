<?php

namespace App\Enums;

enum OrigemAgendamento: string
{
    /** Marcado pelo próprio paciente na página pública. */
    case Online = 'online';

    /** Marcado pela médica ou secretária no painel. */
    case Painel = 'painel';
}

<?php

namespace App\Services\Agenda\Exceptions;

use RuntimeException;

class HorarioIndisponivel extends RuntimeException
{
    public function __construct(string $mensagem = 'Este horário acabou de ser ocupado. Por favor, escolha outro.')
    {
        parent::__construct($mensagem);
    }
}

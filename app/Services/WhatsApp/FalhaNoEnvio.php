<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/**
 * Erro ao enviar. "definitiva" = não adianta tentar de novo (ex.: número inválido, modelo inexistente).
 */
class FalhaNoEnvio extends RuntimeException
{
    public function __construct(string $mensagem, public readonly bool $definitiva = false)
    {
        parent::__construct($mensagem);
    }
}

<?php

namespace App\Tenancy\Exceptions;

use RuntimeException;

/**
 * Lançada quando se tenta gravar dados de cliente sem um cliente (tenant) definido.
 */
class TenantNaoDefinido extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nenhum cliente (tenant) definido para esta operação.');
    }
}

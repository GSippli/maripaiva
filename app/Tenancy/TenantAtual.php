<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Tenancy\Exceptions\TenantNaoDefinido;

/**
 * Guarda o cliente (tenant) da requisição ou do job atual.
 *
 * Registrado como "scoped" no container: é zerado a cada requisição e a cada job da fila.
 */
class TenantAtual
{
    private ?Tenant $tenant = null;

    public function definir(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function existe(): bool
    {
        return $this->tenant !== null;
    }

    public function obter(): ?Tenant
    {
        return $this->tenant;
    }

    /**
     * Retorna o cliente atual ou falha. Use quando a operação só faz sentido dentro de um cliente.
     */
    public function obterOuFalhar(): Tenant
    {
        return $this->tenant ?? throw new TenantNaoDefinido;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * Executa um trecho de código no contexto de um cliente e restaura o anterior depois.
     * Usado por comandos e jobs que percorrem vários clientes.
     */
    public function executarComo(Tenant $tenant, callable $callback): mixed
    {
        $anterior = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback($tenant);
        } finally {
            $this->tenant = $anterior;
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Console\Command;

/**
 * Associa mais um domínio a um cliente existente.
 *
 * Exemplo: php artisan tenant:dominio dra-fulana www.fulana.com.br --principal
 */
class AdicionarDominioTenant extends Command
{
    protected $signature = 'tenant:dominio
        {slug : Identificador do cliente}
        {dominio : Domínio a adicionar}
        {--principal : Usar este domínio nos links enviados aos pacientes}';

    protected $description = 'Adiciona um domínio a um cliente (tenant) existente';

    public function handle(): int
    {
        $tenant = Tenant::where('slug', $this->argument('slug'))->first();

        if (! $tenant) {
            $this->error('Cliente não encontrado.');

            return self::FAILURE;
        }

        $dominio = TenantDomain::normalizar($this->argument('dominio'));

        if (TenantDomain::where('dominio', $dominio)->exists()) {
            $this->error("O domínio \"{$dominio}\" já está em uso.");

            return self::FAILURE;
        }

        if ($this->option('principal')) {
            $tenant->dominios()->update(['principal' => false]);
        }

        $tenant->dominios()->create(['dominio' => $dominio, 'principal' => (bool) $this->option('principal')]);

        $this->info("Domínio {$dominio} adicionado a {$tenant->nome}.");

        return self::SUCCESS;
    }
}

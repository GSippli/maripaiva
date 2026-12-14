<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cria um novo cliente (médico/clínica) com os valores padrão de config/tenancy.php.
 *
 * Exemplo:
 *   php artisan tenant:criar "Dra. Fulana de Tal" agenda.fulana.com.br --especialidade="Pediatria"
 */
class CriarTenant extends Command
{
    protected $signature = 'tenant:criar
        {nome : Nome exibido do médico ou clínica}
        {dominio : Domínio ou subdomínio que vai abrir o sistema}
        {--slug= : Identificador curto (gerado a partir do nome se omitido)}
        {--especialidade= : Especialidade exibida na página}';

    protected $description = 'Cria um novo cliente (tenant) e associa um domínio a ele';

    public function handle(): int
    {
        $nome = trim($this->argument('nome'));
        $dominio = TenantDomain::normalizar($this->argument('dominio'));
        $slug = Str::slug($this->option('slug') ?: $nome);

        if (Tenant::where('slug', $slug)->exists()) {
            $this->error("Já existe um cliente com o identificador \"{$slug}\". Use --slug para escolher outro.");

            return self::FAILURE;
        }

        if (TenantDomain::where('dominio', $dominio)->exists()) {
            $this->error("O domínio \"{$dominio}\" já está em uso por outro cliente.");

            return self::FAILURE;
        }

        $tenant = DB::transaction(function () use ($nome, $slug, $dominio) {
            $tenant = Tenant::create([
                'nome' => $nome,
                'slug' => $slug,
                'especialidade' => $this->option('especialidade'),
                'marca' => [],
                'configuracoes' => [],
            ]);

            $tenant->dominios()->create(['dominio' => $dominio, 'principal' => true]);

            return $tenant;
        });

        $this->info("Cliente \"{$tenant->nome}\" criado (id {$tenant->id}, identificador {$tenant->slug}).");
        $this->line("Domínio: https://{$dominio}");

        return self::SUCCESS;
    }
}

<?php

namespace Tests;

use App\Models\Tenant;
use App\Tenancy\TenantAtual;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    /**
     * Cria um cliente com domínio e (opcionalmente) o define como cliente atual.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Testes não escrevem no log de WhatsApp simulado (storage/logs/whatsapp-*.log).
        config(['logging.channels.whatsapp' => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
    }

    protected function criarTenant(string $dominio = 'clinica.test', array $atributos = [], bool $definirComoAtual = true): Tenant
    {
        $tenant = Tenant::factory()->comDominio($dominio)->create($atributos);

        if ($definirComoAtual) {
            $this->usarTenant($tenant);
        }

        return $tenant;
    }

    protected function usarTenant(?Tenant $tenant): void
    {
        app(TenantAtual::class)->definir($tenant);
    }

    /**
     * URL completa no domínio de um cliente, para requisições HTTP nos testes.
     */
    protected function urlDe(Tenant $tenant, string $caminho = '/'): string
    {
        return 'http://'.$tenant->dominioPrincipal().'/'.ltrim($caminho, '/');
    }
}

<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use Database\Seeders\Clientes\MariannaPaivaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComandosTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_cliente_com_dominio(): void
    {
        $this->artisan('tenant:criar', [
            'nome' => 'Dra. Fulana de Tal',
            'dominio' => 'https://Agenda.Fulana.test/',
            '--especialidade' => 'Pediatria',
        ])->assertSuccessful();

        $tenant = Tenant::with('dominios')->where('slug', 'dra-fulana-de-tal')->firstOrFail();

        $this->assertSame('Pediatria', $tenant->especialidade);
        $this->assertSame('agenda.fulana.test', $tenant->dominioPrincipal());
    }

    public function test_nao_permite_dominio_repetido(): void
    {
        $this->criarTenant('ocupado.test', definirComoAtual: false);

        $this->artisan('tenant:criar', ['nome' => 'Outro', 'dominio' => 'ocupado.test'])->assertFailed();
    }

    public function test_adiciona_dominio_principal(): void
    {
        $tenant = $this->criarTenant('antigo.test', ['slug' => 'dra-x'], false);

        $this->artisan('tenant:dominio', ['slug' => 'dra-x', 'dominio' => 'novo.test', '--principal' => true])
            ->assertSuccessful();

        $this->assertSame('novo.test', $tenant->fresh()->load('dominios')->dominioPrincipal());
    }

    public function test_seeder_da_cliente_pode_rodar_mais_de_uma_vez(): void
    {
        $this->seed(MariannaPaivaSeeder::class);
        $this->seed(MariannaPaivaSeeder::class);

        $this->assertSame(1, Tenant::where('slug', 'marianna-paiva')->count());
        $this->assertSame('#A86260', Tenant::where('slug', 'marianna-paiva')->first()->marca['cor_primaria']);
    }
}

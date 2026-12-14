<?php

namespace Tests\Feature\Demonstracao;

use App\Models\Agendamento;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantAtual;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemonstracaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_da_demonstracao_criam_consultas_e_usam_a_senha_configurada(): void
    {
        $this->app['env'] = 'demo';
        config(['tenancy.demo.senha' => 'senha-da-demo-987', 'tenancy.implantacao_dominio' => 'demo.exemplo.test']);

        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();
        app(TenantAtual::class)->executarComo($tenant, function () {
            $this->assertGreaterThan(0, Agendamento::count());
            $this->assertTrue(Hash::check('senha-da-demo-987', User::where('email', 'medico@exemplo.test')->value('password')));
        });
    }

    public function test_fora_da_demonstracao_nao_cria_consultas_ficticias(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();
        app(TenantAtual::class)->executarComo($tenant, fn () => $this->assertSame(0, Agendamento::count()));
    }

    public function test_faixa_de_demonstracao_aparece_so_na_demonstracao(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dominio = Tenant::where('slug', 'marianna-paiva')->first()->dominioPrincipal();

        $this->get("http://{$dominio}/painel/entrar")->assertOk()->assertDontSee('Versão de demonstração');

        $this->app['env'] = 'demo';
        $this->get("http://{$dominio}/painel/entrar")->assertOk()
            ->assertSee('Versão de demonstração')
            ->assertSee('medico@exemplo.test');
    }
}

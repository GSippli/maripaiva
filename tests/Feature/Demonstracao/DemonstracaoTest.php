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

    public function test_copia_no_computador_mostra_senha_e_aviso_proprio(): void
    {
        $this->app['env'] = 'demo';
        config([
            'tenancy.demo.senha' => 'agenda123',
            'tenancy.demo.mostrar_senha' => true,
            'tenancy.demo.aviso' => 'Cópia de teste neste computador.',
            'tenancy.implantacao_dominio' => '127.0.0.1',
        ]);
        $this->seed(DatabaseSeeder::class);

        $this->get('http://127.0.0.1/painel/entrar')->assertOk()
            ->assertSee('Cópia de teste neste computador.')
            ->assertSee('agenda123');
    }

    public function test_senha_nao_aparece_sem_a_opcao(): void
    {
        $this->app['env'] = 'demo';
        config(['tenancy.demo.senha' => 'agenda123', 'tenancy.implantacao_dominio' => 'demo.exemplo.test']);
        $this->seed(DatabaseSeeder::class);

        $this->get('http://demo.exemplo.test/painel/entrar')->assertOk()->assertDontSee('agenda123');
    }

    public function test_links_externos_usam_https_do_dominio_ou_o_app_url_local(): void
    {
        config(['tenancy.implantacao_dominio' => 'agenda.exemplo.test']);
        $this->seed(DatabaseSeeder::class);
        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();

        config(['app.url' => 'http://localhost:8000']);
        $this->assertSame('https://agenda.exemplo.test', $tenant->urlBase());

        $tenant->dominios()->where('principal', true)->update(['dominio' => '127.0.0.1']);
        config(['app.url' => 'http://127.0.0.1:8765/']);
        $this->assertSame('http://127.0.0.1:8765', $tenant->fresh()->urlBase());
    }
}

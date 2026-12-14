<?php

namespace Tests\Feature\Painel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PerfisESegurancaTest extends TestCase
{
    use RefreshDatabase;

    public function test_medico_tem_acesso_total(): void
    {
        $this->criarTenant();
        $medico = User::factory()->create();

        foreach (['usar-agenda', 'configurar', 'gerenciar-pacientes', 'gerenciar-usuarios', 'ver-auditoria'] as $permissao) {
            $this->assertTrue(Gate::forUser($medico)->allows($permissao), $permissao);
        }
    }

    public function test_secretaria_acessa_apenas_a_agenda(): void
    {
        $this->criarTenant();
        $secretaria = User::factory()->secretaria()->create();

        $this->assertTrue(Gate::forUser($secretaria)->allows('usar-agenda'));

        foreach (['configurar', 'gerenciar-pacientes', 'gerenciar-usuarios', 'ver-auditoria'] as $permissao) {
            $this->assertFalse(Gate::forUser($secretaria)->allows($permissao), $permissao);
        }
    }

    public function test_senha_e_guardada_com_hash(): void
    {
        $this->criarTenant();
        $usuario = User::factory()->create(['password' => 'minha-senha-123']);

        $this->assertNotSame('minha-senha-123', $usuario->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $usuario->getRawOriginal('password'));
    }

    public function test_respostas_tem_cabecalhos_de_seguranca(): void
    {
        $tenant = $this->criarTenant(definirComoAtual: false);

        $this->get($this->urlDe($tenant))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_em_producao_http_redireciona_para_https(): void
    {
        $tenant = $this->criarTenant(definirComoAtual: false);
        $this->app['env'] = 'production';

        $this->get('http://'.$tenant->dominioPrincipal().'/painel/entrar')
            ->assertRedirect('https://'.$tenant->dominioPrincipal().'/painel/entrar');

        $this->get('https://'.$tenant->dominioPrincipal().'/painel/entrar')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security');
    }

    public function test_comando_cria_usuario_com_senha_provisoria(): void
    {
        $tenant = $this->criarTenant(atributos: ['slug' => 'dra-teste'], definirComoAtual: false);

        $this->artisan('usuario:criar', ['slug' => 'dra-teste', 'email' => 'Sec@Teste.com', '--perfil' => 'secretaria'])
            ->expectsOutputToContain('Senha provisória:')
            ->assertSuccessful();

        $this->usarTenant($tenant);
        $this->assertFalse(User::where('email', 'sec@teste.com')->firstOrFail()->ehMedico());
    }

    public function test_comando_nao_cria_email_repetido_mesmo_em_outro_cliente(): void
    {
        $this->criarTenant('a.test');
        User::factory()->create(['email' => 'repetido@teste.com']);
        $this->criarTenant('b.test', ['slug' => 'dra-b']);

        $this->artisan('usuario:criar', ['slug' => 'dra-b', 'email' => 'repetido@teste.com'])->assertFailed();
    }
}

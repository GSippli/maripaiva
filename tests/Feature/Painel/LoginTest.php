<?php

namespace Tests\Feature\Painel;

use App\Enums\AcaoAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->criarTenant('clinica.test');
    }

    private function entrar(string $email, string $senha, ?Tenant $tenant = null)
    {
        return $this->post($this->urlDe($tenant ?? $this->tenant, '/painel/entrar'), [
            'email' => $email,
            'password' => $senha,
        ]);
    }

    public function test_tela_de_login_abre(): void
    {
        $this->get($this->urlDe($this->tenant, '/painel/entrar'))->assertOk()->assertSee('Entrar');
    }

    public function test_visitante_e_levado_para_o_login(): void
    {
        $this->get($this->urlDe($this->tenant, '/painel'))->assertRedirect(route('login'));
    }

    public function test_entra_com_email_e_senha_corretos(): void
    {
        $usuario = User::factory()->create(['email' => 'medica@clinica.test']);

        $this->entrar('Medica@Clinica.test', 'senha-de-teste')->assertRedirect(route('painel.inicio'));

        $this->assertAuthenticatedAs($usuario);
        $this->assertNotNull($usuario->fresh()->ultimo_acesso_em);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Login)->where('user_id', $usuario->id)->exists());
    }

    public function test_senha_errada_nao_entra_e_e_auditada(): void
    {
        User::factory()->create(['email' => 'medica@clinica.test']);

        $this->entrar('medica@clinica.test', 'errada')->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest();
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::LoginFalhou)->exists());
    }

    public function test_bloqueia_apos_varias_tentativas_erradas(): void
    {
        User::factory()->create(['email' => 'medica@clinica.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->entrar('medica@clinica.test', 'errada');
        }

        // Mesmo com a senha certa, fica bloqueado por um tempo.
        $resposta = $this->entrar('medica@clinica.test', 'senha-de-teste');

        $resposta->assertSessionHasErrors('email');
        $this->assertStringContainsString('Muitas tentativas', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_usuario_de_outro_cliente_nao_entra_por_este_dominio(): void
    {
        $outro = $this->criarTenant('outra.test');
        User::factory()->create(['email' => 'medico@outra.test']);

        $this->usarTenant($this->tenant);

        $this->entrar('medico@outra.test', 'senha-de-teste')->assertSessionHasErrors('email');
        $this->assertGuest();

        // Pelo domínio dele, entra normalmente.
        $this->entrar('medico@outra.test', 'senha-de-teste', $outro)->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_usuario_inativo_nao_entra(): void
    {
        User::factory()->inativo()->create(['email' => 'ex@clinica.test']);

        $this->entrar('ex@clinica.test', 'senha-de-teste')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_usuario_desativado_durante_a_sessao_e_desconectado(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        $usuario->update(['ativo' => false]);

        $this->get($this->urlDe($this->tenant, '/painel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sair_encerra_a_sessao(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post($this->urlDe($this->tenant, '/painel/sair'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Logout)->exists());
    }
}

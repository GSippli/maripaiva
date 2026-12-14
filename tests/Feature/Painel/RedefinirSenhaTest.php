<?php

namespace Tests\Feature\Painel;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\RedefinirSenha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RedefinirSenhaTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->tenant = $this->criarTenant('clinica.test');
    }

    public function test_envia_link_com_o_dominio_do_cliente(): void
    {
        $usuario = User::factory()->create(['email' => 'medica@clinica.test']);

        $this->post($this->urlDe($this->tenant, '/painel/esqueci-senha'), ['email' => 'medica@clinica.test'])
            ->assertSessionHas('status');

        Notification::assertSentTo($usuario, RedefinirSenha::class, function (RedefinirSenha $n) use ($usuario) {
            $email = $n->toMail($usuario);

            return str_starts_with($email->actionUrl, 'https://clinica.test/painel/redefinir-senha/')
                && str_contains($email->subject, $this->tenant->nome);
        });
    }

    public function test_resposta_e_igual_para_email_inexistente(): void
    {
        $this->post($this->urlDe($this->tenant, '/painel/esqueci-senha'), ['email' => 'ninguem@clinica.test'])
            ->assertSessionHas('status', __('passwords.sent'));

        Notification::assertNothingSent();
    }

    public function test_nao_envia_link_para_usuario_de_outro_cliente(): void
    {
        $this->criarTenant('outra.test');
        User::factory()->create(['email' => 'medico@outra.test']);

        $this->post($this->urlDe($this->tenant, '/painel/esqueci-senha'), ['email' => 'medico@outra.test']);

        Notification::assertNothingSent();
    }

    public function test_redefine_a_senha_com_token_valido(): void
    {
        $usuario = User::factory()->create(['email' => 'medica@clinica.test']);
        $token = Password::createToken($usuario);

        $this->post($this->urlDe($this->tenant, '/painel/redefinir-senha'), [
            'token' => $token,
            'email' => 'medica@clinica.test',
            'password' => 'NovaSenha2026',
            'password_confirmation' => 'NovaSenha2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NovaSenha2026', $usuario->fresh()->password));
    }

    public function test_exige_senha_forte(): void
    {
        $usuario = User::factory()->create(['email' => 'medica@clinica.test']);

        $this->post($this->urlDe($this->tenant, '/painel/redefinir-senha'), [
            'token' => Password::createToken($usuario),
            'email' => 'medica@clinica.test',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ])->assertSessionHasErrors('password');
    }
}

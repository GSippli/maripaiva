<?php

namespace Tests\Feature\Lgpd;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Enums\StatusAgendamento;
use App\Models\AceitePrivacidade;
use App\Models\Agendamento;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\TermoPrivacidade;
use App\Models\TipoConsulta;
use App\Models\User;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Auditoria;
use App\Services\Lgpd\DadosDoPaciente;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LgpdTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $medico;

    private User $secretaria;

    private Local $local;

    private TipoConsulta $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test');
        $this->medico = User::factory()->create();
        $this->secretaria = User::factory()->secretaria()->create();
        $this->local = Local::factory()->create();
        $this->tipo = TipoConsulta::factory()->create(['nome' => 'Retorno', 'duracao_minutos' => 30]);
        foreach (range(1, 5) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '12:00']);
        }
    }

    private function url(string $caminho): string
    {
        return $this->urlDe($this->tenant, '/painel/'.ltrim($caminho, '/'));
    }

    /** @return array{0: Agendamento, 1: string} */
    private function online(string $quando = '2027-01-06 09:00'): array
    {
        $r = app(AgendarConsulta::class)->peloPaciente($this->tipo, $this->local, CarbonImmutable::parse($quando, 'America/Sao_Paulo'),
            '+5521987654321', null, 'Maria da Silva', true);

        return [$r['agendamento'], $r['token']];
    }

    // ---------- Acesso ----------

    public function test_secretaria_nao_acessa_pacientes_auditoria_usuarios_nem_termo(): void
    {
        [$a] = $this->online();

        foreach (['pacientes', 'pacientes/'.$a->paciente_id, 'pacientes/'.$a->paciente_id.'/exportar', 'auditoria', 'usuarios', 'usuarios/novo', 'configuracoes/privacidade'] as $caminho) {
            $this->actingAs($this->secretaria)->get($this->url($caminho))->assertForbidden();
        }
        $this->actingAs($this->secretaria)->delete($this->url('pacientes/'.$a->paciente_id), ['confirmacao' => 'EXCLUIR'])->assertForbidden();
        $this->assertNull($a->paciente->refresh()->anonimizado_em);
    }

    public function test_medico_abre_as_telas(): void
    {
        [$a] = $this->online();

        foreach (['pacientes', 'pacientes?busca=maria', 'pacientes?busca=98765', 'pacientes/'.$a->paciente_id, 'auditoria', 'auditoria?acao=criou&de=2027-01-01&ate=2027-01-31',
            'usuarios', 'usuarios/novo', 'usuarios/'.$this->secretaria->id.'/editar', 'configuracoes/privacidade'] as $caminho) {
            $this->actingAs($this->medico)->get($this->url($caminho))->assertOk();
        }
    }

    public function test_busca_de_pacientes(): void
    {
        $this->online();
        Paciente::factory()->create(['nome' => 'João Souza', 'telefone' => '+5521911112222']);

        $this->actingAs($this->medico)->get($this->url('pacientes?busca=Maria'))->assertSee('Maria da Silva')->assertDontSee('João Souza');
        $this->actingAs($this->medico)->get($this->url('pacientes?busca=1111'))->assertSee('João Souza')->assertDontSee('Maria da Silva');
    }

    // ---------- Exportar ----------

    public function test_exporta_todos_os_dados_e_audita(): void
    {
        [$a] = $this->online();

        $resposta = $this->actingAs($this->medico)->get($this->url('pacientes/'.$a->paciente_id.'/exportar'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="paciente-'.$a->paciente_id.'-dados.json"');

        $dados = json_decode($resposta->getContent(), true);
        $this->assertSame('Maria da Silva', $dados['paciente']['nome']);
        $this->assertSame('(21) 98765-4321', $dados['paciente']['telefone']);
        $this->assertSame('2027-01-06 09:00', $dados['agendamentos'][0]['data_hora']);
        $this->assertSame('Retorno', $dados['agendamentos'][0]['tipo']);
        $this->assertTrue($dados['consentimentos'][0]['autorizou_whatsapp']);
        $this->assertSame(1, $dados['consentimentos'][0]['termo_versao']);
        $this->assertNotEmpty($dados['agendamentos'][0]['mensagens_whatsapp']);

        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Exportou)->where('user_id', $this->medico->id)->exists());
    }

    // ---------- Excluir (anonimizar) ----------

    public function test_exclusao_exige_confirmacao(): void
    {
        [$a] = $this->online();

        $this->actingAs($this->medico)->delete($this->url('pacientes/'.$a->paciente_id), ['confirmacao' => 'sim'])
            ->assertSessionHasErrors('confirmacao');
        $this->assertNull($a->paciente->refresh()->anonimizado_em);
    }

    public function test_exclusao_anonimiza_cancela_futuras_e_mantem_historico(): void
    {
        [$futura, $token] = $this->online('2027-01-06 09:00');
        $paciente = $futura->paciente;
        $passada = Agendamento::factory()->em('2026-12-20 09:00')->create([
            'paciente_id' => $paciente->id, 'tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id,
            'status' => StatusAgendamento::Compareceu, 'observacao' => 'Traz exames',
        ]);

        $this->actingAs($this->medico)->delete($this->url('pacientes/'.$paciente->id), ['confirmacao' => 'EXCLUIR'])
            ->assertRedirect(route('painel.pacientes.index'));

        $paciente->refresh();
        $this->assertSame(DadosDoPaciente::NOME_ANONIMO, $paciente->nome);
        $this->assertNull($paciente->telefone);
        $this->assertNotNull($paciente->anonimizado_em);

        $this->assertSame(StatusAgendamento::Cancelado, $futura->refresh()->status);
        $this->assertSame('lgpd', $futura->cancelado_por);
        $this->assertNull($futura->token_gestao_hash);
        $this->assertSame(StatusAgendamento::Compareceu, $passada->refresh()->status); // histórico mantido
        $this->assertNull($passada->observacao);

        $this->assertNull(AceitePrivacidade::where('paciente_id', $paciente->id)->value('ip'));
        $this->assertTrue(AceitePrivacidade::where('paciente_id', $paciente->id)->exists()); // prova do consentimento

        // O link antigo não funciona mais
        $this->get($this->urlDe($this->tenant, '/consulta/'.$token))->assertNotFound();

        // Some da lista e das buscas
        $this->actingAs($this->medico)->get($this->url('pacientes'))->assertDontSee('Maria da Silva');
        $this->actingAs($this->secretaria)->getJson($this->url('agendamentos/pacientes-por-telefone?telefone=21987654321'))->assertJsonCount(0, 'pacientes');

        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Anonimizou)->exists());
        // Nada do nome nos dados da auditoria
        $this->assertFalse(RegistroAuditoria::where('dados', 'like', '%Maria%')->exists());
    }

    // ---------- Correção e consentimento ----------

    public function test_corrige_cadastro_e_audita(): void
    {
        [$a] = $this->online();

        $this->actingAs($this->medico)->put($this->url('pacientes/'.$a->paciente_id), ['nome' => 'maria da silva santos', 'telefone' => '21 98765-0000'])
            ->assertSessionHasNoErrors();

        $p = $a->paciente->refresh();
        $this->assertSame('Maria da Silva Santos', $p->nome);
        $this->assertSame('+5521987650000', $p->telefone);
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Cadastro do paciente corrigido')->exists());
    }

    public function test_revogar_whatsapp_pelo_painel(): void
    {
        [$a] = $this->online();

        $this->actingAs($this->medico)->post($this->url('pacientes/'.$a->paciente_id.'/revogar-whatsapp'))->assertRedirect();

        $this->assertFalse($a->paciente->consentiuWhatsapp());
    }

    public function test_paciente_para_de_receber_whatsapp_pelo_link(): void
    {
        [$a, $token] = $this->online();

        $this->get($this->urlDe($this->tenant, '/consulta/'.$token))->assertSee('Não quero mais receber mensagens');
        $this->post($this->urlDe($this->tenant, '/consulta/'.$token.'/whatsapp/parar'))->assertRedirect();

        $this->assertFalse($a->paciente->consentiuWhatsapp());
        $this->get($this->urlDe($this->tenant, '/consulta/'.$token))->assertDontSee('Não quero mais receber mensagens');
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Paciente revogou o WhatsApp (link)')->whereNull('user_id')->exists());
    }

    // ---------- Termo de privacidade ----------

    public function test_nova_versao_do_termo_e_aceites_apontam_para_a_versao_lida(): void
    {
        [$a] = $this->online('2027-01-06 09:00');
        $v1 = TermoPrivacidade::vigente();

        $texto = "# Novo termo\n\n".str_repeat('Texto do termo revisado pela advogada. ', 10);
        $this->actingAs($this->medico)->post($this->url('configuracoes/privacidade'), ['texto' => $texto])->assertRedirect();

        $v2 = TermoPrivacidade::vigente();
        $this->assertSame(2, $v2->versao);
        $this->assertSame($v1->id, $a->paciente->aceites()->first()->termo_privacidade_id);

        $this->get($this->urlDe($this->tenant, '/privacidade'))->assertSee('Novo termo');

        // Mesmo texto não cria versão
        $this->actingAs($this->medico)->post($this->url('configuracoes/privacidade'), ['texto' => $texto]);
        $this->assertSame(2, TermoPrivacidade::count());

        // Novo agendamento aceita a versão 2
        [$b] = $this->online('2027-01-07 09:00');
        $this->assertSame($v2->id, AceitePrivacidade::where('agendamento_id', $b->id)->value('termo_privacidade_id'));
    }

    public function test_termo_curto_demais_e_recusado(): void
    {
        $this->actingAs($this->medico)->post($this->url('configuracoes/privacidade'), ['texto' => 'curto'])->assertSessionHasErrors('texto');
    }

    // ---------- Usuários ----------

    public function test_cria_usuario_com_senha_provisoria(): void
    {
        $resposta = $this->actingAs($this->medico)->post($this->url('usuarios'), [
            'name' => 'Joana', 'email' => 'JOANA@Clinica.com', 'perfil' => 'secretaria',
        ])->assertRedirect();

        $senha = session('senha_provisoria')['senha'];
        $joana = User::where('email', 'joana@clinica.com')->sole();
        $this->assertSame(Perfil::Secretaria, $joana->perfil);
        $this->assertSame($this->tenant->id, $joana->tenant_id);
        $this->assertTrue(password_verify($senha, $joana->password));
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Criou)->where('auditavel_id', $joana->id)->exists());

        // Aparece na tela seguinte ao cadastro e nunca mais.
        $this->actingAs($this->medico)->get($this->url('usuarios'))->assertSee($senha);
        $this->actingAs($this->medico)->get($this->url('usuarios'))->assertDontSee($senha);
    }

    public function test_email_unico_no_sistema_inteiro(): void
    {
        $this->criarTenant('outra.test');
        User::factory()->create(['email' => 'ja@existe.com']);
        $this->usarTenant($this->tenant);

        $this->actingAs($this->medico)->post($this->url('usuarios'), ['name' => 'X', 'email' => 'ja@existe.com', 'perfil' => 'secretaria'])
            ->assertSessionHasErrors('email');
    }

    public function test_desativa_usuario_e_ele_perde_o_acesso(): void
    {
        $this->actingAs($this->medico)->put($this->url('usuarios/'.$this->secretaria->id), ['name' => 'Sec', 'perfil' => 'secretaria', 'ativo' => '0'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($this->secretaria->refresh()->ativo);
        $this->actingAs($this->secretaria)->get($this->url(''))->assertRedirect(route('login'));
    }

    public function test_medico_nao_se_desativa_nem_se_rebaixa(): void
    {
        $this->actingAs($this->medico)->put($this->url('usuarios/'.$this->medico->id), ['name' => 'Eu', 'perfil' => 'secretaria', 'ativo' => '1'])
            ->assertSessionHasErrors('perfil');
        $this->actingAs($this->medico)->put($this->url('usuarios/'.$this->medico->id), ['name' => 'Eu', 'perfil' => 'medico', 'ativo' => '0'])
            ->assertSessionHasErrors('perfil');
        $this->assertTrue($this->medico->refresh()->ativo);
    }

    public function test_nova_senha_provisoria(): void
    {
        $antiga = $this->secretaria->password;

        $this->actingAs($this->medico)->post($this->url('usuarios/'.$this->secretaria->id.'/nova-senha'))->assertRedirect();

        $this->assertNotSame($antiga, $this->secretaria->refresh()->password);
        $this->assertTrue(password_verify(session('senha_provisoria')['senha'], $this->secretaria->password));
        $this->actingAs($this->medico)->post($this->url('usuarios/'.$this->medico->id.'/nova-senha'))->assertForbidden();
    }

    // ---------- Auditoria e isolamento ----------

    public function test_auditoria_filtra_e_mostra_so_o_cliente_atual(): void
    {
        [$a] = $this->online();
        $this->actingAs($this->secretaria)->get($this->url('agendamentos/'.$a->id));

        $outro = $this->criarTenant('outra.test');
        app(Auditoria::class)->registrar(AcaoAuditoria::Alterou, null, 'Registro de outro cliente');
        $this->usarTenant($this->tenant);

        $this->actingAs($this->medico)->get($this->url('auditoria'))
            ->assertSee('Abriu o agendamento')->assertDontSee('Registro de outro cliente');
        $this->actingAs($this->medico)->get($this->url('auditoria?acao=criou'))
            ->assertSee('Agendamento online pelo paciente')->assertDontSee('Abriu o agendamento');
        $this->actingAs($this->medico)->get($this->url('auditoria?usuario='.$this->secretaria->id))
            ->assertSee('Abriu o agendamento')->assertDontSee('Agendamento online pelo paciente');
    }

    public function test_nao_acessa_paciente_nem_usuario_de_outro_cliente(): void
    {
        $outro = $this->criarTenant('outra.test');
        $pacienteDeFora = Paciente::factory()->create();
        $usuarioDeFora = User::factory()->secretaria()->create();
        $this->usarTenant($this->tenant);

        $this->actingAs($this->medico)->get($this->url('pacientes/'.$pacienteDeFora->id))->assertNotFound();
        $this->actingAs($this->medico)->get($this->url('pacientes/'.$pacienteDeFora->id.'/exportar'))->assertNotFound();
        $this->actingAs($this->medico)->delete($this->url('pacientes/'.$pacienteDeFora->id), ['confirmacao' => 'EXCLUIR'])->assertNotFound();
        $this->actingAs($this->medico)->get($this->url('usuarios/'.$usuarioDeFora->id.'/editar'))->assertNotFound();
        $this->actingAs($this->medico)->post($this->url('usuarios/'.$usuarioDeFora->id.'/nova-senha'))->assertNotFound();
        $this->actingAs($this->medico)->get($this->url('usuarios'))->assertDontSee($usuarioDeFora->email);
    }
}

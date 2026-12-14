<?php

namespace Tests\Feature\Painel;

use App\Enums\AcaoAuditoria;
use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Events\AgendamentoCriado;
use App\Events\AgendamentoRemarcado;
use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AgendaDoPainelTest extends TestCase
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
        // Segunda-feira, 4 de janeiro de 2027, 08:00 (Rio).
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test');
        $this->medico = User::factory()->create();
        $this->secretaria = User::factory()->secretaria()->create();
        $this->local = Local::factory()->create(['nome' => 'Consultório Centro']);
        $this->tipo = TipoConsulta::factory()->create(['nome' => 'Retorno', 'duracao_minutos' => 30]);

        foreach (range(1, 5) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '12:00']);
        }
    }

    private function url(string $caminho = ''): string
    {
        return $this->urlDe($this->tenant, '/painel/'.ltrim($caminho, '/'));
    }

    private function agendamento(string $quando = '2027-01-05 09:00', array $atributos = []): Agendamento
    {
        return Agendamento::factory()->em($quando)->create(array_merge([
            'tipo_consulta_id' => $this->tipo->id,
            'local_id' => $this->local->id,
            'paciente_id' => Paciente::factory()->create(['nome' => 'Maria da Silva', 'telefone' => '+5521987654321'])->id,
        ], $atributos));
    }

    private function dadosNovo(array $extra = []): array
    {
        return array_merge([
            'telefone' => '(21) 98765-4321',
            'nome' => 'joão de souza',
            'tipo_consulta_id' => $this->tipo->id,
            'local_id' => $this->local->id,
            'data' => '2027-01-05',
            'hora' => '10:00',
        ], $extra);
    }

    // ---------- Visões da agenda ----------

    public function test_secretaria_e_medico_veem_a_agenda_nas_tres_visoes(): void
    {
        $this->agendamento();

        foreach ([$this->medico, $this->secretaria] as $usuario) {
            foreach (['dia', 'semana'] as $visao) {
                $this->actingAs($usuario)->get($this->url('?visao='.$visao.'&data=2027-01-05'))
                    ->assertOk()->assertSee('Maria da Silva');
            }
            // No mês aparece só a contagem do dia.
            $this->actingAs($usuario)->get($this->url('?visao=mes&data=2027-01-05'))
                ->assertOk()->assertSee('05/01: 1 consulta');
        }
    }

    public function test_visao_do_dia_mostra_so_o_dia_e_esconde_cancelados_por_padrao(): void
    {
        $this->agendamento('2027-01-05 09:00');
        $this->agendamento('2027-01-06 09:00', ['paciente_id' => Paciente::factory()->create(['nome' => 'Outro Dia'])->id]);
        $this->agendamento('2027-01-05 10:00', [
            'paciente_id' => Paciente::factory()->create(['nome' => 'Fulano Cancelado'])->id,
            'status' => StatusAgendamento::Cancelado,
        ]);

        $this->actingAs($this->secretaria)->get($this->url('?visao=dia&data=2027-01-05'))
            ->assertOk()->assertSee('Maria da Silva')->assertDontSee('Outro Dia')->assertDontSee('Fulano Cancelado')
            ->assertSee('Terça-feira, 5 de janeiro de 2027');

        $this->actingAs($this->secretaria)->get($this->url('?visao=dia&data=2027-01-05&cancelados=1'))
            ->assertSee('Fulano Cancelado');
    }

    public function test_dia_usa_o_fuso_do_cliente(): void
    {
        // 22:30 no Rio = 01:30 UTC do dia seguinte: precisa aparecer no dia 5.
        $this->agendamento('2027-01-05 22:30');

        $this->actingAs($this->medico)->get($this->url('?visao=dia&data=2027-01-05'))->assertSee('Maria da Silva');
        $this->actingAs($this->medico)->get($this->url('?visao=dia&data=2027-01-06'))->assertDontSee('Maria da Silva');
    }

    public function test_semana_comeca_na_segunda_e_mes_conta_consultas(): void
    {
        $this->agendamento('2027-01-10 09:00'); // domingo: ainda na semana de 4 a 10
        $this->agendamento('2027-01-20 09:00', ['paciente_id' => Paciente::factory()->create(['nome' => 'Ana Lima'])->id]);

        $this->actingAs($this->medico)->get($this->url('?visao=semana&data=2027-01-06'))
            ->assertSee('4 a 10 de janeiro de 2027')->assertSee('Maria da Silva')->assertDontSee('Ana Lima');

        $this->actingAs($this->medico)->get($this->url('?visao=mes&data=2027-01-15'))
            ->assertSee('Janeiro de 2027')->assertSee('20/01: 1 consulta', false);
    }

    public function test_bloqueio_aparece_na_agenda(): void
    {
        Bloqueio::factory()->create([
            'inicio' => CarbonImmutable::parse('2027-01-05 00:00', 'America/Sao_Paulo')->utc(),
            'fim' => CarbonImmutable::parse('2027-01-06 00:00', 'America/Sao_Paulo')->utc(),
            'motivo' => 'Congresso',
        ]);

        $this->actingAs($this->medico)->get($this->url('?visao=dia&data=2027-01-05'))->assertSee('Congresso');
        $this->actingAs($this->medico)->get($this->url('?visao=dia&data=2027-01-06'))->assertDontSee('Congresso');
    }

    public function test_data_invalida_volta_para_hoje(): void
    {
        $this->actingAs($this->medico)->get($this->url('?visao=dia&data=2027-02-31x'))
            ->assertOk()->assertSee('Segunda-feira, 4 de janeiro de 2027');
    }

    // ---------- Criar ----------

    public function test_secretaria_cria_agendamento_com_paciente_novo(): void
    {
        Event::fake([AgendamentoCriado::class]);

        $resposta = $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['consentiu_whatsapp' => '1']));

        $agendamento = Agendamento::with('paciente')->sole();
        $resposta->assertRedirect(route('painel.agendamentos.show', $agendamento));

        $this->assertSame('João de Souza', $agendamento->paciente->nome);
        $this->assertSame('+5521987654321', $agendamento->paciente->telefone);
        $this->assertSame(OrigemAgendamento::Painel, $agendamento->origem);
        $this->assertSame(StatusAgendamento::Agendado, $agendamento->status);
        $this->assertTrue($agendamento->paciente->consentiuWhatsapp());
        $this->assertNotNull($agendamento->linkDoPaciente());
        $this->assertSame('2027-01-05 13:00', $agendamento->inicio->utc()->format('Y-m-d H:i'));

        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Criou)->where('user_id', $this->secretaria->id)->exists());
        Event::assertDispatched(AgendamentoCriado::class);
    }

    public function test_sem_consentimento_informado_nao_registra_whatsapp(): void
    {
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo());

        $this->assertFalse(Paciente::sole()->consentiuWhatsapp());
    }

    public function test_mesmo_telefone_e_nome_reaproveita_o_paciente(): void
    {
        $existente = Paciente::factory()->create(['nome' => 'João de Souza', 'telefone' => '+5521987654321']);

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['nome' => 'JOÃO DE SOUZA']));

        $this->assertSame(1, Paciente::count());
        $this->assertSame($existente->id, Agendamento::sole()->paciente_id);
    }

    public function test_escolhe_paciente_existente_do_mesmo_telefone(): void
    {
        $filho = Paciente::factory()->create(['nome' => 'Pedro Souza', 'telefone' => '+5521987654321']);

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['paciente_id' => $filho->id, 'nome' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame($filho->id, Agendamento::sole()->paciente_id);
    }

    public function test_nao_aceita_paciente_de_outro_telefone(): void
    {
        $outro = Paciente::factory()->create(['telefone' => '+5521911112222']);

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['paciente_id' => $outro->id]))
            ->assertSessionHasErrors('paciente_id');
        $this->assertSame(0, Agendamento::count());
    }

    public function test_telefone_invalido_e_nome_obrigatorio(): void
    {
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['telefone' => '123']))
            ->assertSessionHasErrors('telefone');
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['nome' => '']))
            ->assertSessionHasErrors('nome');
    }

    public function test_horario_ocupado_pede_encaixe_e_aceita_com_confirmacao(): void
    {
        $this->agendamento('2027-01-05 10:00');

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo())
            ->assertSessionHasErrors('hora');
        $this->assertStringContainsString('já existe consulta de Maria da Silva às 10:00', session('errors')->first('hora'));
        $this->assertSame(1, Agendamento::count());

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['encaixe' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Agendamento::count());
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Encaixe pelo painel')->exists());
    }

    public function test_horario_recusado_nao_grava_paciente_novo(): void
    {
        $this->agendamento('2027-01-05 10:00');

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['telefone' => '21911112222']))
            ->assertSessionHasErrors('hora');

        $this->assertFalse(Paciente::where('telefone', '+5521911112222')->exists());
    }

    public function test_fora_do_expediente_tambem_pede_encaixe(): void
    {
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['hora' => '18:00']))
            ->assertSessionHasErrors('hora');

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['hora' => '18:00', 'encaixe' => '1']))
            ->assertSessionHasNoErrors();
    }

    public function test_painel_ignora_antecedencia_minima_do_paciente(): void
    {
        // Hoje às 10:00 (2h depois de "agora"): paciente não poderia (12h), a equipe pode.
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['data' => '2027-01-04', 'hora' => '10:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_tipo_nao_atendido_no_local_e_recusado(): void
    {
        $outroLocal = Local::factory()->create();
        $this->tipo->locais()->sync([$outroLocal->id]);

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo())
            ->assertSessionHasErrors('tipo_consulta_id');
    }

    // ---------- Ver, alterar, status, cancelar ----------

    public function test_ver_agendamento_registra_visualizacao(): void
    {
        $a = $this->agendamento();

        $this->actingAs($this->secretaria)->get($this->url('agendamentos/'.$a->id))->assertOk()->assertSee('Maria da Silva');

        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Visualizou)
            ->where('auditavel_id', $a->id)->where('user_id', $this->secretaria->id)->exists());
    }

    public function test_historico_so_aparece_para_o_medico(): void
    {
        $a = $this->agendamento();

        $this->actingAs($this->medico)->get($this->url('agendamentos/'.$a->id))->assertSee('Histórico');
        $this->actingAs($this->secretaria)->get($this->url('agendamentos/'.$a->id))->assertDontSee('Histórico');
    }

    public function test_formularios_abrem(): void
    {
        $a = $this->agendamento();

        $this->actingAs($this->secretaria)->get($this->url('agendamentos/novo?data=2027-01-05'))->assertOk();
        $this->actingAs($this->secretaria)->get($this->url('agendamentos/novo?paciente='.$a->paciente_id))->assertOk()->assertSee('Maria da Silva');
        $this->actingAs($this->secretaria)->get($this->url('agendamentos/'.$a->id.'/editar'))->assertOk();
    }

    public function test_remarcar_pelo_painel_volta_para_agendado_e_audita(): void
    {
        Event::fake([AgendamentoRemarcado::class]);
        $a = $this->agendamento('2027-01-05 09:00', ['status' => StatusAgendamento::Confirmado]);

        $this->actingAs($this->secretaria)->put($this->url('agendamentos/'.$a->id), [
            'tipo_consulta_id' => $this->tipo->id,
            'local_id' => $this->local->id,
            'data' => '2027-01-07',
            'hora' => '11:00',
            'observacao' => 'Pediu horário mais tarde',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $a->refresh();
        $this->assertSame('2027-01-07 14:00', $a->inicio->utc()->format('Y-m-d H:i'));
        $this->assertSame(StatusAgendamento::Agendado, $a->status);
        $this->assertSame('Pediu horário mais tarde', $a->observacao);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Remarcou)->where('auditavel_id', $a->id)->exists());
        Event::assertDispatched(AgendamentoRemarcado::class);
    }

    public function test_alterar_so_observacao_mantem_status(): void
    {
        Event::fake([AgendamentoRemarcado::class]);
        $a = $this->agendamento('2027-01-05 09:00', ['status' => StatusAgendamento::Confirmado]);

        $this->actingAs($this->secretaria)->put($this->url('agendamentos/'.$a->id), [
            'tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id,
            'data' => '2027-01-05', 'hora' => '09:00', 'observacao' => 'Trazer exames',
        ])->assertSessionHasNoErrors();

        $this->assertSame(StatusAgendamento::Confirmado, $a->refresh()->status);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Alterou)->where('auditavel_id', $a->id)->exists());
        Event::assertNotDispatched(AgendamentoRemarcado::class);
    }

    public function test_remarcar_para_horario_ocupado_pede_encaixe(): void
    {
        $a = $this->agendamento('2027-01-05 09:00');
        $this->agendamento('2027-01-05 10:00', ['paciente_id' => Paciente::factory()->create(['nome' => 'Ana Lima'])->id]);

        $dados = ['tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id, 'data' => '2027-01-05', 'hora' => '10:00'];

        $this->actingAs($this->secretaria)->put($this->url('agendamentos/'.$a->id), $dados)->assertSessionHasErrors('hora');
        $this->actingAs($this->secretaria)->put($this->url('agendamentos/'.$a->id), $dados + ['encaixe' => '1'])->assertSessionHasNoErrors();
    }

    public function test_mudar_status_e_auditado(): void
    {
        $a = $this->agendamento();

        foreach (['confirmado', 'compareceu', 'faltou'] as $status) {
            $this->actingAs($this->secretaria)->patch($this->url('agendamentos/'.$a->id.'/status'), ['status' => $status])->assertRedirect();
            $this->assertSame($status, $a->refresh()->status->value);
        }

        $this->assertSame(3, RegistroAuditoria::where('acao', AcaoAuditoria::Alterou)->where('auditavel_id', $a->id)->count());

        // "cancelado" não entra por aqui
        $this->actingAs($this->secretaria)->patch($this->url('agendamentos/'.$a->id.'/status'), ['status' => 'cancelado'])
            ->assertSessionHasErrors('status');
    }

    public function test_cancelar_pelo_painel_libera_o_horario(): void
    {
        $a = $this->agendamento('2027-01-05 10:00');

        $this->actingAs($this->secretaria)->post($this->url('agendamentos/'.$a->id.'/cancelar'), ['motivo' => 'Paciente ligou'])->assertRedirect();

        $a->refresh();
        $this->assertSame(StatusAgendamento::Cancelado, $a->status);
        $this->assertSame('painel', $a->cancelado_por);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Cancelou)->where('user_id', $this->secretaria->id)->exists());

        // horário livre de novo
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo())->assertSessionHasNoErrors();

        // cancelado não pode ser editado nem mudar de status
        $this->actingAs($this->secretaria)->get($this->url('agendamentos/'.$a->id.'/editar'))->assertRedirect();
        $this->actingAs($this->secretaria)->patch($this->url('agendamentos/'.$a->id.'/status'), ['status' => 'confirmado']);
        $this->assertSame(StatusAgendamento::Cancelado, $a->refresh()->status);
    }

    // ---------- Apoio ao formulário ----------

    public function test_busca_pacientes_por_telefone(): void
    {
        Paciente::factory()->create(['nome' => 'Maria Souza', 'telefone' => '+5521987654321']);
        Paciente::factory()->create(['nome' => 'Pedro Souza', 'telefone' => '+5521987654321']);
        Paciente::factory()->create(['nome' => 'Outro', 'telefone' => '+5521900000000']);

        $this->actingAs($this->secretaria)->getJson($this->url('agendamentos/pacientes-por-telefone?telefone=21987654321'))
            ->assertOk()->assertJsonCount(2, 'pacientes')->assertJsonPath('pacientes.0.nome', 'Maria Souza');
    }

    public function test_horarios_livres_para_a_equipe(): void
    {
        $this->agendamento('2027-01-05 09:00');

        $resposta = $this->actingAs($this->secretaria)->getJson($this->url(
            "agendamentos/horarios-livres?tipo={$this->tipo->id}&local={$this->local->id}&data=2027-01-05"
        ))->assertOk();

        $horarios = $resposta->json('horarios');
        $this->assertContains('08:00', $horarios);
        $this->assertNotContains('09:00', $horarios);
        $this->assertContains('11:30', $horarios);
    }

    // ---------- Segurança ----------

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get($this->url())->assertRedirect();
        $this->post($this->url('agendamentos'), $this->dadosNovo())->assertRedirect();
        $this->assertSame(0, Agendamento::count());
    }

    public function test_nao_acessa_agendamento_de_outro_cliente(): void
    {
        $outro = $this->criarTenant('outra.test');
        $deFora = Agendamento::factory()->create(); // criado no tenant atual (outro)
        $pacienteDeFora = $deFora->paciente;

        $this->usarTenant($this->tenant);
        $this->agendamento();

        $rotas = [
            ['get', 'agendamentos/'.$deFora->id],
            ['get', 'agendamentos/'.$deFora->id.'/editar'],
            ['patch', 'agendamentos/'.$deFora->id.'/status'],
            ['post', 'agendamentos/'.$deFora->id.'/cancelar'],
        ];
        foreach ($rotas as [$metodo, $caminho]) {
            $this->actingAs($this->secretaria)->{$metodo}($this->url($caminho), ['status' => 'confirmado'])->assertNotFound();
        }

        // Não aparece na agenda nem na busca por telefone
        $this->actingAs($this->secretaria)->get($this->url('?visao=mes&data='.$deFora->inicio->format('Y-m-d')))
            ->assertDontSee($pacienteDeFora->nome);
        $this->actingAs($this->secretaria)->getJson($this->url('agendamentos/pacientes-por-telefone?telefone='.urlencode($pacienteDeFora->telefone)))
            ->assertJsonCount(0, 'pacientes');

        // Não dá para usar tipo/local de outro cliente
        $this->usarTenant($outro);
        $localDeFora = Local::factory()->create();
        $this->usarTenant($this->tenant);
        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), $this->dadosNovo(['local_id' => $localDeFora->id]))
            ->assertSessionHasErrors('local_id');
    }

    public function test_usuario_de_outro_cliente_nao_entra_no_painel(): void
    {
        $outro = $this->criarTenant('outra.test');
        $intruso = User::factory()->create();
        $this->usarTenant($this->tenant);

        $this->actingAs($intruso)->get($this->url())->assertForbidden();
    }
}

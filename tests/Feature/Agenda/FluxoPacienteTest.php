<?php

namespace Tests\Feature\Agenda;

use App\Enums\AcaoAuditoria;
use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Events\AgendamentoCriado;
use App\Models\AceitePrivacidade;
use App\Models\Agendamento;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * "Agora": segunda, 04/01/2027 08:00 (São Paulo). Atendimento de segunda a sexta, 08:00–12:00.
 * Primeiro horário disponível ao paciente (12h de antecedência): terça 05/01 08:00.
 */
class FluxoPacienteTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Local $local;

    private TipoConsulta $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test');
        $this->local = Local::factory()->create(['nome' => 'Consultório Centro']);
        $this->tipo = TipoConsulta::factory()->create(['nome' => 'Consulta', 'duracao_minutos' => 30]);

        foreach (range(1, 5) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '12:00']);
        }
    }

    private function url(string $caminho): string
    {
        return $this->urlDe($this->tenant, $caminho);
    }

    private function params(string $inicio = '2027-01-05T08:00'): array
    {
        return ['local' => $this->local->id, 'tipo' => $this->tipo->id, 'inicio' => $inicio];
    }

    /**
     * Percorre telefone → paciente → confirmar.
     */
    private function agendar(string $telefone = '(21) 98765-4321', array $paciente = ['paciente' => 'novo', 'nome' => 'Maria da Silva'], array $aceites = ['aceite_privacidade' => '1', 'aceite_whatsapp' => '1'], string $inicio = '2027-01-05T08:00')
    {
        $this->post($this->url('/agendar/telefone'), $this->params($inicio) + ['telefone' => $telefone])->assertRedirect(route('agendar.paciente'));
        $this->post($this->url('/agendar/paciente'), $paciente)->assertRedirect(route('agendar.revisar'));

        return $this->post($this->url('/agendar/confirmar'), $aceites);
    }

    public function test_passos_iniciais_pulam_escolhas_unicas(): void
    {
        // Um local e um tipo: vai direto para a escolha da data.
        $this->get($this->url('/agendar'))->assertRedirect(route('agendar.tipo', ['local' => $this->local->id]));
        $this->get($this->url('/agendar/tipo?local='.$this->local->id))
            ->assertRedirect(route('agendar.data', ['local' => $this->local->id, 'tipo' => $this->tipo->id]));
    }

    public function test_com_varios_locais_pergunta_o_local(): void
    {
        $outro = Local::factory()->create(['nome' => 'Consultório Praia']);
        HorarioAtendimento::factory()->create(['local_id' => $outro->id, 'dia_semana' => 1]);

        $this->get($this->url('/agendar'))->assertRedirect(route('agendar.local'));
        $this->get($this->url('/agendar/local'))->assertOk()->assertSee('Consultório Centro')->assertSee('Consultório Praia');
    }

    public function test_lista_datas_e_horarios_disponiveis(): void
    {
        $this->get($this->url("/agendar/data?local={$this->local->id}&tipo={$this->tipo->id}"))
            ->assertOk()->assertSee('Terça-feira')->assertSee('5 de janeiro');

        $this->get($this->url("/agendar/horario?local={$this->local->id}&tipo={$this->tipo->id}&data=2027-01-05"))
            ->assertOk()->assertSee('08:00')->assertSee('11:30')->assertDontSee('12:00');
    }

    public function test_agendamento_completo_registra_tudo(): void
    {
        Event::fake([AgendamentoCriado::class]);

        $this->agendar()->assertRedirect(route('agendar.concluido'));

        $agendamento = Agendamento::with('paciente')->sole();
        $this->assertSame('Maria da Silva', $agendamento->paciente->nome);
        $this->assertSame('+5521987654321', $agendamento->paciente->telefone);
        $this->assertSame(StatusAgendamento::Agendado, $agendamento->status);
        $this->assertSame(OrigemAgendamento::Online, $agendamento->origem);
        $this->assertSame('2027-01-05 11:00', $agendamento->inicio->format('Y-m-d H:i')); // UTC
        $this->assertSame('2027-01-05 11:30', $agendamento->fim->format('Y-m-d H:i'));
        $this->assertNotNull($agendamento->token_gestao_hash);

        // LGPD: aceite com data/hora, versão do termo e consentimento de WhatsApp.
        $aceite = AceitePrivacidade::with('termo')->sole();
        $this->assertTrue($aceite->consentiu_whatsapp);
        $this->assertSame(1, $aceite->termo->versao);
        $this->assertNotNull($aceite->aceito_em);
        $this->assertSame($agendamento->id, $aceite->agendamento_id);
        $this->assertTrue($agendamento->paciente->consentiuWhatsapp());

        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Criou)->where('auditavel_id', $agendamento->id)->exists());
        Event::assertDispatched(AgendamentoCriado::class);
    }

    public function test_pagina_de_conclusao_mostra_link_que_funciona(): void
    {
        $this->agendar();

        $resposta = $this->get($this->url('/agendar/concluido'))->assertOk()->assertSee('Consulta agendada!');
        preg_match('#/consulta/([A-Za-z0-9]{48})#', $resposta->getContent(), $m);

        $this->assertNotEmpty($m);
        $this->get($this->url('/consulta/'.$m[1]))->assertOk()->assertSee('Maria S.');
    }

    public function test_whatsapp_e_opcional(): void
    {
        $this->agendar(aceites: ['aceite_privacidade' => '1'])->assertRedirect(route('agendar.concluido'));

        $this->assertFalse(AceitePrivacidade::sole()->consentiu_whatsapp);
        $this->assertFalse(Paciente::sole()->consentiuWhatsapp());
    }

    public function test_termo_de_privacidade_e_obrigatorio(): void
    {
        $this->agendar(aceites: ['aceite_whatsapp' => '1'])->assertSessionHasErrors('aceite_privacidade');

        $this->assertSame(0, Agendamento::count());
        $this->assertSame(0, Paciente::count());
    }

    public function test_telefone_invalido_e_recusado(): void
    {
        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '98765-4321'])
            ->assertSessionHasErrors('telefone');
    }

    public function test_robo_que_preenche_campo_armadilha_e_barrado(): void
    {
        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '21987654321', 'site' => 'spam'])
            ->assertStatus(422);
    }

    public function test_mesmo_telefone_mostra_pacientes_e_permite_escolher(): void
    {
        $this->agendar();

        // Segunda consulta com o mesmo telefone: a paciente aparece com nome parcial.
        $this->post($this->url('/agendar/telefone'), $this->params('2027-01-05T09:00') + ['telefone' => '21 98765-4321']);
        $this->get($this->url('/agendar/paciente'))->assertOk()->assertSee('Maria S.')->assertDontSee('Maria da Silva')->assertSee('Outra pessoa');

        $maria = Paciente::sole();
        $this->post($this->url('/agendar/paciente'), ['paciente' => (string) $maria->id]);
        $this->post($this->url('/agendar/confirmar'), ['aceite_privacidade' => '1'])->assertRedirect(route('agendar.concluido'));

        $this->assertSame(1, Paciente::count());
        $this->assertSame(2, $maria->agendamentos()->count());
    }

    public function test_mesmo_telefone_pode_cadastrar_outra_pessoa(): void
    {
        $this->agendar();
        $this->agendar(paciente: ['paciente' => 'novo', 'nome' => 'Pedro da Silva'], inicio: '2027-01-05T09:00');

        $this->assertSame(['Maria da Silva', 'Pedro da Silva'], Paciente::orderBy('nome')->pluck('nome')->all());
        $this->assertSame(1, Paciente::distinct()->count('telefone'));
    }

    public function test_nao_permite_escolher_paciente_de_outro_telefone(): void
    {
        $outro = Paciente::factory()->create(['telefone' => '+5521911112222']);

        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '21987654321']);
        $this->post($this->url('/agendar/paciente'), ['paciente' => (string) $outro->id])->assertSessionHasErrors('paciente');
    }

    public function test_nome_precisa_ter_sobrenome(): void
    {
        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '21987654321']);
        $this->post($this->url('/agendar/paciente'), ['paciente' => 'novo', 'nome' => 'Maria'])->assertSessionHasErrors('nome');
    }

    public function test_horario_ocupado_durante_o_preenchimento_nao_gera_duplicidade(): void
    {
        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '21987654321']);
        $this->post($this->url('/agendar/paciente'), ['paciente' => 'novo', 'nome' => 'Maria da Silva']);

        // Outra pessoa marca o mesmo horário antes da confirmação.
        Agendamento::factory()->em('2027-01-05 08:00')->create(['local_id' => $this->local->id]);

        $this->post($this->url('/agendar/confirmar'), ['aceite_privacidade' => '1'])
            ->assertRedirect(route('agendar.horario', ['local' => $this->local->id, 'tipo' => $this->tipo->id, 'data' => '2027-01-05']))
            ->assertSessionHas('aviso');

        $this->assertSame(1, Agendamento::count());
        $this->assertSame(0, Paciente::where('nome', 'Maria da Silva')->count());
    }

    public function test_nao_aceita_horario_fora_da_grade_ou_antes_da_antecedencia(): void
    {
        foreach (['2027-01-05T08:15', '2027-01-05T13:00', '2027-01-04T10:00'] as $inicio) {
            $this->post($this->url('/agendar/telefone'), $this->params($inicio) + ['telefone' => '21987654321'])
                ->assertRedirect()->assertSessionHas('aviso');
        }

        $this->assertNull(session('agendamento.rascunho'));
    }

    public function test_tipo_somente_painel_nao_pode_ser_usado(): void
    {
        $interno = TipoConsulta::factory()->create(['agendamento_online' => false]);

        $this->get($this->url("/agendar/data?local={$this->local->id}&tipo={$interno->id}"))->assertNotFound();
    }

    public function test_local_ou_tipo_de_outro_cliente_retorna_404(): void
    {
        $outro = $this->criarTenant('outra.test');
        $localDoOutro = Local::factory()->create();
        $tipoDoOutro = TipoConsulta::factory()->create();
        $this->usarTenant($this->tenant);

        $this->get($this->url("/agendar/data?local={$localDoOutro->id}&tipo={$this->tipo->id}"))->assertNotFound();
        $this->get($this->url("/agendar/data?local={$this->local->id}&tipo={$tipoDoOutro->id}"))->assertNotFound();
    }

    public function test_paginas_sem_rascunho_voltam_ao_inicio(): void
    {
        $this->get($this->url('/agendar/paciente'))->assertRedirect(route('agendar.inicio'));
        $this->get($this->url('/agendar/revisar'))->assertRedirect(route('agendar.inicio'));
        $this->get($this->url('/agendar/concluido'))->assertRedirect(route('inicio'));
    }

    public function test_sem_horarios_mostra_contato_do_consultorio(): void
    {
        HorarioAtendimento::query()->delete();
        $this->tenant->update(['configuracoes' => ['whatsapp_contato' => '(21) 90000-0000']]);

        $this->get($this->url('/agendar/local'))->assertOk()->assertSee('(21) 90000-0000');
    }

    public function test_pagina_de_privacidade_mostra_termo_com_nome_do_cliente(): void
    {
        $this->get($this->url('/privacidade'))->assertOk()->assertSee($this->tenant->nome)->assertSee('Seus direitos');
    }

    public function test_limite_de_tentativas_no_telefone(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '1']);
        }

        $this->post($this->url('/agendar/telefone'), $this->params() + ['telefone' => '1'])->assertStatus(429);
    }
}

<?php

namespace Tests\Feature\Agenda;

use App\Enums\AcaoAuditoria;
use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Services\Agenda\AgendarConsulta;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkDoPacienteTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Local $local;

    private TipoConsulta $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test', ['configuracoes' => ['cancelamento_limite_horas' => 24]]);
        $this->local = Local::factory()->create();
        $this->tipo = TipoConsulta::factory()->create(['duracao_minutos' => 30]);

        foreach (range(1, 5) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '12:00']);
        }
    }

    /** @return array{0: Agendamento, 1: string} */
    private function agendamento(string $inicioLocal = '2027-01-07 09:00'): array
    {
        $r = app(AgendarConsulta::class)->peloPaciente(
            $this->tipo, $this->local, CarbonImmutable::parse($inicioLocal, 'America/Sao_Paulo'),
            '+5521987654321', null, 'Maria da Silva', true,
        );

        return [$r['agendamento'], $r['token']];
    }

    private function url(string $caminho): string
    {
        return $this->urlDe($this->tenant, $caminho);
    }

    public function test_token_fica_guardado_apenas_como_hash(): void
    {
        [$agendamento, $token] = $this->agendamento();

        $this->assertSame(hash('sha256', $token), $agendamento->fresh()->token_gestao_hash);
        $this->assertStringNotContainsString($token, json_encode($agendamento->fresh()->toArray()));
    }

    public function test_mostra_a_consulta_sem_expor_dados_completos(): void
    {
        [, $token] = $this->agendamento();

        $this->get($this->url("/consulta/{$token}"))
            ->assertOk()
            ->assertSee('Maria S.')
            ->assertDontSee('Maria da Silva')
            ->assertDontSee('98765-4321')
            ->assertSee('Remarcar')
            ->assertSee('Cancelar consulta');
    }

    public function test_token_invalido_retorna_404(): void
    {
        $this->get($this->url('/consulta/'.str_repeat('a', 48)))->assertNotFound();
        $this->get($this->url('/consulta/curto'))->assertNotFound();
    }

    public function test_token_nao_funciona_no_dominio_de_outro_cliente(): void
    {
        [, $token] = $this->agendamento();
        $outro = $this->criarTenant('outra.test', definirComoAtual: false);

        $this->get($this->urlDe($outro, "/consulta/{$token}"))->assertNotFound();
    }

    public function test_cancela_dentro_do_prazo(): void
    {
        [$agendamento, $token] = $this->agendamento();

        $this->get($this->url("/consulta/{$token}/cancelar"))->assertOk()->assertSee('Tem certeza');
        $this->post($this->url("/consulta/{$token}/cancelar"))->assertRedirect(route('consulta.ver', $token));

        $agendamento->refresh();
        $this->assertSame(StatusAgendamento::Cancelado, $agendamento->status);
        $this->assertSame('paciente', $agendamento->cancelado_por);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Cancelou)->exists());

        $this->get($this->url("/consulta/{$token}"))->assertSee('Esta consulta foi cancelada');
    }

    public function test_nao_cancela_fora_do_prazo(): void
    {
        [$agendamento, $token] = $this->agendamento('2027-01-05 09:00'); // 25h depois de "agora"

        $this->travel(2)->hours(); // agora faltam 23h

        $this->get($this->url("/consulta/{$token}"))->assertSee('O prazo para cancelar ou remarcar pela internet já passou');
        $this->post($this->url("/consulta/{$token}/cancelar"))->assertRedirect();

        $this->assertSame(StatusAgendamento::Agendado, $agendamento->fresh()->status);
    }

    public function test_remarca_para_horario_livre(): void
    {
        [$agendamento, $token] = $this->agendamento();

        $this->get($this->url("/consulta/{$token}/remarcar"))->assertOk()->assertSee('Escolha o novo dia');
        $this->get($this->url("/consulta/{$token}/remarcar?data=2027-01-08"))->assertOk()->assertSee('10:30');

        $this->post($this->url("/consulta/{$token}/remarcar"), ['inicio' => '2027-01-08T10:30'])
            ->assertRedirect(route('consulta.ver', $token));

        $agendamento->refresh();
        $this->assertSame('2027-01-08 13:30', $agendamento->inicio->format('Y-m-d H:i')); // UTC
        $this->assertSame('2027-01-08 14:00', $agendamento->fim->format('Y-m-d H:i'));
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Remarcou)->exists());
    }

    public function test_pode_remarcar_para_outro_horario_do_mesmo_dia_e_o_antigo_fica_livre(): void
    {
        [$agendamento, $token] = $this->agendamento('2027-01-07 09:00');

        $this->post($this->url("/consulta/{$token}/remarcar"), ['inicio' => '2027-01-07T09:30'])->assertRedirect(route('consulta.ver', $token));

        $this->assertSame(1, Agendamento::count());
        $this->get($this->url("/consulta/{$token}/remarcar?data=2027-01-07"))->assertSee('09:00');
    }

    public function test_nao_remarca_para_horario_ocupado(): void
    {
        [$agendamento, $token] = $this->agendamento();
        Agendamento::factory()->em('2027-01-08 10:30')->create(['local_id' => $this->local->id]);

        $this->post($this->url("/consulta/{$token}/remarcar"), ['inicio' => '2027-01-08T10:30'])->assertSessionHas('aviso');

        $this->assertSame('2027-01-07 12:00', $agendamento->fresh()->inicio->format('Y-m-d H:i'));
    }

    public function test_link_expira_depois_da_consulta(): void
    {
        [, $token] = $this->agendamento('2027-01-05 09:00');

        $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00', 'America/Sao_Paulo'));

        $this->get($this->url("/consulta/{$token}"))->assertStatus(410)->assertSee('Link expirado');
    }

    public function test_baixa_arquivo_de_calendario(): void
    {
        [, $token] = $this->agendamento('2027-01-07 09:00');

        $resposta = $this->get($this->url("/consulta/{$token}/calendario.ics"))->assertOk();

        $this->assertStringContainsString('text/calendar', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('DTSTART:20270107T120000Z', $resposta->getContent());
        $this->assertStringContainsString('BEGIN:VALARM', $resposta->getContent());
    }

    public function test_paciente_anonimizado_nao_aparece_para_o_mesmo_telefone(): void
    {
        $this->agendamento();
        Paciente::query()->update(['anonimizado_em' => now(), 'nome' => 'Paciente removido', 'telefone' => null]);

        $this->post($this->url('/agendar/telefone'), [
            'local' => $this->local->id, 'tipo' => $this->tipo->id, 'inicio' => '2027-01-05T08:00', 'telefone' => '21987654321',
        ]);

        $this->get($this->url('/agendar/paciente'))->assertOk()->assertSee('Qual é o nome do paciente?')->assertDontSee('Paciente removido');
    }
}

<?php

namespace Tests\Feature\AgendaPessoal;

use App\Models\Agendamento;
use App\Models\Compromisso;
use App\Models\CompromissoSerie;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Models\User;
use App\Services\Agenda\CalculadoraHorarios;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaPessoalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $medica;

    private User $secretaria;

    private Local $local;

    private TipoConsulta $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        // Segunda-feira, 4 de janeiro de 2027, 08:00 (Rio).
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test');
        $this->medica = User::factory()->create();
        $this->secretaria = User::factory()->secretaria()->create();
        $this->local = Local::factory()->create(['nome' => 'Consultório Centro']);
        $this->tipo = TipoConsulta::factory()->create(['nome' => 'Retorno', 'duracao_minutos' => 30]);
        foreach (range(1, 6) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '18:00']);
        }
    }

    private function url(string $caminho = ''): string
    {
        return $this->urlDe($this->tenant, '/painel/'.ltrim($caminho, '/'));
    }

    private function dados(array $extra = []): array
    {
        return array_merge([
            'tipo' => 'plantao', 'lugar' => 'Hospital Icaraí', 'data' => '2027-01-06',
            'hora_inicio' => '07:00', 'hora_fim' => '19:00', 'bloqueia_agenda' => '1',
        ], $extra);
    }

    private function horarios(string $data): array
    {
        return collect(app(CalculadoraHorarios::class)->horariosDoDia($this->tipo, $this->local, CarbonImmutable::parse($data, 'America/Sao_Paulo'), false))
            ->map->format('H:i')->all();
    }

    public function test_plantao_avulso_bloqueia_consultas_naquele_horario(): void
    {
        $this->assertContains('10:00', $this->horarios('2027-01-06'));

        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['hora_inicio' => '09:00', 'hora_fim' => '13:00']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $c = Compromisso::sole();
        $this->assertSame('Hospital Icaraí', $c->titulo); // sem descrição, usa o local
        $livres = $this->horarios('2027-01-06');
        $this->assertNotContains('10:00', $livres);
        $this->assertNotContains('12:30', $livres);
        $this->assertContains('08:30', $livres);
        $this->assertContains('13:00', $livres);
    }

    public function test_plantao_noturno_termina_no_dia_seguinte(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['hora_inicio' => '19:00', 'hora_fim' => '07:00']));

        $c = Compromisso::sole();
        $this->assertSame(12.0, $c->horas());
        $this->assertSame('2027-01-07 07:00', $c->fim->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        $this->assertContains('08:00', $this->horarios('2027-01-07')); // termina às 7h: 8h está livre
    }

    public function test_compromisso_que_nao_bloqueia_deixa_horarios_livres(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['tipo' => 'compromisso', 'bloqueia_agenda' => '0', 'hora_inicio' => '09:00', 'hora_fim' => '10:00']));

        $this->assertFalse(Compromisso::sole()->bloqueia_agenda);
        $this->assertContains('09:00', $this->horarios('2027-01-06'));
    }

    public function test_repeticao_semanal_gera_os_proximos_meses_e_a_tarefa_nao_duplica(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados([
            'data' => '2027-01-04', 'repetir' => '1', 'dias_semana' => ['6'], 'hora_inicio' => '07:00', 'hora_fim' => '07:00',
        ]))->assertSessionHasNoErrors();

        $serie = CompromissoSerie::sole();
        $datas = Compromisso::orderBy('inicio')->get()->map(fn ($c) => $c->inicio->setTimezone('America/Sao_Paulo')->format('Y-m-d'));
        $this->assertSame('2027-01-09', $datas->first()); // primeiro sábado
        $this->assertTrue($datas->every(fn ($d) => CarbonImmutable::parse($d)->isSaturday()));
        $this->assertGreaterThanOrEqual(25, $datas->count()); // ~6 meses
        $this->assertSame(24.0, Compromisso::first()->horas());

        $antes = Compromisso::count();
        $this->artisan('agenda:estender-repeticoes')->assertSuccessful();
        $this->assertSame($antes, Compromisso::count());

        // Um mês depois, a tarefa completa o horizonte.
        $this->travel(31)->days();
        $this->artisan('agenda:estender-repeticoes')->assertSuccessful();
        $this->assertGreaterThan($antes, Compromisso::count());
        $this->assertSame(1, $serie->compromissos()->whereDate('data_original', '2027-01-09')->count());
    }

    public function test_repeticao_a_cada_duas_semanas(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados([
            'data' => '2027-01-04', 'repetir' => '1', 'dias_semana' => ['3'], 'intervalo_semanas' => '2', 'data_fim' => '2027-02-28',
        ]))->assertSessionHasNoErrors();

        $datas = Compromisso::orderBy('inicio')->get()->map(fn ($c) => $c->inicio->setTimezone('America/Sao_Paulo')->format('d/m'))->all();
        $this->assertSame(['06/01', '20/01', '03/02', '17/02'], $datas);
    }

    public function test_repetir_sem_dias_da_semana_e_recusado(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['repetir' => '1']))
            ->assertSessionHasErrors('dias_semana');
        $this->assertSame(0, Compromisso::count());
    }

    public function test_repassar_para_colega_libera_o_horario_e_desfazer_bloqueia_de_novo(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['hora_inicio' => '09:00', 'hora_fim' => '13:00']));
        $c = Compromisso::sole();

        $this->actingAs($this->medica)->post($this->url("agenda-pessoal/{$c->id}/repassar"), ['colega' => 'Dr. Paulo', 'contato' => '21 99999-0000'])
            ->assertRedirect();
        $this->assertSame('Dr. Paulo', $c->refresh()->repassado_para);
        $this->assertContains('10:00', $this->horarios('2027-01-06'));

        $this->actingAs($this->medica)->delete($this->url("agenda-pessoal/{$c->id}/repassar"))->assertRedirect();
        $this->assertNull($c->refresh()->repassado_para);
        $this->assertNotContains('10:00', $this->horarios('2027-01-06'));
    }

    public function test_alterar_um_dia_da_repeticao_e_depois_a_repeticao_preserva_o_dia_alterado(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados([
            'data' => '2027-01-04', 'repetir' => '1', 'dias_semana' => ['3'], 'data_fim' => '2027-01-31',
        ]));
        $serie = CompromissoSerie::sole();
        [$primeiro, $segundo] = Compromisso::orderBy('inicio')->take(2)->get()->all();

        // Só o dia 13 muda de horário; o dia 20 é repassado.
        $this->actingAs($this->medica)->put($this->url("agenda-pessoal/{$primeiro->id}"), $this->dados(['data' => '2027-01-06', 'hora_inicio' => '08:00', 'hora_fim' => '14:00']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->medica)->post($this->url("agenda-pessoal/{$segundo->id}/repassar"), ['colega' => 'Dra. Ana']);

        // A repetição passa a ser das 13h às 19h.
        $this->actingAs($this->medica)->put($this->url("agenda-pessoal/repeticoes/{$serie->id}"), $this->dados([
            'dias_semana' => ['3'], 'intervalo_semanas' => '1', 'data_fim' => '2027-01-31', 'hora_inicio' => '13:00', 'hora_fim' => '19:00',
        ]))->assertSessionHasNoErrors();

        $porDia = Compromisso::ativos()->orderBy('inicio')->get()->mapWithKeys(fn ($c) => [
            $c->inicio->setTimezone('America/Sao_Paulo')->format('d/m') => $c->inicio->setTimezone('America/Sao_Paulo')->format('H:i'),
        ])->all();
        $this->assertSame(['06/01' => '08:00', '13/01' => '07:00', '20/01' => '13:00', '27/01' => '13:00'], $porDia);
        $this->assertSame('Dra. Ana', $segundo->refresh()->repassado_para);
    }

    public function test_remover_um_dia_da_repeticao_nao_volta_e_encerrar_tira_os_proximos(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados([
            'data' => '2027-01-04', 'repetir' => '1', 'dias_semana' => ['3'],
        ]));
        $serie = CompromissoSerie::sole();
        $primeiro = Compromisso::orderBy('inicio')->first();

        $this->actingAs($this->medica)->delete($this->url("agenda-pessoal/{$primeiro->id}"))->assertRedirect();
        $this->artisan('agenda:estender-repeticoes');
        $this->assertNotNull($primeiro->refresh()->cancelado_em);
        $this->assertSame(0, Compromisso::ativos()->whereDate('data_original', '2027-01-06')->count());

        $this->actingAs($this->medica)->post($this->url("agenda-pessoal/repeticoes/{$serie->id}/encerrar"), ['a_partir_de' => '2027-02-01'])->assertRedirect();
        $this->artisan('agenda:estender-repeticoes');
        $this->assertSame(3, Compromisso::ativos()->count()); // 13, 20 e 27 de janeiro
        $this->assertSame('2027-01-31', $serie->refresh()->data_fim->format('Y-m-d'));
    }

    public function test_avisa_consultas_ja_marcadas_no_horario_sem_cancelar(): void
    {
        $a = Agendamento::factory()->em('2027-01-06 10:00')->create([
            'tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id,
            'paciente_id' => Paciente::factory()->create(['nome' => 'Maria da Silva'])->id,
        ]);

        $resposta = $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados());
        $resposta->assertSessionHas('conflitos', fn ($lista) => $lista[0]['paciente'] === 'Maria da Silva');
        $this->followRedirects($resposta)->assertSee('há 1 consulta marcada')->assertSee('Maria da Silva');
        $this->assertSame('agendado', $a->refresh()->status->value);
    }

    public function test_painel_recusa_consulta_no_plantao_e_explica_o_motivo(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['hora_inicio' => '09:00', 'hora_fim' => '13:00']));

        $this->actingAs($this->secretaria)->post($this->url('agendamentos'), [
            'telefone' => '(21) 98765-4321', 'nome' => 'João', 'tipo_consulta_id' => $this->tipo->id,
            'local_id' => $this->local->id, 'data' => '2027-01-06', 'hora' => '10:00',
        ])->assertSessionHasErrors(['hora' => 'Este horário não está livre: a médica tem plantão das 09:00 às 13:00. Para marcar mesmo assim, marque “Encaixar mesmo assim” e salve de novo.']);
    }

    public function test_secretaria_ve_so_indisponivel_e_nao_acessa_a_agenda_pessoal(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['lugar' => 'Hospital Icaraí', 'data' => '2027-01-04', 'hora_inicio' => '13:00', 'hora_fim' => '19:00']));
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['tipo' => 'compromisso', 'lugar' => 'Dentista', 'data' => '2027-01-04', 'bloqueia_agenda' => '0', 'hora_inicio' => '08:00', 'hora_fim' => '09:00']));

        $this->actingAs($this->medica)->get($this->url('?data=2027-01-04'))->assertOk()->assertSee('Hospital Icaraí')->assertSee('Dentista');

        $this->actingAs($this->secretaria)->get($this->url('?data=2027-01-04'))->assertOk()
            ->assertSee('Médica indisponível')->assertDontSee('Hospital Icaraí')->assertDontSee('Dentista');
        $this->actingAs($this->secretaria)->get($this->url('agenda-pessoal'))->assertForbidden();
        $this->actingAs($this->secretaria)->get($this->url('agenda-pessoal/'.Compromisso::first()->id))->assertForbidden();
    }

    public function test_aparece_na_semana_no_mes_e_no_resumo_de_plantoes(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['cobrindo_colega' => 'Dr. Paulo']));
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['data' => '2027-01-08', 'lugar' => 'UPA Centro']));
        $upa = Compromisso::where('titulo', 'UPA Centro')->first();
        $this->actingAs($this->medica)->post($this->url("agenda-pessoal/{$upa->id}/repassar"), ['colega' => 'Dra. Ana']);

        $this->actingAs($this->medica)->get($this->url('?visao=semana&data=2027-01-06'))->assertOk()->assertSee('Hospital Icaraí');
        $this->actingAs($this->medica)->get($this->url('?visao=mes&data=2027-01-06'))->assertOk()->assertSee('Hospital Icaraí');

        $pagina = $this->actingAs($this->medica)->get($this->url('agenda-pessoal?mes=2027-01'))->assertOk();
        $resumo = $pagina->viewData('resumo');
        $this->assertSame(['plantoes' => 1, 'horas' => 12.0, 'repassados' => 1, 'cobrindo' => 1], $resumo);
        $pagina->assertSee('Repassado: Dra. Ana')->assertSee('Cobrindo: Dr. Paulo');
    }

    public function test_uma_medica_nao_ve_os_compromissos_de_outro_usuario_nem_de_outro_cliente(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados());
        $c = Compromisso::sole();

        $outraMedica = User::factory()->create();
        $this->actingAs($outraMedica)->get($this->url("agenda-pessoal/{$c->id}"))->assertNotFound();

        $outro = $this->criarTenant('outra.test');
        $medicaOutra = User::factory()->create();
        $this->actingAs($medicaOutra)->get($this->urlDe($outro, "/painel/agenda-pessoal/{$c->id}"))->assertNotFound();
        $this->assertSame(0, Compromisso::count()); // no outro cliente, nada aparece
    }

    public function test_link_do_calendario_no_celular(): void
    {
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal'), $this->dados(['lugar' => 'Hospital Icaraí']));
        Agendamento::factory()->em('2027-01-07 10:00')->create([
            'tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id,
            'paciente_id' => Paciente::factory()->create(['nome' => 'Maria da Silva', 'telefone' => '+5521987654321'])->id,
        ]);

        $this->actingAs($this->medica)->post($this->url('agenda-pessoal/celular'))->assertRedirect();
        $token = $this->medica->refresh()->token_calendario_cifrado;
        $this->assertSame(48, strlen($token));
        $this->actingAs($this->medica)->get($this->url('agenda-pessoal/celular'))->assertSee('/calendario/'.$token.'.ics');

        $ics = $this->get($this->urlDe($this->tenant, "/calendario/{$token}.ics"))->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('SUMMARY:Hospital Icaraí', $ics);
        $this->assertStringContainsString('SUMMARY:Consulta: Retorno', $ics);
        $this->assertStringNotContainsString('Maria', $ics);       // LGPD: sem nome
        $this->assertStringNotContainsString('98765', $ics);       // nem telefone

        // Em outro cliente o link não funciona; link novo invalida o antigo.
        $outro = $this->criarTenant('outra.test', definirComoAtual: false);
        $this->get($this->urlDe($outro, "/calendario/{$token}.ics"))->assertNotFound();
        $this->usarTenant($this->tenant);
        $this->actingAs($this->medica)->post($this->url('agenda-pessoal/celular'));
        $this->get($this->urlDe($this->tenant, "/calendario/{$token}.ics"))->assertNotFound();
    }
}

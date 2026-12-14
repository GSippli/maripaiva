<?php

namespace Tests\Feature\Agenda;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Services\Agenda\CalculadoraHorarios;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Referência: "hoje" é segunda-feira, 04/01/2027, 08:00 em São Paulo.
 * Os testes usam a terça seguinte (05/01) e a segunda (11/01).
 */
class CalculadoraHorariosTest extends TestCase
{
    use RefreshDatabase;

    private const FUSO = 'America/Sao_Paulo';

    private Tenant $tenant;

    private Local $local;

    private TipoConsulta $consulta30;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', self::FUSO));

        $this->tenant = $this->criarTenant(atributos: ['configuracoes' => [
            'antecedencia_minima_horas' => 12,
            'dias_maximos_futuro' => 60,
            'intervalo_horarios_minutos' => 30,
        ]]);

        $this->local = Local::factory()->create();
        $this->consulta30 = TipoConsulta::factory()->create(['duracao_minutos' => 30]);

        // Terça (2) das 09:00 às 11:00 e segunda (1) das 14:00 às 16:00.
        HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => 2, 'inicio' => '09:00', 'fim' => '11:00']);
        HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => 1, 'inicio' => '14:00', 'fim' => '16:00']);
    }

    private function calc(): CalculadoraHorarios
    {
        return app(CalculadoraHorarios::class);
    }

    private function dia(string $data): CarbonImmutable
    {
        return CarbonImmutable::parse($data, self::FUSO);
    }

    /** @return list<string> */
    private function horas(string $data, ?TipoConsulta $tipo = null, bool $paciente = true, ?Local $local = null): array
    {
        return array_map(
            fn (CarbonImmutable $h) => $h->format('H:i'),
            $this->calc()->horariosDoDia($tipo ?? $this->consulta30, $local ?? $this->local, $this->dia($data), $paciente),
        );
    }

    public function test_gera_horarios_dentro_da_faixa_de_atendimento(): void
    {
        $this->assertSame(['09:00', '09:30', '10:00', '10:30'], $this->horas('2027-01-05'));
    }

    public function test_horario_retornado_esta_no_fuso_do_cliente(): void
    {
        $primeiro = $this->calc()->horariosDoDia($this->consulta30, $this->local, $this->dia('2027-01-05'))[0];

        $this->assertSame(self::FUSO, $primeiro->getTimezone()->getName());
        $this->assertSame('2027-01-05 12:00', $primeiro->utc()->format('Y-m-d H:i')); // 09:00 em SP = 12:00 UTC
    }

    public function test_dia_sem_atendimento_nao_tem_horarios(): void
    {
        $this->assertSame([], $this->horas('2027-01-06')); // quarta
    }

    public function test_consulta_longa_precisa_caber_inteira_na_faixa(): void
    {
        $consulta60 = TipoConsulta::factory()->create(['duracao_minutos' => 60]);

        $this->assertSame(['09:00', '09:30', '10:00'], $this->horas('2027-01-05', $consulta60));
    }

    public function test_intervalo_entre_horarios_e_configuravel(): void
    {
        $this->tenant->update(['configuracoes' => ['intervalo_horarios_minutos' => 60]]);

        $this->assertSame(['09:00', '10:00'], $this->horas('2027-01-05'));
    }

    public function test_agendamento_existente_ocupa_o_horario(): void
    {
        Agendamento::factory()->em('2027-01-05 09:30', 30)->create(['local_id' => $this->local->id]);

        $this->assertSame(['09:00', '10:00', '10:30'], $this->horas('2027-01-05'));
    }

    public function test_agendamento_longo_bloqueia_horarios_que_se_sobrepoem(): void
    {
        $consulta60 = TipoConsulta::factory()->create(['duracao_minutos' => 60]);
        Agendamento::factory()->em('2027-01-05 10:00', 30)->create(['local_id' => $this->local->id]);

        // 09:30–10:30 e 10:00–11:00 se sobrepõem ao 10:00–10:30.
        $this->assertSame(['09:00'], $this->horas('2027-01-05', $consulta60));
    }

    public function test_agendamento_cancelado_libera_o_horario(): void
    {
        Agendamento::factory()->em('2027-01-05 09:30', 30)->create([
            'local_id' => $this->local->id,
            'status' => StatusAgendamento::Cancelado,
        ]);

        $this->assertContains('09:30', $this->horas('2027-01-05'));
    }

    public function test_agendamento_em_outro_local_tambem_ocupa_o_horario(): void
    {
        // O médico não pode estar em dois lugares ao mesmo tempo.
        $outroLocal = Local::factory()->create();
        HorarioAtendimento::factory()->create(['local_id' => $outroLocal->id, 'dia_semana' => 2, 'inicio' => '09:00', 'fim' => '11:00']);
        Agendamento::factory()->em('2027-01-05 09:00', 30)->create(['local_id' => $outroLocal->id]);

        $this->assertNotContains('09:00', $this->horas('2027-01-05'));
    }

    public function test_bloqueio_do_local_remove_horarios(): void
    {
        Bloqueio::factory()->create([
            'local_id' => $this->local->id,
            'inicio' => CarbonImmutable::parse('2027-01-05 09:00', self::FUSO)->utc(),
            'fim' => CarbonImmutable::parse('2027-01-05 10:00', self::FUSO)->utc(),
        ]);

        $this->assertSame(['10:00', '10:30'], $this->horas('2027-01-05'));
    }

    public function test_bloqueio_sem_local_vale_para_todos(): void
    {
        Bloqueio::factory()->create([
            'local_id' => null,
            'inicio' => CarbonImmutable::parse('2027-01-05 00:00', self::FUSO)->utc(),
            'fim' => CarbonImmutable::parse('2027-01-06 00:00', self::FUSO)->utc(),
        ]);

        $this->assertSame([], $this->horas('2027-01-05'));
    }

    public function test_bloqueio_de_outro_local_nao_afeta(): void
    {
        $outro = Local::factory()->create();
        Bloqueio::factory()->create([
            'local_id' => $outro->id,
            'inicio' => CarbonImmutable::parse('2027-01-05 00:00', self::FUSO)->utc(),
            'fim' => CarbonImmutable::parse('2027-01-06 00:00', self::FUSO)->utc(),
        ]);

        $this->assertCount(4, $this->horas('2027-01-05'));
    }

    public function test_paciente_respeita_antecedencia_minima(): void
    {
        // Agora: segunda 04/01 08:00. Com 12h de antecedência, só a partir de 20:00.
        // Segunda tem atendimento 14:00–16:00: nada disponível hoje para o paciente.
        $this->assertSame([], $this->horas('2027-01-04'));

        // Na segunda às 22:00, a antecedência corta até terça 10:00: somem 09:00 e 09:30.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 22:00', self::FUSO));
        $this->assertSame(['10:00', '10:30'], $this->horas('2027-01-05'));
    }

    public function test_painel_nao_aplica_antecedencia_minima(): void
    {
        $this->assertSame(['14:00', '14:30', '15:00', '15:30'], $this->horas('2027-01-04', paciente: false));
    }

    public function test_paciente_nao_marca_alem_do_limite_de_dias(): void
    {
        $this->tenant->update(['configuracoes' => ['dias_maximos_futuro' => 7]]);

        $this->assertNotEmpty($this->horas('2027-01-11'));        // 7 dias depois: ok
        $this->assertSame([], $this->horas('2027-01-12'));        // terça, 8 dias depois: fora
        $this->assertNotEmpty($this->horas('2027-01-12', paciente: false)); // painel pode
    }

    public function test_tipo_so_pelo_painel_nao_aparece_para_paciente(): void
    {
        $interno = TipoConsulta::factory()->create(['agendamento_online' => false]);

        $this->assertSame([], $this->horas('2027-01-05', $interno));
        $this->assertNotEmpty($this->horas('2027-01-05', $interno, paciente: false));
    }

    public function test_tipo_vinculado_a_outro_local_nao_e_oferecido_aqui(): void
    {
        $outro = Local::factory()->create();
        $tipo = TipoConsulta::factory()->create();
        $tipo->locais()->attach($outro);

        $this->assertSame([], $this->horas('2027-01-05', $tipo));
    }

    public function test_tipo_ou_local_inativo_nao_tem_horarios(): void
    {
        $inativo = TipoConsulta::factory()->create(['ativo' => false]);
        $this->assertSame([], $this->horas('2027-01-05', $inativo));

        $this->local->update(['ativo' => false]);
        $this->assertSame([], $this->horas('2027-01-05'));
    }

    public function test_disponibilidade_lista_apenas_dias_com_vaga(): void
    {
        $dias = array_keys($this->calc()->disponibilidade(
            $this->consulta30, $this->local, $this->dia('2027-01-04'), $this->dia('2027-01-12'),
        ));

        $this->assertSame(['2027-01-05', '2027-01-11', '2027-01-12'], $dias);
    }

    public function test_esta_livre_confere_horario_exato(): void
    {
        $this->assertTrue($this->calc()->estaLivre($this->consulta30, $this->local, CarbonImmutable::parse('2027-01-05 09:30', self::FUSO)));
        $this->assertFalse($this->calc()->estaLivre($this->consulta30, $this->local, CarbonImmutable::parse('2027-01-05 09:15', self::FUSO)));
        $this->assertFalse($this->calc()->estaLivre($this->consulta30, $this->local, CarbonImmutable::parse('2027-01-05 08:00', self::FUSO)));

        // Mesmo instante informado em UTC.
        $this->assertTrue($this->calc()->estaLivre($this->consulta30, $this->local, CarbonImmutable::parse('2027-01-05 12:30', 'UTC')));
    }

    public function test_remarcacao_ignora_o_proprio_agendamento(): void
    {
        $agendamento = Agendamento::factory()->em('2027-01-05 09:00', 30)->create(['local_id' => $this->local->id]);

        $this->assertNotContains('09:00', $this->horas('2027-01-05'));
        $this->assertContains('09:00', array_map(
            fn ($h) => $h->format('H:i'),
            $this->calc()->horariosDoDia($this->consulta30, $this->local, $this->dia('2027-01-05'), ignorarAgendamentoId: $agendamento->id),
        ));
    }

    public function test_agendamentos_de_outro_cliente_nao_ocupam_horario(): void
    {
        // Outro cliente com agendamento no mesmo horário (UTC idêntico).
        $this->criarTenant('outro.test');
        Agendamento::factory()->em('2027-01-05 09:00', 30)->create();

        $this->usarTenant($this->tenant);

        $this->assertContains('09:00', $this->horas('2027-01-05'));
    }

    public function test_conflitos_lista_agendamentos_e_bloqueios(): void
    {
        Agendamento::factory()->em('2027-01-05 09:00', 30)->create(['local_id' => $this->local->id]);
        Bloqueio::factory()->create([
            'local_id' => null,
            'inicio' => CarbonImmutable::parse('2027-01-05 09:15', self::FUSO)->utc(),
            'fim' => CarbonImmutable::parse('2027-01-05 09:45', self::FUSO)->utc(),
        ]);

        $c = $this->calc()->conflitos($this->local, CarbonImmutable::parse('2027-01-05 09:10', self::FUSO), CarbonImmutable::parse('2027-01-05 09:40', self::FUSO));

        $this->assertCount(1, $c['agendamentos']);
        $this->assertCount(1, $c['bloqueios']);
    }
}

<?php

namespace Tests\Feature\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Clientes\MariannaPaivaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfiguracoesAgendaTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $medico;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->criarTenant('clinica.test');
        $this->medico = User::factory()->create();
    }

    private function url(string $caminho): string
    {
        return $this->urlDe($this->tenant, '/painel/configuracoes/'.ltrim($caminho, '/'));
    }

    public function test_secretaria_nao_acessa_configuracoes(): void
    {
        $secretaria = User::factory()->secretaria()->create();

        foreach (['', 'locais', 'tipos', 'bloqueios', 'regras'] as $caminho) {
            $this->actingAs($secretaria)->get($this->url($caminho))->assertForbidden();
        }
    }

    public function test_telas_de_configuracao_abrem_para_o_medico(): void
    {
        $local = Local::factory()->create();
        $tipo = TipoConsulta::factory()->create();

        foreach (['', 'locais', 'locais/novo', "locais/{$local->id}/editar", "locais/{$local->id}/horarios",
            'tipos', 'tipos/novo', "tipos/{$tipo->id}/editar", 'bloqueios', 'regras'] as $caminho) {
            $this->actingAs($this->medico)->get($this->url($caminho))->assertOk();
        }
    }

    public function test_cria_local_e_registra_auditoria(): void
    {
        $this->actingAs($this->medico)->post($this->url('locais'), [
            'nome' => 'Consultório Centro',
            'cidade' => 'Niterói',
            'ativo' => '1',
        ])->assertRedirect();

        $local = Local::where('nome', 'Consultório Centro')->firstOrFail();
        $this->assertTrue($local->ativo);
        $this->assertTrue(RegistroAuditoria::where('acao', AcaoAuditoria::Criou)->where('descricao', 'Local: Consultório Centro')->exists());
    }

    public function test_nao_acessa_local_de_outro_cliente(): void
    {
        $outro = $this->criarTenant('outra.test');
        $localDoOutro = Local::factory()->create();
        $this->usarTenant($this->tenant);

        $this->actingAs($this->medico)->get($this->url("locais/{$localDoOutro->id}/editar"))->assertNotFound();
        $this->actingAs($this->medico)->delete($this->url("locais/{$localDoOutro->id}"))->assertNotFound();

        $this->usarTenant($outro);
        $this->assertNotNull(Local::find($localDoOutro->id));
    }

    public function test_local_com_historico_e_desativado_em_vez_de_excluido(): void
    {
        $local = Local::factory()->create();
        Agendamento::factory()->create(['local_id' => $local->id]);

        $this->actingAs($this->medico)->delete($this->url("locais/{$local->id}"))->assertRedirect();

        $this->assertFalse($local->fresh()->ativo);
    }

    public function test_cria_tipo_vinculado_a_local(): void
    {
        $local = Local::factory()->create();

        $this->actingAs($this->medico)->post($this->url('tipos'), [
            'nome' => 'Retorno',
            'duracao_minutos' => 30,
            'locais' => [$local->id],
            'ativo' => '1',
            'agendamento_online' => '1',
        ])->assertRedirect();

        $tipo = TipoConsulta::with('locais')->where('nome', 'Retorno')->firstOrFail();
        $this->assertSame([$local->id], $tipo->locais->pluck('id')->all());
        $this->assertTrue($tipo->agendamento_online);
    }

    public function test_tipo_nao_pode_ser_vinculado_a_local_de_outro_cliente(): void
    {
        $this->criarTenant('outra.test');
        $localDoOutro = Local::factory()->create();
        $this->usarTenant($this->tenant);

        $this->actingAs($this->medico)->post($this->url('tipos'), [
            'nome' => 'Retorno', 'duracao_minutos' => 30, 'locais' => [$localDoOutro->id],
        ])->assertSessionHasErrors('locais.0');
    }

    public function test_salva_grade_de_horarios_e_audita(): void
    {
        $local = Local::factory()->create();

        $this->actingAs($this->medico)->put($this->url("locais/{$local->id}/horarios"), [
            'faixas' => [
                ['dia_semana' => 1, 'inicio' => '08:00', 'fim' => '12:00'],
                ['dia_semana' => 1, 'inicio' => '14:00', 'fim' => '18:00'],
                ['dia_semana' => 3, 'inicio' => '09:00', 'fim' => '13:00'],
            ],
        ])->assertRedirect();

        $this->assertSame(3, HorarioAtendimento::where('local_id', $local->id)->count());
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Horários de atendimento: '.$local->nome)->exists());

        // Salvar de novo substitui a grade (não acumula).
        $this->actingAs($this->medico)->put($this->url("locais/{$local->id}/horarios"), [
            'faixas' => [['dia_semana' => 2, 'inicio' => '08:00', 'fim' => '10:00']],
        ]);

        $this->assertSame(1, HorarioAtendimento::where('local_id', $local->id)->count());
    }

    public function test_recusa_faixas_sobrepostas_ou_invertidas(): void
    {
        $local = Local::factory()->create();

        $this->actingAs($this->medico)->put($this->url("locais/{$local->id}/horarios"), [
            'faixas' => [
                ['dia_semana' => 1, 'inicio' => '08:00', 'fim' => '12:00'],
                ['dia_semana' => 1, 'inicio' => '11:00', 'fim' => '13:00'],
            ],
        ])->assertSessionHasErrors('faixas');

        $this->actingAs($this->medico)->put($this->url("locais/{$local->id}/horarios"), [
            'faixas' => [['dia_semana' => 1, 'inicio' => '12:00', 'fim' => '08:00']],
        ])->assertSessionHasErrors('faixas.0.fim');

        $this->assertSame(0, HorarioAtendimento::count());
    }

    public function test_bloqueio_de_dia_inteiro_no_fuso_do_cliente(): void
    {
        $this->actingAs($this->medico)->post($this->url('bloqueios'), [
            'data_inicio' => '2027-02-15',
            'data_fim' => '2027-02-16',
            'motivo' => 'Carnaval',
        ])->assertRedirect();

        $bloqueio = Bloqueio::firstOrFail();

        // 15/02 00:00 até 17/02 00:00 em São Paulo (UTC-3).
        $this->assertSame('2027-02-15 03:00', $bloqueio->inicio->format('Y-m-d H:i'));
        $this->assertSame('2027-02-17 03:00', $bloqueio->fim->format('Y-m-d H:i'));
        $this->assertNull($bloqueio->local_id);
    }

    public function test_bloqueio_avisa_sobre_consultas_ja_marcadas(): void
    {
        Agendamento::factory()->em('2027-02-15 10:00')->create();

        $this->actingAs($this->medico)->post($this->url('bloqueios'), [
            'data_inicio' => '2027-02-15', 'data_fim' => '2027-02-15',
        ])->assertSessionHas('status', fn ($s) => str_contains($s, 'há 1 consulta(s) marcada(s)'));

        // A consulta não foi cancelada.
        $this->assertSame('agendado', Agendamento::first()->status->value);
    }

    public function test_bloqueio_com_fim_antes_do_inicio_e_recusado(): void
    {
        $this->actingAs($this->medico)->post($this->url('bloqueios'), [
            'data_inicio' => '2027-02-15', 'hora_inicio' => '14:00',
            'data_fim' => '2027-02-15', 'hora_fim' => '10:00',
        ])->assertSessionHasErrors('hora_fim');

        $this->assertSame(0, Bloqueio::count());
    }

    public function test_salva_regras_e_textos(): void
    {
        $this->actingAs($this->medico)->put($this->url('regras'), [
            'antecedencia_minima_horas' => 24,
            'dias_maximos_futuro' => 30,
            'cancelamento_limite_horas' => 48,
            'intervalo_horarios_minutos' => 15,
            'texto_boas_vindas' => 'Olá! Escolha o melhor horário.',
            'whatsapp_contato' => '(21) 99999-0000',
        ])->assertRedirect();

        $tenant = $this->tenant->fresh();
        $this->assertSame(24, $tenant->configuracao('antecedencia_minima_horas'));
        $this->assertSame('Olá! Escolha o melhor horário.', $tenant->configuracao('texto_boas_vindas'));
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Regras de agendamento e textos')->exists());
    }

    public function test_regras_recusa_valores_fora_do_permitido(): void
    {
        $this->actingAs($this->medico)->put($this->url('regras'), [
            'antecedencia_minima_horas' => -1,
            'dias_maximos_futuro' => 0,
            'cancelamento_limite_horas' => 24,
            'intervalo_horarios_minutos' => 7,
        ])->assertSessionHasErrors(['antecedencia_minima_horas', 'dias_maximos_futuro', 'intervalo_horarios_minutos']);
    }

    public function test_seeder_da_cliente_cria_locais_e_tipos_sem_duplicar(): void
    {
        $this->seed(MariannaPaivaSeeder::class);
        $this->seed(MariannaPaivaSeeder::class);

        $this->usarTenant(Tenant::where('slug', 'marianna-paiva')->first());

        $this->assertSame(2, Local::count());
        $this->assertSame(['Primeira consulta', 'Retorno'], TipoConsulta::orderBy('ordem')->pluck('nome')->all());
        $this->assertSame(0, HorarioAtendimento::count()); // horários reais: a médica define no painel
    }

    public function test_bloqueio_usa_fuso_do_cliente_e_nao_do_servidor(): void
    {
        $this->tenant->update(['fuso_horario' => 'America/Manaus']); // UTC-4

        $this->actingAs($this->medico)->post($this->url('bloqueios'), [
            'data_inicio' => '2027-02-15', 'hora_inicio' => '08:00',
            'data_fim' => '2027-02-15', 'hora_fim' => '10:00',
        ]);

        $this->assertTrue(Bloqueio::first()->inicio->equalTo(CarbonImmutable::parse('2027-02-15 12:00', 'UTC')));
    }
}

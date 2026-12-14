<?php

namespace Tests\Feature\Auditoria;

use App\Agendador\Periodicidade;
use App\Enums\AcaoAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Auditoria;
use App\Tenancy\TenantScope;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_acao_sem_expor_senha(): void
    {
        $this->criarTenant();
        $usuario = User::factory()->create();

        $registro = app(Auditoria::class)->registrar(
            AcaoAuditoria::Alterou,
            $usuario,
            'Teste',
            ['antes' => ['password' => 'segredo'], 'depois' => ['name' => 'Novo']],
        );

        $this->assertSame('[oculto]', $registro->dados['antes']['password']);
        $this->assertSame($usuario->id, $registro->auditavel_id);
    }

    public function test_registro_de_auditoria_nao_pode_ser_alterado(): void
    {
        $this->criarTenant();
        $registro = app(Auditoria::class)->registrar(AcaoAuditoria::Visualizou, descricao: 'x');

        $this->expectException(\LogicException::class);
        $registro->update(['descricao' => 'adulterado']);
    }

    public function test_auditoria_e_isolada_por_cliente(): void
    {
        $this->criarTenant('a.test');
        app(Auditoria::class)->registrar(AcaoAuditoria::Visualizou, descricao: 'de A');

        $this->criarTenant('b.test');

        $this->assertSame(0, RegistroAuditoria::count());
    }

    public function test_limpeza_apaga_somente_registros_mais_antigos_que_o_prazo(): void
    {
        $this->criarTenant();
        $auditoria = app(Auditoria::class);

        $this->travelTo(now()->subDays(731));
        $auditoria->registrar(AcaoAuditoria::Visualizou, descricao: 'antigo');
        $this->travelBack();

        $this->travelTo(now()->subDays(700));
        $auditoria->registrar(AcaoAuditoria::Visualizou, descricao: 'recente');
        $this->travelBack();

        $this->artisan('auditoria:limpar')->assertSuccessful();

        $restantes = RegistroAuditoria::withoutGlobalScope(TenantScope::class)->pluck('descricao')->all();
        $this->assertSame(['recente'], $restantes);
    }

    public function test_prazo_de_guarda_e_configuravel(): void
    {
        $this->criarTenant();
        config(['tenancy.auditoria_retencao_dias' => 30]);

        $this->travelTo(now()->subDays(31));
        app(Auditoria::class)->registrar(AcaoAuditoria::Visualizou, descricao: 'antigo');
        $this->travelBack();

        $this->artisan('auditoria:limpar');

        $this->assertSame(0, RegistroAuditoria::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_limpeza_esta_no_agendador(): void
    {
        $comandos = collect(app(Schedule::class)->events())->map->command->implode(' ');

        $this->assertStringContainsString('auditoria:limpar', $comandos);
    }

    public function test_periodicidade_independe_da_frequencia_do_cron(): void
    {
        // Primeira execução do agendador: roda.
        $this->assertTrue(Periodicidade::deveRodar('tarefa-x', minutos: 60));

        // Cron roda de novo 5 e 15 minutos depois: não repete.
        $this->travel(5)->minutes();
        $this->assertFalse(Periodicidade::deveRodar('tarefa-x', minutos: 60));
        $this->travel(15)->minutes();
        $this->assertFalse(Periodicidade::deveRodar('tarefa-x', minutos: 60));

        // Passado o intervalo, em qualquer minuto "quebrado", roda de novo.
        $this->travel(43)->minutes();
        $this->assertTrue(Periodicidade::deveRodar('tarefa-x', minutos: 60));
    }
}

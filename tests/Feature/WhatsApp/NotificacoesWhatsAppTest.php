<?php

namespace Tests\Feature\WhatsApp;

use App\Enums\StatusAgendamento;
use App\Enums\StatusNotificacao;
use App\Enums\TipoNotificacao;
use App\Jobs\EnviarNotificacao;
use App\Models\AceitePrivacidade;
use App\Models\Agendamento;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Notificacao;
use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\TermoPrivacidade;
use App\Models\TipoConsulta;
use App\Models\User;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Agenda\GerenciarAgendamento;
use App\Services\Notificacoes\NotificadorAgendamento;
use App\Services\WhatsApp\CanalWhatsApp;
use App\Services\WhatsApp\FalhaNoEnvio;
use App\Services\WhatsApp\LogWhatsApp;
use App\Services\WhatsApp\MensagemModelo;
use App\Services\WhatsApp\MetaCloudWhatsApp;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Canal de teste: guarda as mensagens em memória. */
class CanalFalso implements CanalWhatsApp
{
    /** @var list<MensagemModelo> */
    public array $enviadas = [];

    public function enviarModelo(MensagemModelo $mensagem): string
    {
        $this->enviadas[] = $mensagem;

        return 'wamid.teste'.count($this->enviadas);
    }

    public function simulado(): bool
    {
        return false;
    }
}

class NotificacoesWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Local $local;

    private TipoConsulta $tipo;

    private CanalFalso $canal;

    protected function setUp(): void
    {
        parent::setUp();
        // Segunda, 4/1/2027, 08:00 no Rio.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'America/Sao_Paulo'));

        $this->tenant = $this->criarTenant('clinica.test', ['nome' => 'Dra. Teste']);
        $this->local = Local::factory()->create(['nome' => 'Consultório Centro', 'endereco' => 'Rua A, 10']);
        $this->tipo = TipoConsulta::factory()->create(['duracao_minutos' => 30]);
        foreach (range(1, 5) as $dia) {
            HorarioAtendimento::factory()->create(['local_id' => $this->local->id, 'dia_semana' => $dia, 'inicio' => '08:00', 'fim' => '12:00']);
        }

        $this->canal = new CanalFalso;
        $this->app->instance(CanalWhatsApp::class, $this->canal);
    }

    private function online(string $quando, bool $consentiu = true, string $telefone = '+5521987654321'): Agendamento
    {
        return app(AgendarConsulta::class)->peloPaciente(
            $this->tipo, $this->local, CarbonImmutable::parse($quando, 'America/Sao_Paulo'),
            $telefone, null, 'Maria da Silva', $consentiu,
        )['agendamento'];
    }

    /** Agendamento antigo (criado em outro dia), sem passar pelo fluxo de confirmação. */
    private function existente(string $quando, bool $consentiu = true, array $atributos = []): Agendamento
    {
        $paciente = Paciente::factory()->create(['nome' => 'Ana Lima', 'telefone' => '+5521911112222']);
        AceitePrivacidade::create([
            'paciente_id' => $paciente->id, 'termo_privacidade_id' => TermoPrivacidade::vigente()->id,
            'consentiu_whatsapp' => $consentiu, 'aceito_em' => now()->subDays(5),
        ]);

        return Agendamento::factory()->em($quando)->create(array_merge([
            'paciente_id' => $paciente->id, 'tipo_consulta_id' => $this->tipo->id, 'local_id' => $this->local->id,
        ], $atributos));
    }

    // ---------- Confirmação ----------

    public function test_agendamento_online_com_consentimento_envia_confirmacao(): void
    {
        $a = $this->online('2027-01-06 09:00');

        $n = Notificacao::sole();
        $this->assertSame(TipoNotificacao::Confirmacao, $n->tipo);
        $this->assertSame(StatusNotificacao::Enviado, $n->status);
        $this->assertSame('wamid.teste1', $n->mensagem_id);

        $m = $this->canal->enviadas[0];
        $this->assertSame('+5521987654321', $m->telefone);
        $this->assertSame('confirmacao_consulta', $m->modelo);
        $this->assertSame('pt_BR', $m->idioma);
        $this->assertCount(6, $m->parametros);
        $this->assertSame('Maria', $m->parametros[0]);
        $this->assertSame('Dra. Teste', $m->parametros[1]);
        $this->assertSame('quarta-feira, 6 de janeiro de 2027', $m->parametros[2]);
        $this->assertSame('09:00', $m->parametros[3]);
        $this->assertSame('Consultório Centro (Rua A, 10)', $m->parametros[4]);
        $this->assertStringStartsWith('https://clinica.test/consulta/', $m->parametros[5]);
        $this->assertStringContainsString('Olá, Maria! Sua consulta com Dra. Teste está marcada para quarta-feira', $m->texto);

        // O link da mensagem abre a consulta.
        $this->get(str_replace('https://', 'http://', $m->parametros[5]))->assertOk();
    }

    public function test_sem_consentimento_nao_envia(): void
    {
        $this->online('2027-01-06 09:00', consentiu: false);

        $this->assertSame(0, Notificacao::count());
        $this->assertSame([], $this->canal->enviadas);
    }

    public function test_agendamento_pelo_painel_com_consentimento_envia(): void
    {
        $secretaria = User::factory()->secretaria()->create();

        $this->actingAs($secretaria)->post($this->urlDe($this->tenant, '/painel/agendamentos'), [
            'telefone' => '21987654321', 'nome' => 'João Souza', 'tipo_consulta_id' => $this->tipo->id,
            'local_id' => $this->local->id, 'data' => '2027-01-06', 'hora' => '10:00', 'consentiu_whatsapp' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertCount(1, $this->canal->enviadas);
        $this->assertSame('João', $this->canal->enviadas[0]->parametros[0]);
    }

    public function test_remarcar_envia_nova_confirmacao_e_cancelar_nao_envia(): void
    {
        $a = $this->online('2027-01-06 09:00');
        app(GerenciarAgendamento::class)->remarcar($a, CarbonImmutable::parse('2027-01-07 10:00', 'America/Sao_Paulo'), 'paciente');

        $this->assertSame(2, Notificacao::count());
        $this->assertSame('10:00', $this->canal->enviadas[1]->parametros[3]);

        app(GerenciarAgendamento::class)->cancelar($a, 'paciente');
        $this->assertCount(2, $this->canal->enviadas);
    }

    public function test_no_envio_confere_de_novo_cancelamento_remarcacao_e_consentimento(): void
    {
        $notificador = app(NotificadorAgendamento::class);

        // Pendente e a consulta foi cancelada antes do envio
        $a = $this->existente('2027-01-06 09:00');
        $n = Notificacao::create(['agendamento_id' => $a->id, 'tipo' => 'confirmacao', 'referencia' => '2027-01-06T12:00Z']);
        $a->update(['status' => StatusAgendamento::Cancelado]);
        $notificador->enviar($n);
        $this->assertSame(StatusNotificacao::Ignorado, $n->refresh()->status);

        // Referência antiga (consulta remarcada depois)
        $b = $this->existente('2027-01-06 10:00');
        $n2 = Notificacao::create(['agendamento_id' => $b->id, 'tipo' => 'confirmacao', 'referencia' => '2027-01-05T12:00Z']);
        $notificador->enviar($n2);
        $this->assertSame('A consulta foi remarcada.', $n2->refresh()->erro);

        // Consentimento revogado depois
        $c = $this->existente('2027-01-06 11:00');
        AceitePrivacidade::create(['paciente_id' => $c->paciente_id, 'termo_privacidade_id' => TermoPrivacidade::vigente()->id, 'consentiu_whatsapp' => false, 'aceito_em' => now()]);
        $n3 = Notificacao::create(['agendamento_id' => $c->id, 'tipo' => 'confirmacao', 'referencia' => '2027-01-06T14:00Z']);
        $notificador->enviar($n3);
        $this->assertSame('Paciente não autorizou WhatsApp.', $n3->refresh()->erro);

        $this->assertSame([], $this->canal->enviadas);
    }

    public function test_whatsapp_desativado_para_o_cliente(): void
    {
        $this->tenant->update(['configuracoes' => ['whatsapp' => ['ativo' => false]]]);

        $this->online('2027-01-06 09:00');

        $this->assertSame(0, Notificacao::count());
    }

    public function test_modelos_e_textos_vem_da_configuracao_do_cliente(): void
    {
        $this->tenant->update(['configuracoes' => ['whatsapp' => [
            'modelo_confirmacao' => 'minha_confirmacao', 'idioma' => 'pt_PT', 'phone_number_id' => '999',
            'texto_confirmacao' => 'Oi {nome}, {data} {hora}',
        ]]]);

        $this->online('2027-01-06 09:00');

        $m = $this->canal->enviadas[0];
        $this->assertSame('minha_confirmacao', $m->modelo);
        $this->assertSame('pt_PT', $m->idioma);
        $this->assertSame('999', $m->phoneNumberId);
        $this->assertSame('Oi Maria, quarta-feira, 6 de janeiro de 2027 09:00', $m->texto);
    }

    // ---------- Lembretes ----------

    public function test_lembrete_da_vespera_respeita_horario_e_nao_duplica(): void
    {
        $amanha = $this->existente('2027-01-05 09:00');
        $depois = $this->existente('2027-01-06 09:00');
        $semConsentimento = $this->existente('2027-01-05 10:00', consentiu: false);
        $cancelado = $this->existente('2027-01-05 11:00', atributos: ['status' => StatusAgendamento::Cancelado]);

        // 08:00: antes do horário configurado (10:00)
        $this->artisan('whatsapp:lembretes')->assertSuccessful();
        $this->assertSame(0, Notificacao::count());

        // 10:30: envia só o de amanhã com consentimento
        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:30', 'America/Sao_Paulo'));
        $this->artisan('whatsapp:lembretes')->expectsOutputToContain('Lembretes colocados na fila: 1')->assertSuccessful();

        $n = Notificacao::sole();
        $this->assertSame($amanha->id, $n->agendamento_id);
        $this->assertSame(TipoNotificacao::Lembrete, $n->tipo);
        $this->assertSame('lembrete_consulta', $this->canal->enviadas[0]->modelo);

        // Cron rodando de novo (a cada 5, 15 min...): não duplica
        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:45', 'America/Sao_Paulo'));
        $this->artisan('whatsapp:lembretes')->expectsOutputToContain('Lembretes colocados na fila: 0');
        $this->travelTo(CarbonImmutable::parse('2027-01-04 23:50', 'America/Sao_Paulo'));
        $this->artisan('whatsapp:lembretes');
        $this->assertSame(1, Notificacao::count());
        $this->assertCount(1, $this->canal->enviadas);
    }

    public function test_quem_agendou_hoje_para_amanha_nao_recebe_lembrete_repetido(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-04 11:00', 'America/Sao_Paulo'));
        // Antecedência mínima padrão é 12h: amanhã às 09:00 é permitido.
        $this->online('2027-01-05 09:00');

        $this->artisan('whatsapp:lembretes');

        $this->assertSame(1, Notificacao::count()); // só a confirmação
    }

    public function test_lembretes_respeitam_cada_cliente(): void
    {
        $this->existente('2027-01-05 09:00');

        $outro = $this->criarTenant('outra.test', ['configuracoes' => ['whatsapp' => ['ativo' => false]]]);
        $localOutro = Local::factory()->create();
        $pacienteOutro = Paciente::factory()->create(['telefone' => '+5521933334444']);
        AceitePrivacidade::create(['paciente_id' => $pacienteOutro->id, 'termo_privacidade_id' => TermoPrivacidade::vigente()->id, 'consentiu_whatsapp' => true, 'aceito_em' => now()->subDay()]);
        Agendamento::factory()->em('2027-01-05 09:00')->create(['paciente_id' => $pacienteOutro->id, 'local_id' => $localOutro->id]);
        $this->usarTenant(null);

        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:30', 'America/Sao_Paulo'));
        $this->artisan('whatsapp:lembretes')->expectsOutputToContain('Lembretes colocados na fila: 1');

        $this->assertSame(1, Notificacao::withoutGlobalScopes()->count());
        $this->assertSame($this->tenant->id, Notificacao::withoutGlobalScopes()->sole()->tenant_id);
    }

    public function test_job_define_o_cliente_sozinho(): void
    {
        $a = $this->existente('2027-01-06 09:00');
        $n = Notificacao::create(['agendamento_id' => $a->id, 'tipo' => 'confirmacao', 'referencia' => '2027-01-06T12:00Z']);
        $this->usarTenant(null);

        (new EnviarNotificacao($this->tenant->id, $n->id))->handle(app(TenantAtual::class), app(NotificadorAgendamento::class));

        $this->assertSame('enviado', Notificacao::withoutGlobalScopes()->find($n->id)->status->value);
    }

    // ---------- Drivers ----------

    public function test_driver_log_simula_com_telefone_mascarado(): void
    {
        $this->app->instance(CanalWhatsApp::class, new LogWhatsApp);
        Log::shouldReceive('channel')->with('whatsapp')->andReturnSelf();
        Log::shouldReceive('info')->once()->withArgs(function ($titulo, $contexto) {
            return str_contains($titulo, 'simulado')
                && ! str_contains($contexto['para'], '987654321')
                && str_contains($contexto['texto'], 'Olá, Maria!')
                && preg_match('#/consulta/…[A-Za-z0-9]{4}$#', $contexto['texto']) === 1;
        });

        $this->online('2027-01-06 09:00');

        $this->assertSame(StatusNotificacao::Simulado, Notificacao::sole()->status);
    }

    public function test_driver_meta_monta_a_requisicao_oficial(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ABC']]])]);
        $canal = new MetaCloudWhatsApp(['token' => 'tk', 'phone_number_id' => '123', 'versao_api' => 'v23.0', 'url_base' => 'https://graph.facebook.com']);

        $id = $canal->enviarModelo(new MensagemModelo('+5521987654321', 'confirmacao_consulta', 'pt_BR', ['Maria', 'x'], 'texto'));

        $this->assertSame('wamid.ABC', $id);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v23.0/123/messages'
            && $r->hasHeader('Authorization', 'Bearer tk')
            && $r['messaging_product'] === 'whatsapp'
            && $r['to'] === '5521987654321'
            && $r['type'] === 'template'
            && $r['template']['name'] === 'confirmacao_consulta'
            && $r['template']['language']['code'] === 'pt_BR'
            && $r['template']['components'][0]['parameters'][0] === ['type' => 'text', 'text' => 'Maria']);
    }

    public function test_driver_meta_usa_numero_do_cliente_quando_informado(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]])]);
        $canal = new MetaCloudWhatsApp(['token' => 'tk', 'phone_number_id' => '123', 'versao_api' => 'v23.0', 'url_base' => 'https://graph.facebook.com']);

        $canal->enviarModelo(new MensagemModelo('+5521987654321', 'm', 'pt_BR', [], 't', phoneNumberId: '777'));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/777/messages'));
    }

    public function test_driver_meta_classifica_erros(): void
    {
        $canal = new MetaCloudWhatsApp(['token' => 'tk', 'phone_number_id' => '123', 'versao_api' => 'v23.0', 'url_base' => 'https://graph.facebook.com']);
        $msg = new MensagemModelo('+5521987654321', 'm', 'pt_BR', [], 't');

        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['message' => 'Template name does not exist', 'code' => 132001]], 400)
            ->push([], 503)]);
        try {
            $canal->enviarModelo($msg);
            $this->fail('Deveria falhar');
        } catch (FalhaNoEnvio $e) {
            $this->assertTrue($e->definitiva);
            $this->assertStringContainsString('132001', $e->getMessage());
            $this->assertStringNotContainsString('tk', $e->getMessage());
        }

        try {
            $canal->enviarModelo($msg);
            $this->fail('Deveria falhar');
        } catch (FalhaNoEnvio $e) {
            $this->assertFalse($e->definitiva);
        }

        $semConfig = new MetaCloudWhatsApp(['token' => null, 'phone_number_id' => null, 'versao_api' => 'v23.0', 'url_base' => 'https://graph.facebook.com']);
        $this->expectException(FalhaNoEnvio::class);
        $semConfig->enviarModelo($msg);
    }

    public function test_falha_temporaria_volta_para_a_fila_e_definitiva_marca_falhou(): void
    {
        $falhando = new class implements CanalWhatsApp
        {
            public bool $definitiva = false;

            public function enviarModelo(MensagemModelo $mensagem): string
            {
                throw new FalhaNoEnvio('erro', $this->definitiva);
            }

            public function simulado(): bool
            {
                return false;
            }
        };
        $this->app->instance(CanalWhatsApp::class, $falhando);
        $notificador = app(NotificadorAgendamento::class);

        $a = $this->existente('2027-01-06 09:00');
        $n = Notificacao::create(['agendamento_id' => $a->id, 'tipo' => 'confirmacao', 'referencia' => '2027-01-06T12:00Z']);

        try {
            $notificador->enviar($n);
            $this->fail('Deveria relançar para a fila tentar de novo');
        } catch (FalhaNoEnvio) {
        }
        $this->assertSame(StatusNotificacao::Pendente, $n->refresh()->status);
        $this->assertSame(1, $n->tentativas);

        $falhando->definitiva = true;
        $notificador->enviar($n);
        $this->assertSame(StatusNotificacao::Falhou, $n->refresh()->status);
        $this->assertSame(2, $n->tentativas);
    }

    public function test_painel_mostra_status_das_mensagens(): void
    {
        $a = $this->online('2027-01-06 09:00');

        $this->actingAs(User::factory()->secretaria()->create())
            ->get($this->urlDe($this->tenant, '/painel/agendamentos/'.$a->id))
            ->assertSee('Mensagens de WhatsApp')->assertSee('Confirmação')->assertSee('Enviada');
    }
}

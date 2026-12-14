<?php

namespace App\Services\Agenda;

use App\Enums\AcaoAuditoria;
use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Events\AgendamentoCriado;
use App\Models\AceitePrivacidade;
use App\Models\Agendamento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\TermoPrivacidade;
use App\Models\TipoConsulta;
use App\Services\Agenda\Exceptions\HorarioIndisponivel;
use App\Services\Auditoria;
use App\Support\Nome;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * Cria um agendamento com segurança contra "dois pacientes no mesmo horário".
 */
class AgendarConsulta
{
    public function __construct(
        private CalculadoraHorarios $calculadora,
        private Auditoria $auditoria,
        private TenantAtual $tenantAtual,
    ) {}

    /**
     * Agendamento feito pelo paciente na página pública.
     *
     * @param  int|null  $pacienteId  paciente existente com o mesmo telefone, ou null para cadastrar
     * @return array{agendamento: Agendamento, token: string} token em texto puro (mostrado uma única vez)
     */
    public function peloPaciente(
        TipoConsulta $tipo,
        Local $local,
        CarbonImmutable $inicio,
        string $telefone,
        ?int $pacienteId,
        ?string $nomeNovoPaciente,
        bool $consentiuWhatsapp,
    ): array {
        $token = Str::random(48);

        $agendamento = $this->comTrava(function () use ($tipo, $local, $inicio, $telefone, $pacienteId, $nomeNovoPaciente, $consentiuWhatsapp, $token) {
            if (! $this->calculadora->estaLivre($tipo, $local, $inicio, regrasPaciente: true)) {
                throw new HorarioIndisponivel;
            }

            // Paciente escolhido precisa ter o mesmo telefone (não dá para agendar em nome de outro número).
            $paciente = $pacienteId
                ? Paciente::where('telefone', $telefone)->whereNull('anonimizado_em')->findOrFail($pacienteId)
                : Paciente::create(['nome' => Nome::normalizar($nomeNovoPaciente), 'telefone' => $telefone]);

            $agendamento = $this->criar($paciente, $tipo, $local, $inicio, OrigemAgendamento::Online, $token);

            AceitePrivacidade::create([
                'paciente_id' => $paciente->id,
                'termo_privacidade_id' => TermoPrivacidade::vigente()->id,
                'agendamento_id' => $agendamento->id,
                'consentiu_whatsapp' => $consentiuWhatsapp,
                'aceito_em' => now(),
                'ip' => Request::ip(),
            ]);

            $this->auditoria->registrar(AcaoAuditoria::Criou, $agendamento, 'Agendamento online pelo paciente', [
                'depois' => $this->resumo($agendamento),
            ], userId: null);

            return $agendamento;
        });

        AgendamentoCriado::dispatch($agendamento);

        return ['agendamento' => $agendamento, 'token' => $token];
    }

    /**
     * Agendamento feito pela equipe (médico ou secretária).
     *
     * Sem as regras do paciente (antecedência e limite de dias). Com $encaixe = true,
     * aceita horário ocupado, bloqueado ou fora do expediente (decisão consciente da equipe).
     *
     * @return array{agendamento: Agendamento, token: string}
     */
    public function peloPainel(
        Paciente $paciente,
        TipoConsulta $tipo,
        Local $local,
        CarbonImmutable $inicio,
        ?string $observacao = null,
        bool $encaixe = false,
        bool $registrarConsentimentoWhatsapp = false,
    ): array {
        $token = Str::random(48);

        $agendamento = $this->comTrava(function () use ($paciente, $tipo, $local, $inicio, $observacao, $encaixe, $registrarConsentimentoWhatsapp, $token) {
            $livre = $this->calculadora->estaLivre($tipo, $local, $inicio, regrasPaciente: false);

            if (! $livre && ! $encaixe) {
                throw new HorarioIndisponivel;
            }

            $agendamento = $this->criar($paciente, $tipo, $local, $inicio, OrigemAgendamento::Painel, $token, $observacao);

            if ($registrarConsentimentoWhatsapp) {
                // Consentimento informado verbalmente à equipe (ex.: por telefone).
                AceitePrivacidade::create([
                    'paciente_id' => $paciente->id,
                    'termo_privacidade_id' => TermoPrivacidade::vigente()->id,
                    'agendamento_id' => $agendamento->id,
                    'consentiu_whatsapp' => true,
                    'aceito_em' => now(),
                    'ip' => Request::ip(),
                ]);
            }

            $this->auditoria->registrar(AcaoAuditoria::Criou, $agendamento, $livre ? 'Agendamento pelo painel' : 'Encaixe pelo painel', [
                'depois' => $this->resumo($agendamento) + ['encaixe' => ! $livre, 'consentimento_whatsapp_informado' => $registrarConsentimentoWhatsapp],
            ]);

            return $agendamento;
        });

        AgendamentoCriado::dispatch($agendamento);

        return ['agendamento' => $agendamento, 'token' => $token];
    }

    /**
     * Executa dentro de uma transação que trava a agenda do cliente: dois agendamentos
     * simultâneos do mesmo cliente são processados um de cada vez.
     */
    public function comTrava(callable $callback): mixed
    {
        $tenantId = $this->tenantAtual->id();

        return DB::transaction(function () use ($callback, $tenantId) {
            Tenant::whereKey($tenantId)->lockForUpdate()->first();

            return $callback();
        });
    }

    public function criar(Paciente $paciente, TipoConsulta $tipo, Local $local, CarbonImmutable $inicio, OrigemAgendamento $origem, ?string $token = null, ?string $observacao = null): Agendamento
    {
        $agendamento = new Agendamento([
            'paciente_id' => $paciente->id,
            'tipo_consulta_id' => $tipo->id,
            'local_id' => $local->id,
            'inicio' => $inicio->utc(),
            'fim' => $inicio->utc()->addMinutes($tipo->duracao_minutos),
            'status' => StatusAgendamento::Agendado,
            'origem' => $origem,
            'observacao' => $observacao,
        ]);

        $agendamento->token_gestao_hash = $token ? self::hashToken($token) : null;
        $agendamento->token_gestao_cifrado = $token;
        $agendamento->save();

        return $agendamento;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function resumo(Agendamento $a): array
    {
        return [
            'inicio' => $a->inicio->toIso8601String(),
            'tipo' => $a->tipo_consulta_id,
            'local' => $a->local_id,
            'status' => $a->status->value,
        ];
    }
}

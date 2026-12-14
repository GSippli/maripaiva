<?php

namespace App\Services\Agenda;

use App\Enums\AcaoAuditoria;
use App\Enums\StatusAgendamento;
use App\Events\AgendamentoCancelado;
use App\Events\AgendamentoRemarcado;
use App\Models\Agendamento;
use App\Services\Agenda\Exceptions\HorarioIndisponivel;
use App\Services\Auditoria;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;

/**
 * Cancelamento e remarcação (pelo paciente, via link, ou pelo painel).
 */
class GerenciarAgendamento
{
    public function __construct(
        private AgendarConsulta $agendar,
        private CalculadoraHorarios $calculadora,
        private Auditoria $auditoria,
        private TenantAtual $tenantAtual,
    ) {}

    /**
     * O paciente ainda pode cancelar/remarcar pelo link? (prazo configurado pelo cliente)
     */
    public function pacientePodeAlterar(Agendamento $agendamento): bool
    {
        if (! in_array($agendamento->status, [StatusAgendamento::Agendado, StatusAgendamento::Confirmado], true)) {
            return false;
        }

        $horas = (int) $this->tenantAtual->obterOuFalhar()->configuracao('cancelamento_limite_horas', 24);

        return now()->lessThanOrEqualTo($agendamento->inicio->subHours($horas));
    }

    public function cancelar(Agendamento $agendamento, string $por, ?string $motivo = null): void
    {
        $this->agendar->comTrava(function () use ($agendamento, $por, $motivo) {
            $agendamento->refresh();

            if ($agendamento->status === StatusAgendamento::Cancelado) {
                return;
            }

            $antes = $agendamento->status->value;

            $agendamento->update([
                'status' => StatusAgendamento::Cancelado,
                'cancelado_em' => now(),
                'cancelado_por' => $por,
            ]);

            $this->auditoria->registrar(AcaoAuditoria::Cancelou, $agendamento, $por === 'paciente' ? 'Cancelado pelo paciente (link)' : 'Cancelado no painel', [
                'antes' => ['status' => $antes],
                'depois' => ['status' => 'cancelado', 'motivo' => $motivo],
            ], userId: $por === 'paciente' ? null : auth()->id());
        });

        AgendamentoCancelado::dispatch($agendamento);
    }

    /**
     * @param  bool  $regrasPaciente  true = paciente (horário precisa estar livre e respeitar antecedência)
     */
    public function remarcar(Agendamento $agendamento, CarbonImmutable $novoInicio, string $por, bool $regrasPaciente = true, bool $permitirConflito = false): void
    {
        $this->agendar->comTrava(function () use ($agendamento, $novoInicio, $por, $regrasPaciente, $permitirConflito) {
            $agendamento->refresh()->load('tipoConsulta', 'local');

            $livre = $this->calculadora->estaLivre($agendamento->tipoConsulta, $agendamento->local, $novoInicio, $regrasPaciente, ignorarAgendamentoId: $agendamento->id);

            if (! $livre && ! $permitirConflito) {
                throw new HorarioIndisponivel;
            }

            $antes = $agendamento->inicio->toIso8601String();

            $agendamento->update([
                'inicio' => $novoInicio->utc(),
                'fim' => $novoInicio->utc()->addMinutes($agendamento->tipoConsulta->duracao_minutos),
                // Remarcado volta a "agendado": precisa de nova confirmação.
                'status' => StatusAgendamento::Agendado,
            ]);

            $this->auditoria->registrar(AcaoAuditoria::Remarcou, $agendamento, $por === 'paciente' ? 'Remarcado pelo paciente (link)' : 'Remarcado no painel', [
                'antes' => ['inicio' => $antes],
                'depois' => ['inicio' => $agendamento->inicio->toIso8601String()],
            ], userId: $por === 'paciente' ? null : auth()->id());
        });

        AgendamentoRemarcado::dispatch($agendamento);
    }
}

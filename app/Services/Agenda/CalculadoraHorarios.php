<?php

namespace App\Services\Agenda;

use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\Compromisso;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Calcula os horários livres para um tipo de consulta em um local.
 *
 * Regras:
 *  - Horários gerados dentro das faixas de atendimento do local, de "intervalo" em
 *    "intervalo" minutos, cabendo a duração inteira da consulta na faixa.
 *  - Um horário é ocupado por qualquer agendamento não cancelado, EM QUALQUER LOCAL
 *    (o médico não está em dois lugares ao mesmo tempo).
 *  - Bloqueios sem local valem para todos os locais.
 *  - Plantões e compromissos da médica (agenda pessoal) também ocupam o horário, em todos os locais,
 *    a não ser que tenham sido repassados a um colega ou marcados para não bloquear.
 *  - Regras do paciente (agendamento online): antecedência mínima e limite de dias no futuro.
 *    No painel essas duas regras não se aplicam.
 *
 * Datas de entrada e saída no fuso do cliente; consultas ao banco em UTC.
 */
class CalculadoraHorarios
{
    public function __construct(private TenantAtual $tenantAtual) {}

    /**
     * Horários livres por dia.
     *
     * @return array<string, list<CarbonImmutable>> chave = data 'Y-m-d' (fuso do cliente)
     */
    public function disponibilidade(
        TipoConsulta $tipo,
        Local $local,
        CarbonImmutable $de,
        CarbonImmutable $ate,
        bool $regrasPaciente = true,
        ?int $ignorarAgendamentoId = null,
    ): array {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $fuso = $tenant->fuso();

        if (! $tipo->ativo || ! $local->ativo || ! $tipo->atendidoEm($local)) {
            return [];
        }

        if ($regrasPaciente && ! $tipo->agendamento_online) {
            return [];
        }

        $inicioPeriodo = $de->setTimezone($fuso)->startOfDay();
        $fimPeriodo = $ate->setTimezone($fuso)->endOfDay();
        $minimo = null;

        if ($regrasPaciente) {
            [$minimo, $limite] = $this->limitesDoPaciente($tenant);
            $fimPeriodo = $fimPeriodo->min($limite);
        }

        if ($fimPeriodo->lessThan($inicioPeriodo)) {
            return [];
        }

        $faixas = HorarioAtendimento::where('local_id', $local->id)->get()->groupBy('dia_semana');

        if ($faixas->isEmpty()) {
            return [];
        }

        $ocupados = $this->intervalosOcupados($local, $inicioPeriodo, $fimPeriodo, $ignorarAgendamentoId);
        $duracao = $tipo->duracao_minutos;
        $passo = max(5, (int) $tenant->configuracao('intervalo_horarios_minutos', 30));
        $resultado = [];

        for ($dia = $inicioPeriodo; $dia->lessThanOrEqualTo($fimPeriodo); $dia = $dia->addDay()) {
            $horarios = [];

            foreach ($faixas->get($dia->dayOfWeek, collect()) as $faixa) {
                $inicioFaixa = $dia->setTimeFromTimeString($faixa->inicio);
                $fimFaixa = $dia->setTimeFromTimeString($faixa->fim);

                for ($h = $inicioFaixa; $h->addMinutes($duracao)->lessThanOrEqualTo($fimFaixa); $h = $h->addMinutes($passo)) {
                    $fim = $h->addMinutes($duracao);

                    if ($minimo && $h->lessThan($minimo)) {
                        continue;
                    }

                    if ($this->sobrepoe($h, $fim, $ocupados)) {
                        continue;
                    }

                    $horarios[$h->format('H:i')] = $h;
                }
            }

            if ($horarios) {
                ksort($horarios);
                $resultado[$dia->format('Y-m-d')] = array_values($horarios);
            }
        }

        return $resultado;
    }

    /**
     * Horários livres em um único dia.
     *
     * @return list<CarbonImmutable>
     */
    public function horariosDoDia(TipoConsulta $tipo, Local $local, CarbonImmutable $data, bool $regrasPaciente = true, ?int $ignorarAgendamentoId = null): array
    {
        return $this->disponibilidade($tipo, $local, $data, $data, $regrasPaciente, $ignorarAgendamentoId)[$data->format('Y-m-d')] ?? [];
    }

    /**
     * O horário exato está livre? (usado para confirmar a escolha do paciente)
     */
    public function estaLivre(TipoConsulta $tipo, Local $local, CarbonImmutable $inicio, bool $regrasPaciente = true, ?int $ignorarAgendamentoId = null): bool
    {
        $fuso = $this->tenantAtual->obterOuFalhar()->fuso();
        $inicio = $inicio->setTimezone($fuso);

        foreach ($this->horariosDoDia($tipo, $local, $inicio->startOfDay(), $regrasPaciente, $ignorarAgendamentoId) as $h) {
            if ($h->equalTo($inicio)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Agendamentos e bloqueios que conflitam com um intervalo (usado no painel para "encaixes").
     *
     * @return array{agendamentos: Collection, bloqueios: Collection}
     */
    public function conflitos(Local $local, CarbonImmutable $inicio, CarbonImmutable $fim, ?int $ignorarAgendamentoId = null): array
    {
        return [
            'agendamentos' => Agendamento::ocupandoHorario()
                ->sobrepondo($inicio->utc(), $fim->utc())
                ->when($ignorarAgendamentoId, fn ($q) => $q->whereKeyNot($ignorarAgendamentoId))
                ->with('paciente')
                ->get(),
            'bloqueios' => Bloqueio::query()
                ->where('inicio', '<', $fim->utc())
                ->where('fim', '>', $inicio->utc())
                ->where(fn ($q) => $q->whereNull('local_id')->orWhere('local_id', $local->id))
                ->get(),
            // Plantões e compromissos da médica valem para todos os locais.
            'compromissos' => Compromisso::bloqueando()->sobrepondo($inicio, $fim)->get(),
        ];
    }

    /**
     * Primeiro e último momento em que o paciente pode marcar.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function limitesDoPaciente(Tenant $tenant): array
    {
        $agora = CarbonImmutable::now($tenant->fuso());

        return [
            $agora->addHours((int) $tenant->configuracao('antecedencia_minima_horas', 12)),
            $agora->startOfDay()->addDays((int) $tenant->configuracao('dias_maximos_futuro', 60))->endOfDay(),
        ];
    }

    /**
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}> intervalos ocupados (UTC)
     */
    private function intervalosOcupados(Local $local, CarbonImmutable $de, CarbonImmutable $ate, ?int $ignorarAgendamentoId): array
    {
        $agendamentos = Agendamento::ocupandoHorario()
            ->sobrepondo($de->utc(), $ate->utc())
            ->when($ignorarAgendamentoId, fn ($q) => $q->whereKeyNot($ignorarAgendamentoId))
            ->get(['inicio', 'fim'])
            ->map(fn ($a) => [$a->inicio, $a->fim]);

        $bloqueios = Bloqueio::query()
            ->where('inicio', '<', $ate->utc())
            ->where('fim', '>', $de->utc())
            ->where(fn ($q) => $q->whereNull('local_id')->orWhere('local_id', $local->id))
            ->get(['inicio', 'fim'])
            ->map(fn ($b) => [$b->inicio, $b->fim]);

        $compromissos = Compromisso::bloqueando()
            ->sobrepondo($de, $ate)
            ->get(['inicio', 'fim'])
            ->map(fn ($c) => [$c->inicio, $c->fim]);

        return $agendamentos->concat($bloqueios)->concat($compromissos)->all();
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $ocupados
     */
    private function sobrepoe(CarbonImmutable $inicio, CarbonImmutable $fim, array $ocupados): bool
    {
        foreach ($ocupados as [$a, $b]) {
            if ($inicio->lessThan($b) && $fim->greaterThan($a)) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Services\AgendaPessoal;

use App\Models\Agendamento;
use App\Models\Compromisso;
use App\Models\CompromissoSerie;
use App\Support\DataLocal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Plantões e compromissos da médica, avulsos ou repetidos.
 *
 * As repetições viram ocorrências reais na tabela "compromissos" até alguns meses à frente
 * (config agenda_pessoal.meses_gerados). A tarefa agendada "agenda:estender-repeticoes"
 * completa o horizonte todo dia; é idempotente (uma ocorrência por série e dia).
 */
class AgendaPessoal
{
    /**
     * @param  array{tipo:string,titulo:string,lugar:?string,data:string,hora_inicio:string,hora_fim:string,bloqueia_agenda:bool,observacao:?string,cobrindo_colega:?string}  $dados
     */
    public function criarAvulso(int $userId, array $dados): Compromisso
    {
        [$inicio, $fim] = $this->periodo($dados['data'], $dados['hora_inicio'], $dados['hora_fim']);

        return Compromisso::create([
            'user_id' => $userId,
            'tipo' => $dados['tipo'],
            'titulo' => $dados['titulo'],
            'lugar' => $dados['lugar'] ?? null,
            'inicio' => $inicio,
            'fim' => $fim,
            'bloqueia_agenda' => $dados['bloqueia_agenda'],
            'observacao' => $dados['observacao'] ?? null,
            'cobrindo_colega' => $dados['cobrindo_colega'] ?? null,
        ]);
    }

    /**
     * @param  array  $dados  os mesmos de criarAvulso, mais dias_semana, intervalo_semanas e data_fim
     */
    public function criarSerie(int $userId, array $dados): CompromissoSerie
    {
        return DB::transaction(function () use ($userId, $dados) {
            $serie = CompromissoSerie::create([
                'user_id' => $userId,
                'tipo' => $dados['tipo'],
                'titulo' => $dados['titulo'],
                'lugar' => $dados['lugar'] ?? null,
                'hora_inicio' => $dados['hora_inicio'],
                'duracao_minutos' => $this->duracao($dados['hora_inicio'], $dados['hora_fim']),
                'dias_semana' => array_values(array_map('intval', $dados['dias_semana'])),
                'intervalo_semanas' => (int) ($dados['intervalo_semanas'] ?? 1),
                'data_inicio' => $dados['data'],
                'data_fim' => $dados['data_fim'] ?? null,
                'bloqueia_agenda' => $dados['bloqueia_agenda'],
                'observacao' => $dados['observacao'] ?? null,
            ]);

            $this->gerarOcorrencias($serie);

            return $serie;
        });
    }

    /**
     * Cria as ocorrências que faltam, do início da série até o horizonte. Não mexe nas que já existem.
     *
     * @return int quantas foram criadas
     */
    public function gerarOcorrencias(CompromissoSerie $serie): int
    {
        $fuso = DataLocal::fuso();
        $horizonte = DataLocal::hoje()->addMonths((int) config('agenda_pessoal.meses_gerados', 6));
        $ate = $serie->data_fim && $serie->data_fim->lessThan($horizonte) ? CarbonImmutable::parse($serie->data_fim->format('Y-m-d'), $fuso) : $horizonte;
        $primeiro = CarbonImmutable::parse($serie->data_inicio->format('Y-m-d'), $fuso);
        $semanaBase = $primeiro->startOfWeek();
        $existentes = $serie->compromissos()->pluck('data_original')->map(fn ($d) => $d->format('Y-m-d'))->flip();
        $criadas = 0;

        for ($dia = $primeiro; $dia->lessThanOrEqualTo($ate); $dia = $dia->addDay()) {
            if (! in_array($dia->dayOfWeekIso, $serie->dias_semana, true)) {
                continue;
            }
            if (intdiv((int) round($semanaBase->diffInDays($dia->startOfWeek(), true)), 7) % max(1, $serie->intervalo_semanas) !== 0) {
                continue;
            }
            if ($existentes->has($dia->format('Y-m-d'))) {
                continue;
            }

            $inicio = DataLocal::paraUtc($dia->format('Y-m-d'), substr($serie->hora_inicio, 0, 5));
            Compromisso::create([
                'user_id' => $serie->user_id,
                'serie_id' => $serie->id,
                'data_original' => $dia->format('Y-m-d'),
                'tipo' => $serie->tipo,
                'titulo' => $serie->titulo,
                'lugar' => $serie->lugar,
                'inicio' => $inicio,
                'fim' => $inicio->addMinutes($serie->duracao_minutos),
                'bloqueia_agenda' => $serie->bloqueia_agenda,
                'observacao' => $serie->observacao,
            ]);
            $criadas++;
        }

        return $criadas;
    }

    /**
     * Altera uma ocorrência só. Se for de uma série, ela passa a ser "editada" e a série não mexe mais nela.
     */
    public function alterarOcorrencia(Compromisso $c, array $dados): void
    {
        [$inicio, $fim] = $this->periodo($dados['data'], $dados['hora_inicio'], $dados['hora_fim']);

        $c->update([
            'tipo' => $dados['tipo'],
            'titulo' => $dados['titulo'],
            'lugar' => $dados['lugar'] ?? null,
            'inicio' => $inicio,
            'fim' => $fim,
            'bloqueia_agenda' => $dados['bloqueia_agenda'],
            'observacao' => $dados['observacao'] ?? null,
            'cobrindo_colega' => $dados['cobrindo_colega'] ?? null,
            'editado' => $c->serie_id !== null,
        ]);
    }

    /**
     * Altera a repetição a partir de hoje: as próximas ocorrências que não foram mexidas à mão
     * (nem repassadas) são refeitas com a regra nova. As passadas ficam como estão.
     */
    public function alterarSerie(CompromissoSerie $serie, array $dados): void
    {
        DB::transaction(function () use ($serie, $dados) {
            $serie->update([
                'tipo' => $dados['tipo'],
                'titulo' => $dados['titulo'],
                'lugar' => $dados['lugar'] ?? null,
                'hora_inicio' => $dados['hora_inicio'],
                'duracao_minutos' => $this->duracao($dados['hora_inicio'], $dados['hora_fim']),
                'dias_semana' => array_values(array_map('intval', $dados['dias_semana'])),
                'intervalo_semanas' => (int) ($dados['intervalo_semanas'] ?? 1),
                'data_fim' => $dados['data_fim'] ?? null,
                'bloqueia_agenda' => $dados['bloqueia_agenda'],
                'observacao' => $dados['observacao'] ?? null,
            ]);

            $this->apagarFuturasNaoMexidas($serie, DataLocal::hoje());
            $this->gerarOcorrencias($serie);
        });
    }

    /**
     * Encerra a repetição: nada é gerado depois de $aPartirDe (inclusive).
     */
    public function encerrarSerie(CompromissoSerie $serie, CarbonImmutable $aPartirDe): void
    {
        DB::transaction(function () use ($serie, $aPartirDe) {
            $serie->update(['data_fim' => $aPartirDe->subDay()->format('Y-m-d')]);
            $this->apagarFuturasNaoMexidas($serie, $aPartirDe);
            // Editadas ou repassadas depois dessa data também saem da agenda.
            $serie->compromissos()->where('data_original', '>=', $aPartirDe->format('Y-m-d'))->whereNull('cancelado_em')
                ->get()->each(fn (Compromisso $c) => $c->update(['cancelado_em' => now()]));
        });
    }

    /**
     * Remove uma ocorrência. As de série ficam marcadas como removidas, para não voltarem.
     */
    public function remover(Compromisso $c): void
    {
        $c->serie_id ? $c->update(['cancelado_em' => now()]) : $c->delete();
    }

    public function repassar(Compromisso $c, string $colega, ?string $contato): void
    {
        $c->update(['repassado_para' => $colega, 'repassado_contato' => $contato, 'repassado_em' => now()]);
    }

    public function desfazerRepasse(Compromisso $c): void
    {
        $c->update(['repassado_para' => null, 'repassado_contato' => null, 'repassado_em' => null]);
    }

    /**
     * Consultas marcadas que caem no horário de um plantão ou compromisso.
     */
    public function consultasEmConflito(Compromisso $c): Collection
    {
        if (! $c->ocupaAgenda()) {
            return collect();
        }

        return Agendamento::ocupandoHorario()->sobrepondo($c->inicio, $c->fim)->with(['paciente', 'local'])->orderBy('inicio')->get();
    }

    /**
     * Consultas marcadas que caem em qualquer ocorrência futura da série.
     */
    public function consultasEmConflitoNaSerie(CompromissoSerie $serie): Collection
    {
        return $serie->compromissos()->bloqueando()->where('fim', '>', now())->get()
            ->flatMap(fn (Compromisso $c) => $this->consultasEmConflito($c))
            ->unique('id')->sortBy('inicio')->values();
    }

    /**
     * Início e fim em UTC. Se a hora final for menor ou igual à inicial, termina no dia seguinte
     * (plantão noturno ou de 24 horas).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function periodo(string $data, string $horaInicio, string $horaFim): array
    {
        $inicio = DataLocal::paraUtc($data, $horaInicio);

        return [$inicio, $inicio->addMinutes($this->duracao($horaInicio, $horaFim))];
    }

    public function duracao(string $horaInicio, string $horaFim): int
    {
        [$hi, $mi] = array_map('intval', explode(':', $horaInicio));
        [$hf, $mf] = array_map('intval', explode(':', $horaFim));
        $minutos = ($hf * 60 + $mf) - ($hi * 60 + $mi);

        return $minutos <= 0 ? $minutos + 24 * 60 : $minutos;
    }

    private function apagarFuturasNaoMexidas(CompromissoSerie $serie, CarbonImmutable $aPartirDe): void
    {
        $serie->compromissos()
            ->where('data_original', '>=', $aPartirDe->format('Y-m-d'))
            ->where('editado', false)
            ->whereNull('repassado_para')
            ->whereNull('cancelado_em')
            ->get()->each->delete();
    }
}

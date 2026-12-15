<?php

namespace App\Http\Controllers\Painel\Agenda;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\Compromisso;
use App\Models\Local;
use App\Support\DataLocal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Agenda do painel: visão do dia, da semana e do mês.
 */
class AgendaController extends Controller
{
    public const VISOES = ['dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês'];

    public function index(Request $request): View
    {
        $visao = array_key_exists((string) $request->query('visao'), self::VISOES) ? $request->query('visao') : 'dia';
        $data = $this->data($request->query('data'));
        $localId = $request->integer('local') ?: null;
        $cancelados = $request->boolean('cancelados');

        [$inicio, $fim] = $this->periodo($visao, $data);

        $agendamentos = Agendamento::with(['paciente', 'tipoConsulta', 'local'])
            ->where('inicio', '>=', $inicio->utc())
            ->where('inicio', '<', $fim->utc())
            ->when($localId, fn ($q) => $q->where('local_id', $localId))
            ->when(! $cancelados, fn ($q) => $q->where('status', '!=', StatusAgendamento::Cancelado))
            ->orderBy('inicio')
            ->get()
            ->groupBy(fn (Agendamento $a) => DataLocal::local($a->inicio)->format('Y-m-d'));

        $bloqueios = Bloqueio::with('local')
            ->where('inicio', '<', $fim->utc())
            ->where('fim', '>', $inicio->utc())
            ->when($localId, fn ($q) => $q->where(fn ($q) => $q->whereNull('local_id')->orWhere('local_id', $localId)))
            ->orderBy('inicio')
            ->get();

        // Agenda pessoal: a médica vê os dela por inteiro; a secretária só vê quando a médica
        // está indisponível (sem descrição).
        $verPessoal = Gate::allows('agenda-pessoal');
        $compromissos = Compromisso::query()
            ->when($verPessoal, fn ($q) => $q->ativos()->where('user_id', $request->user()->id), fn ($q) => $q->bloqueando())
            ->sobrepondo($inicio, $fim)
            ->orderBy('inicio')
            ->get();

        $dias = [];
        for ($dia = $inicio; $dia->lessThan($fim); $dia = $dia->addDay()) {
            $chave = $dia->format('Y-m-d');
            $dias[$chave] = [
                'data' => $dia,
                'agendamentos' => $agendamentos->get($chave, collect()),
                'bloqueios' => $bloqueios->filter(fn (Bloqueio $b) => $b->inicio->lessThan($dia->addDay()->utc()) && $b->fim->greaterThan($dia->utc()))->values(),
                'compromissos' => $compromissos->filter(fn (Compromisso $c) => $c->inicio->lessThan($dia->addDay()->utc()) && $c->fim->greaterThan($dia->utc()))->values(),
            ];
        }

        return view('painel.agenda.index', [
            'visao' => $visao,
            'data' => $data,
            'hoje' => DataLocal::hoje(),
            'dias' => $dias,
            'titulo' => $this->titulo($visao, $data),
            'anterior' => $this->deslocar($visao, $data, -1)->format('Y-m-d'),
            'proximo' => $this->deslocar($visao, $data, 1)->format('Y-m-d'),
            'locais' => Local::orderBy('ordem')->orderBy('nome')->get(),
            'localId' => $localId,
            'cancelados' => $cancelados,
            'verPessoal' => $verPessoal,
            'filtros' => array_filter(['local' => $localId, 'cancelados' => $cancelados ? 1 : null]),
        ]);
    }

    private function data(?string $valor): CarbonImmutable
    {
        if ($valor && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            try {
                return CarbonImmutable::createFromFormat('!Y-m-d', $valor, DataLocal::fuso());
            } catch (\Throwable) {
                // data inválida: usa hoje
            }
        }

        return DataLocal::hoje();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} início (inclusivo) e fim (exclusivo), no fuso do cliente
     */
    private function periodo(string $visao, CarbonImmutable $data): array
    {
        return match ($visao) {
            'semana' => [$data->startOfWeek(CarbonInterface::MONDAY), $data->startOfWeek(CarbonInterface::MONDAY)->addWeek()],
            'mes' => [
                $data->startOfMonth()->startOfWeek(CarbonInterface::MONDAY),
                $data->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->startOfDay()->addDay(),
            ],
            default => [$data, $data->addDay()],
        };
    }

    private function deslocar(string $visao, CarbonImmutable $data, int $passo): CarbonImmutable
    {
        return match ($visao) {
            'semana' => $data->addWeeks($passo),
            'mes' => $data->startOfMonth()->addMonths($passo),
            default => $data->addDays($passo),
        };
    }

    private function titulo(string $visao, CarbonImmutable $data): string
    {
        $data = $data->locale('pt_BR');

        if ($visao === 'mes') {
            return ucfirst($data->translatedFormat('F \d\e Y'));
        }

        if ($visao === 'semana') {
            $ini = $data->startOfWeek(CarbonInterface::MONDAY)->locale('pt_BR');
            $fim = $ini->addDays(6);

            return $ini->month === $fim->month
                ? $ini->format('j').' a '.$fim->translatedFormat('j \d\e F \d\e Y')
                : $ini->translatedFormat('j \d\e F').' a '.$fim->translatedFormat('j \d\e F \d\e Y');
        }

        return ucfirst($data->translatedFormat('l, j \d\e F \d\e Y'));
    }
}

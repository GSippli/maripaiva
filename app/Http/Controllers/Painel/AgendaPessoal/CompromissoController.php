<?php

namespace App\Http\Controllers\Painel\AgendaPessoal;

use App\Enums\TipoCompromisso;
use App\Http\Controllers\Controller;
use App\Models\Compromisso;
use App\Models\CompromissoSerie;
use App\Services\AgendaPessoal\AgendaPessoal;
use App\Support\DataLocal;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Agenda pessoal da médica: plantões e compromissos, avulsos ou repetidos, e repasse a colegas.
 * Só a própria médica vê e altera os seus (a secretária vê apenas "indisponível" na agenda).
 */
class CompromissoController extends Controller
{
    public function __construct(private AgendaPessoal $agenda) {}

    public function index(Request $request): View
    {
        $mes = $this->mes($request->query('mes'));
        $fim = $mes->addMonth();

        $compromissos = Compromisso::ativos()
            ->where('user_id', Auth::id())
            ->sobrepondo($mes->utc(), $fim->utc())
            ->orderBy('inicio')
            ->get();

        $plantoes = $compromissos->where('tipo', TipoCompromisso::Plantao);
        $meus = $plantoes->whereNull('repassado_para');

        return view('painel.agenda-pessoal.index', [
            'mes' => $mes,
            'anterior' => $mes->subMonth()->format('Y-m'),
            'proximo' => $mes->addMonth()->format('Y-m'),
            'compromissos' => $compromissos,
            'resumo' => [
                'plantoes' => $meus->count(),
                'horas' => round($meus->sum(fn (Compromisso $c) => $c->horas()), 1),
                'repassados' => $plantoes->whereNotNull('repassado_para')->count(),
                'cobrindo' => $meus->whereNotNull('cobrindo_colega')->count(),
            ],
            'series' => CompromissoSerie::where('user_id', Auth::id())
                ->where(fn ($q) => $q->whereNull('data_fim')->orWhere('data_fim', '>=', DataLocal::hoje()->format('Y-m-d')))
                ->orderBy('titulo')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $data = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('data')) ? $request->query('data') : DataLocal::hoje()->format('Y-m-d');

        return view('painel.agenda-pessoal.form', [
            'compromisso' => new Compromisso(['tipo' => TipoCompromisso::Plantao, 'bloqueia_agenda' => true]),
            'valores' => ['data' => $data, 'hora_inicio' => '07:00', 'hora_fim' => '19:00', 'dias_semana' => [], 'intervalo_semanas' => 1],
            'serie' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request, comRepeticao: true);

        if ($dados['repetir']) {
            $serie = $this->agenda->criarSerie(Auth::id(), $dados);
            $primeiro = $serie->compromissos()->orderBy('inicio')->first();
            $conflitos = $this->agenda->consultasEmConflitoNaSerie($serie);

            return $this->depoisDeSalvar($primeiro, $conflitos, 'Repetição criada: '.$serie->descricaoRepeticao().'.');
        }

        $c = $this->agenda->criarAvulso(Auth::id(), $dados);

        return $this->depoisDeSalvar($c, $this->agenda->consultasEmConflito($c), $c->tipo->rotulo().' adicionado à agenda.');
    }

    public function show(Compromisso $compromisso): View
    {
        $this->autorizar($compromisso);

        return view('painel.agenda-pessoal.show', [
            'c' => $compromisso->load('serie'),
            'conflitos' => $this->agenda->consultasEmConflito($compromisso),
        ]);
    }

    public function edit(Compromisso $compromisso): View
    {
        $this->autorizar($compromisso);
        $ini = DataLocal::local($compromisso->inicio);

        return view('painel.agenda-pessoal.form', [
            'compromisso' => $compromisso,
            'valores' => [
                'data' => $ini->format('Y-m-d'),
                'hora_inicio' => $ini->format('H:i'),
                'hora_fim' => DataLocal::local($compromisso->fim)->format('H:i'),
            ],
            'serie' => null,
        ]);
    }

    public function update(Request $request, Compromisso $compromisso): RedirectResponse
    {
        $this->autorizar($compromisso);
        $this->agenda->alterarOcorrencia($compromisso, $this->validar($request, comRepeticao: false));

        return $this->depoisDeSalvar($compromisso->refresh(), $this->agenda->consultasEmConflito($compromisso), 'Alteração salva.');
    }

    public function destroy(Compromisso $compromisso): RedirectResponse
    {
        $this->autorizar($compromisso);
        $data = DataLocal::local($compromisso->inicio)->format('Y-m-d');
        $this->agenda->remover($compromisso);

        return redirect()->route('painel.inicio', ['data' => $data])->with('status', 'Removido da agenda.');
    }

    public function repassar(Request $request, Compromisso $compromisso): RedirectResponse
    {
        $this->autorizar($compromisso);
        $dados = $request->validate([
            'colega' => ['required', 'string', 'max:120'],
            'contato' => ['nullable', 'string', 'max:40'],
        ], [], ['colega' => 'nome do colega']);

        $this->agenda->repassar($compromisso, $dados['colega'], $dados['contato'] ?? null);

        return redirect()->route('painel.agenda-pessoal.show', $compromisso)
            ->with('status', 'Marcado como repassado para '.$dados['colega'].'. O horário ficou livre para consultas.');
    }

    public function desfazerRepasse(Compromisso $compromisso): RedirectResponse
    {
        $this->autorizar($compromisso);
        $this->agenda->desfazerRepasse($compromisso);

        return $this->depoisDeSalvar($compromisso->refresh(), $this->agenda->consultasEmConflito($compromisso), 'Repasse desfeito: o compromisso voltou para a sua agenda.');
    }

    public function editarSerie(CompromissoSerie $serie): View
    {
        $this->autorizar($serie);

        return view('painel.agenda-pessoal.form', [
            'compromisso' => new Compromisso($serie->only(['tipo', 'titulo', 'lugar', 'bloqueia_agenda', 'observacao'])),
            'valores' => [
                'data' => $serie->data_inicio->format('Y-m-d'),
                'hora_inicio' => substr($serie->hora_inicio, 0, 5),
                'hora_fim' => CarbonImmutable::parse($serie->hora_inicio)->addMinutes($serie->duracao_minutos)->format('H:i'),
                'dias_semana' => $serie->dias_semana,
                'intervalo_semanas' => $serie->intervalo_semanas,
                'data_fim' => $serie->data_fim?->format('Y-m-d'),
            ],
            'serie' => $serie,
        ]);
    }

    public function atualizarSerie(Request $request, CompromissoSerie $serie): RedirectResponse
    {
        $this->autorizar($serie);
        $dados = $this->validar($request, comRepeticao: true, serie: true);
        $this->agenda->alterarSerie($serie, $dados);

        $proximo = $serie->compromissos()->ativos()->where('inicio', '>=', now())->orderBy('inicio')->first();

        return $proximo
            ? $this->depoisDeSalvar($proximo, $this->agenda->consultasEmConflitoNaSerie($serie), 'Repetição alterada a partir de hoje.')
            : redirect()->route('painel.agenda-pessoal.index')->with('status', 'Repetição alterada.');
    }

    public function encerrarSerie(Request $request, CompromissoSerie $serie): RedirectResponse
    {
        $this->autorizar($serie);
        $dados = $request->validate(['a_partir_de' => ['required', 'date_format:Y-m-d']], [], ['a_partir_de' => 'data']);
        $this->agenda->encerrarSerie($serie, CarbonImmutable::parse($dados['a_partir_de'], DataLocal::fuso()));

        return redirect()->route('painel.agenda-pessoal.index')
            ->with('status', 'Repetição encerrada: nada mais aparece a partir de '.CarbonImmutable::parse($dados['a_partir_de'])->format('d/m/Y').'.');
    }

    private function depoisDeSalvar(?Compromisso $c, Collection $conflitos, string $mensagem): RedirectResponse
    {
        $destino = $c ? redirect()->route('painel.agenda-pessoal.show', $c) : redirect()->route('painel.agenda-pessoal.index');

        if ($conflitos->isNotEmpty()) {
            $destino->with('conflitos', $conflitos->map(fn ($a) => [
                'id' => $a->id,
                'quando' => DataLocal::local($a->inicio)->format('d/m H:i'),
                'paciente' => $a->paciente->nome,
                'local' => $a->local->nome,
            ])->all());
        }

        return $destino->with('status', $mensagem);
    }

    private function validar(Request $request, bool $comRepeticao, bool $serie = false): array
    {
        $regras = [
            'tipo' => ['required', Rule::enum(TipoCompromisso::class)],
            'lugar' => ['nullable', 'string', 'max:160'],
            'titulo' => ['nullable', 'string', 'max:120'],
            'data' => [$serie ? 'nullable' : 'required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['required', 'date_format:H:i'],
            'observacao' => ['nullable', 'string', 'max:1000'],
            'cobrindo_colega' => ['nullable', 'string', 'max:120'],
        ];

        if ($comRepeticao) {
            $regras += [
                'dias_semana' => [($serie ? 'required' : 'required_if_accepted:repetir'), 'array'],
                'dias_semana.*' => ['integer', 'between:1,7'],
                'intervalo_semanas' => ['nullable', 'integer', 'between:1,4'],
                'data_fim' => ['nullable', 'date_format:Y-m-d', ...($serie ? [] : ['after_or_equal:data'])],
            ];
        }

        $dados = $request->validate($regras, [
            'dias_semana.required_if_accepted' => 'Escolha em quais dias da semana se repete.',
            'dias_semana.required' => 'Escolha em quais dias da semana se repete.',
        ], [
            'hora_inicio' => 'hora de início', 'hora_fim' => 'hora de término', 'lugar' => 'local',
            'cobrindo_colega' => 'colega', 'data_fim' => 'data final',
        ]);

        $tipo = TipoCompromisso::from($dados['tipo']);
        $dados['titulo'] = trim((string) ($dados['titulo'] ?? '')) ?: (trim((string) ($dados['lugar'] ?? '')) ?: $tipo->rotulo());
        $dados['bloqueia_agenda'] = $request->boolean('bloqueia_agenda');
        $dados['repetir'] = $serie || ($comRepeticao && $request->boolean('repetir'));

        return $dados;
    }

    private function mes(?string $valor): CarbonImmutable
    {
        if ($valor && preg_match('/^\d{4}-\d{2}$/', $valor)) {
            return CarbonImmutable::createFromFormat('!Y-m', $valor, DataLocal::fuso());
        }

        return DataLocal::hoje()->startOfMonth();
    }

    private function autorizar(Compromisso|CompromissoSerie $item): void
    {
        abort_unless($item->user_id === Auth::id(), 404);
    }
}

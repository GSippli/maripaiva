<?php

namespace App\Http\Controllers\Painel\Agenda;

use App\Enums\AcaoAuditoria;
use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\RegistroAuditoria;
use App\Models\TipoConsulta;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Agenda\CalculadoraHorarios;
use App\Services\Agenda\Exceptions\HorarioIndisponivel;
use App\Services\Agenda\GerenciarAgendamento;
use App\Services\Auditoria;
use App\Support\DataLocal;
use App\Support\Nome;
use App\Support\Telefone;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Agendamentos pela equipe: criar, ver, alterar/remarcar, mudar status e cancelar.
 */
class AgendamentoController extends Controller
{
    public function __construct(
        private AgendarConsulta $agendar,
        private GerenciarAgendamento $gerenciar,
        private CalculadoraHorarios $calculadora,
        private Auditoria $auditoria,
    ) {}

    public function create(Request $request): View
    {
        $paciente = $request->integer('paciente')
            ? Paciente::whereNull('anonimizado_em')->find($request->integer('paciente'))
            : null;

        return view('painel.agendamentos.form', $this->dadosFormulario() + [
            'agendamento' => null,
            'paciente' => $paciente,
            'data' => $request->query('data', DataLocal::hoje()->format('Y-m-d')),
            'hora' => $request->query('hora'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request, novo: true);

        $telefone = Telefone::normalizar($dados['telefone']);
        if (! $telefone) {
            throw ValidationException::withMessages(['telefone' => 'Informe um telefone válido com DDD.']);
        }

        [$tipo, $local, $inicio] = $this->horario($dados);

        // Paciente novo e agendamento na mesma transação: se o horário for recusado, nada fica gravado.
        $r = DB::transaction(function () use ($dados, $telefone, $tipo, $local, $inicio, $request) {
            if (! empty($dados['paciente_id'])) {
                $paciente = Paciente::whereNull('anonimizado_em')->where('telefone', $telefone)->find($dados['paciente_id']);
                if (! $paciente) {
                    throw ValidationException::withMessages(['paciente_id' => 'O paciente escolhido não tem esse telefone.']);
                }
            } else {
                if (blank($dados['nome'] ?? null)) {
                    throw ValidationException::withMessages(['nome' => 'Informe o nome do paciente.']);
                }
                $nome = Nome::normalizar($dados['nome']);
                // Evita duplicar: mesmo telefone e mesmo nome = mesmo paciente.
                $paciente = Paciente::whereNull('anonimizado_em')->where('telefone', $telefone)->get()
                    ->first(fn (Paciente $p) => mb_strtolower($p->nome) === mb_strtolower($nome))
                    ?? Paciente::create(['nome' => $nome, 'telefone' => $telefone]);
            }

            try {
                return $this->agendar->peloPainel(
                    $paciente, $tipo, $local, $inicio,
                    $dados['observacao'] ?? null,
                    $request->boolean('encaixe'),
                    $request->boolean('consentiu_whatsapp'),
                );
            } catch (HorarioIndisponivel) {
                throw $this->erroDeHorario($local, $tipo, $inicio);
            }
        });

        return redirect()->route('painel.agendamentos.show', $r['agendamento'])->with('status', 'Agendamento criado.');
    }

    public function show(Agendamento $agendamento): View
    {
        $agendamento->load(['paciente.aceites', 'tipoConsulta', 'local']);

        $this->auditoria->registrar(AcaoAuditoria::Visualizou, $agendamento, 'Abriu o agendamento');

        $historico = auth()->user()->can('ver-auditoria')
            ? RegistroAuditoria::with('usuario')
                ->where('auditavel_type', $agendamento->getMorphClass())
                ->where('auditavel_id', $agendamento->id)
                ->where('acao', '!=', AcaoAuditoria::Visualizou)
                ->latest('id')->limit(30)->get()
            : null;

        return view('painel.agendamentos.show', [
            'agendamento' => $agendamento,
            'historico' => $historico,
            'outros' => Agendamento::with('tipoConsulta')->where('paciente_id', $agendamento->paciente_id)
                ->whereKeyNot($agendamento->id)->latest('inicio')->limit(10)->get(),
            'consentiuWhatsapp' => $agendamento->paciente->consentiuWhatsapp(),
            'notificacoes' => $agendamento->notificacoes()->latest('id')->get(),
        ]);
    }

    public function edit(Agendamento $agendamento): View|RedirectResponse
    {
        if ($agendamento->status === StatusAgendamento::Cancelado) {
            return redirect()->route('painel.agendamentos.show', $agendamento)->with('status', 'Agendamento cancelado não pode ser alterado.');
        }

        $agendamento->load('paciente');
        $local = DataLocal::local($agendamento->inicio);

        return view('painel.agendamentos.form', $this->dadosFormulario() + [
            'agendamento' => $agendamento,
            'paciente' => $agendamento->paciente,
            'data' => $local->format('Y-m-d'),
            'hora' => $local->format('H:i'),
        ]);
    }

    public function update(Request $request, Agendamento $agendamento): RedirectResponse
    {
        if ($agendamento->status === StatusAgendamento::Cancelado) {
            abort(409, 'Agendamento cancelado não pode ser alterado.');
        }

        $dados = $this->validar($request, novo: false);
        [$tipo, $local, $inicio] = $this->horario($dados);

        try {
            $this->gerenciar->alterarPeloPainel($agendamento, $tipo, $local, $inicio, $dados['observacao'] ?? null, $request->boolean('encaixe'));
        } catch (HorarioIndisponivel) {
            throw $this->erroDeHorario($local, $tipo, $inicio, $agendamento->id);
        }

        return redirect()->route('painel.agendamentos.show', $agendamento)->with('status', 'Agendamento atualizado.');
    }

    public function status(Request $request, Agendamento $agendamento): RedirectResponse
    {
        $dados = $request->validate([
            'status' => ['required', Rule::in([
                StatusAgendamento::Agendado->value, StatusAgendamento::Confirmado->value,
                StatusAgendamento::Compareceu->value, StatusAgendamento::Faltou->value,
            ])],
        ]);

        $novo = StatusAgendamento::from($dados['status']);
        $this->gerenciar->mudarStatus($agendamento, $novo);

        return back()->with('status', $agendamento->paciente->nome.': '.$novo->rotulo().'.');
    }

    public function cancelar(Request $request, Agendamento $agendamento): RedirectResponse
    {
        $dados = $request->validate(['motivo' => ['nullable', 'string', 'max:200']]);

        $this->gerenciar->cancelar($agendamento, 'painel', $dados['motivo'] ?? null);

        return redirect()->route('painel.agendamentos.show', $agendamento)->with('status', 'Agendamento cancelado.');
    }

    /**
     * Pacientes com o telefone informado (para escolher no formulário).
     */
    public function pacientesPorTelefone(Request $request): JsonResponse
    {
        $telefone = Telefone::normalizar((string) $request->query('telefone'));

        if (! $telefone) {
            return response()->json(['pacientes' => []]);
        }

        return response()->json([
            'pacientes' => Paciente::whereNull('anonimizado_em')->where('telefone', $telefone)
                ->orderBy('nome')->get(['id', 'nome'])->map->only(['id', 'nome'])->values(),
        ]);
    }

    /**
     * Horários livres de um dia (sem as regras do paciente), para sugerir no formulário.
     */
    public function horariosLivres(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'tipo' => ['required', 'integer'],
            'local' => ['required', 'integer'],
            'data' => ['required', 'date_format:Y-m-d'],
            'ignorar' => ['nullable', 'integer'],
        ]);

        $tipo = TipoConsulta::findOrFail($dados['tipo']);
        $local = Local::findOrFail($dados['local']);
        $dia = CarbonImmutable::createFromFormat('!Y-m-d', $dados['data'], DataLocal::fuso());

        $horarios = $this->calculadora->horariosDoDia($tipo, $local, $dia, regrasPaciente: false, ignorarAgendamentoId: $dados['ignorar'] ?? null);

        return response()->json(['horarios' => array_map(fn (CarbonImmutable $h) => $h->format('H:i'), $horarios)]);
    }

    private function dadosFormulario(): array
    {
        return [
            'tipos' => TipoConsulta::with('locais')->orderBy('ordem')->orderBy('nome')->get(),
            'locais' => Local::orderBy('ordem')->orderBy('nome')->get(),
        ];
    }

    private function validar(Request $request, bool $novo): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate(array_merge($novo ? [
            'telefone' => ['required', 'string', 'max:30'],
            'paciente_id' => ['nullable', 'integer'],
            'nome' => ['nullable', 'string', 'min:3', 'max:120'],
        ] : [], [
            'tipo_consulta_id' => ['required', 'integer', Rule::exists('tipos_consulta', 'id')->where('tenant_id', $tenantId)],
            'local_id' => ['required', 'integer', Rule::exists('locais', 'id')->where('tenant_id', $tenantId)],
            'data' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]), [], [
            'tipo_consulta_id' => 'tipo de consulta',
            'local_id' => 'local',
            'observacao' => 'observação',
            'paciente_id' => 'paciente',
        ]);
    }

    /**
     * @return array{0: TipoConsulta, 1: Local, 2: CarbonImmutable}
     */
    private function horario(array $dados): array
    {
        $tipo = TipoConsulta::findOrFail($dados['tipo_consulta_id']);
        $local = Local::findOrFail($dados['local_id']);

        if (! $tipo->atendidoEm($local)) {
            throw ValidationException::withMessages(['tipo_consulta_id' => "“{$tipo->nome}” não é atendido em {$local->nome}."]);
        }

        return [$tipo, $local, CarbonImmutable::instance(DataLocal::paraUtc($dados['data'], $dados['hora']))];
    }

    /**
     * Explica por que o horário não está livre e pede confirmação de encaixe.
     */
    private function erroDeHorario(Local $local, TipoConsulta $tipo, CarbonImmutable $inicio, ?int $ignorar = null): ValidationException
    {
        $conflitos = $this->calculadora->conflitos($local, $inicio, $inicio->addMinutes($tipo->duracao_minutos), $ignorar);
        $motivos = [];

        foreach ($conflitos['agendamentos'] as $a) {
            $motivos[] = 'já existe consulta de '.$a->paciente->nome.' às '.DataLocal::local($a->inicio)->format('H:i');
        }
        foreach ($conflitos['compromissos'] as $c) {
            $motivos[] = 'a médica tem '.mb_strtolower($c->tipo->rotulo()).' das '.DataLocal::local($c->inicio)->format('H:i').' às '.DataLocal::local($c->fim)->format('H:i');
        }
        foreach ($conflitos['bloqueios'] as $b) {
            $motivos[] = 'há um bloqueio'.($b->motivo ? ' ('.$b->motivo.')' : '');
        }
        if (! $motivos) {
            $motivos[] = 'está fora do horário de atendimento deste local';
        }

        return ValidationException::withMessages([
            'hora' => 'Este horário não está livre: '.implode('; ', $motivos).'. Para marcar mesmo assim, marque “Encaixar mesmo assim” e salve de novo.',
        ]);
    }
}

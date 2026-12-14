<?php

namespace App\Http\Controllers\Publico;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\TermoPrivacidade;
use App\Models\TipoConsulta;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Agenda\CalculadoraHorarios;
use App\Services\Agenda\Exceptions\HorarioIndisponivel;
use App\Support\DataLocal;
use App\Support\Nome;
use App\Support\Telefone;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Agendamento pelo paciente, um passo por tela:
 * local → tipo → data → horário → telefone → paciente → revisar e confirmar.
 *
 * Os passos até o horário usam parâmetros na URL (o botão "voltar" do celular funciona).
 * A partir do telefone, os dados ficam na sessão.
 */
class AgendamentoController extends Controller
{
    private const DIAS_POR_PAGINA = 8;

    private const SESSAO = 'agendamento.rascunho';

    public function __construct(private CalculadoraHorarios $calculadora, private TenantAtual $tenantAtual) {}

    public function inicio(): RedirectResponse
    {
        $locais = $this->locaisDisponiveis();

        if ($locais->count() === 1) {
            return redirect()->route('agendar.tipo', ['local' => $locais->first()->id]);
        }

        return redirect()->route('agendar.local');
    }

    public function local(): View
    {
        return view('publico.agendar.local', ['locais' => $this->locaisDisponiveis()]);
    }

    public function tipo(Request $request): View|RedirectResponse
    {
        $local = $this->local_($request);
        $tipos = $this->tiposDisponiveis($local);

        if ($tipos->count() === 1) {
            return redirect()->route('agendar.data', ['local' => $local->id, 'tipo' => $tipos->first()->id]);
        }

        return view('publico.agendar.tipo', [
            'local' => $local,
            'tipos' => $tipos,
            'unicoLocal' => $this->locaisDisponiveis()->count() === 1,
        ]);
    }

    public function data(Request $request): View
    {
        $local = $this->local_($request);
        $tipo = $this->tipo_($request, $local);
        $pagina = max(1, (int) $request->query('pagina', 1));

        $dias = array_keys($this->calculadora->disponibilidade($tipo, $local, DataLocal::hoje(), DataLocal::hoje()->addYear()));
        $total = count($dias);
        $dias = array_slice($dias, ($pagina - 1) * self::DIAS_POR_PAGINA, self::DIAS_POR_PAGINA);

        return view('publico.agendar.data', [
            'local' => $local,
            'tipo' => $tipo,
            'dias' => array_map(fn ($d) => CarbonImmutable::parse($d, DataLocal::fuso()), $dias),
            'pagina' => $pagina,
            'temMais' => $total > $pagina * self::DIAS_POR_PAGINA,
            'pularTipo' => $this->tiposDisponiveis($local)->count() === 1,
        ]);
    }

    public function horario(Request $request): View|RedirectResponse
    {
        $local = $this->local_($request);
        $tipo = $this->tipo_($request, $local);
        $data = $this->dataDaUrl($request->query('data'));

        $horarios = $this->calculadora->horariosDoDia($tipo, $local, $data);

        if (! $horarios) {
            return redirect()->route('agendar.data', ['local' => $local->id, 'tipo' => $tipo->id])
                ->with('aviso', 'Não há mais horários livres neste dia. Por favor, escolha outra data.');
        }

        return view('publico.agendar.horario', compact('local', 'tipo', 'data', 'horarios'));
    }

    public function telefone(Request $request): View|RedirectResponse
    {
        $local = $this->local_($request);
        $tipo = $this->tipo_($request, $local);
        $inicio = $this->inicioDaUrl($request->query('inicio'));

        if (! $this->calculadora->estaLivre($tipo, $local, $inicio)) {
            return $this->horarioOcupado($local, $tipo, $inicio);
        }

        return view('publico.agendar.telefone', [
            'local' => $local, 'tipo' => $tipo, 'inicio' => $inicio,
            'telefone' => Telefone::formatar($request->session()->get(self::SESSAO.'.telefone')),
        ]);
    }

    public function salvarTelefone(Request $request): RedirectResponse
    {
        // Campo "armadilha" invisível: robôs costumam preenchê-lo.
        if (filled($request->input('site'))) {
            abort(422);
        }

        $local = $this->local_($request, 'input');
        $tipo = $this->tipo_($request, $local, 'input');
        $inicio = $this->inicioDaUrl($request->input('inicio'));

        $request->validate(['telefone' => ['required', 'string', 'max:30']]);
        $telefone = Telefone::normalizar($request->input('telefone'));

        if (! $telefone) {
            throw ValidationException::withMessages(['telefone' => 'Digite o número com DDD. Exemplo: (21) 99999-0000.']);
        }

        if (! $this->calculadora->estaLivre($tipo, $local, $inicio)) {
            return $this->horarioOcupado($local, $tipo, $inicio);
        }

        $request->session()->put(self::SESSAO, [
            'local' => $local->id,
            'tipo' => $tipo->id,
            'inicio' => $inicio->format('Y-m-d\TH:i'),
            'telefone' => $telefone,
        ]);

        return redirect()->route('agendar.paciente');
    }

    public function paciente(Request $request): View|RedirectResponse
    {
        $rascunho = $this->rascunho($request);

        if (! $rascunho) {
            return redirect()->route('agendar.inicio');
        }

        return view('publico.agendar.paciente', [
            'pacientes' => $this->pacientesDoTelefone($rascunho['telefone']),
            'telefone' => Telefone::formatar($rascunho['telefone']),
            'rascunho' => $rascunho,
        ]);
    }

    public function salvarPaciente(Request $request): RedirectResponse
    {
        $rascunho = $this->rascunho($request) ?? abort(419);
        $pacientes = $this->pacientesDoTelefone($rascunho['telefone']);

        $dados = $request->validate([
            'paciente' => ['nullable', 'string'],
            'nome' => ['nullable', 'string', 'max:120'],
        ]);

        $escolhido = $dados['paciente'] ?? 'novo';

        if ($escolhido !== 'novo') {
            if (! $pacientes->contains('id', (int) $escolhido)) {
                throw ValidationException::withMessages(['paciente' => 'Escolha uma das opções.']);
            }

            $request->session()->put(self::SESSAO.'.paciente_id', (int) $escolhido);
            $request->session()->forget(self::SESSAO.'.nome');
        } else {
            $nome = trim((string) ($dados['nome'] ?? ''));

            if (mb_strlen($nome) < 3 || ! str_contains($nome, ' ')) {
                throw ValidationException::withMessages(['nome' => 'Digite o nome completo do paciente (nome e sobrenome).']);
            }

            $request->session()->put(self::SESSAO.'.nome', Nome::normalizar($nome));
            $request->session()->forget(self::SESSAO.'.paciente_id');
        }

        return redirect()->route('agendar.revisar');
    }

    public function revisar(Request $request): View|RedirectResponse
    {
        $rascunho = $this->rascunho($request);

        if (! $rascunho || (empty($rascunho['paciente_id']) && empty($rascunho['nome']))) {
            return redirect()->route('agendar.inicio');
        }

        [$local, $tipo, $inicio] = $this->doRascunho($rascunho);

        $nome = ! empty($rascunho['paciente_id'])
            ? $this->pacientesDoTelefone($rascunho['telefone'])->firstWhere('id', $rascunho['paciente_id'])?->nomeParcial()
            : $rascunho['nome'];

        return view('publico.agendar.revisar', [
            'local' => $local, 'tipo' => $tipo, 'inicio' => $inicio, 'nome' => $nome,
            'telefone' => Telefone::formatar($rascunho['telefone']),
            'termo' => TermoPrivacidade::vigente(),
        ]);
    }

    public function confirmar(Request $request, AgendarConsulta $agendar): RedirectResponse
    {
        $rascunho = $this->rascunho($request) ?? abort(419);

        $request->validate([
            'aceite_privacidade' => ['accepted'],
            'aceite_whatsapp' => ['nullable', 'boolean'],
        ], ['aceite_privacidade.accepted' => 'Para agendar, é preciso ler e aceitar o termo de privacidade.']);

        [$local, $tipo, $inicio] = $this->doRascunho($rascunho);

        try {
            $resultado = $agendar->peloPaciente(
                $tipo, $local, $inicio, $rascunho['telefone'],
                $rascunho['paciente_id'] ?? null, $rascunho['nome'] ?? null,
                $request->boolean('aceite_whatsapp'),
            );
        } catch (HorarioIndisponivel $e) {
            return $this->horarioOcupado($local, $tipo, $inicio);
        }

        $request->session()->forget(self::SESSAO);
        $request->session()->regenerateToken();

        return redirect()->route('agendar.concluido')->with('agendamento_concluido', [
            'token' => $resultado['token'],
            'whatsapp' => $request->boolean('aceite_whatsapp'),
        ]);
    }

    public function concluido(Request $request): View|RedirectResponse
    {
        $concluido = $request->session()->get('agendamento_concluido');

        if (! $concluido) {
            return redirect()->route('inicio');
        }

        // Mantém na sessão caso a pessoa recarregue a página.
        $request->session()->reflash();

        $agendamento = Agendamento::with('local', 'tipoConsulta')
            ->where('token_gestao_hash', AgendarConsulta::hashToken($concluido['token']))
            ->firstOrFail();

        return view('publico.agendar.concluido', [
            'agendamento' => $agendamento,
            'link' => route('consulta.ver', $concluido['token']),
            'whatsapp' => $concluido['whatsapp'],
        ]);
    }

    public function privacidade(): View
    {
        return view('publico.privacidade', ['termo' => TermoPrivacidade::vigente()]);
    }

    // ------------------------------------------------------------------
    // Auxiliares
    // ------------------------------------------------------------------

    /** Locais ativos com pelo menos um tipo de consulta online e horários. */
    private function locaisDisponiveis(): Collection
    {
        return Local::ativos()->whereHas('horarios')->get()
            ->filter(fn (Local $l) => $this->tiposDisponiveis($l)->isNotEmpty())
            ->values();
    }

    private function tiposDisponiveis(Local $local): Collection
    {
        return TipoConsulta::ativos()->online()->with('locais')->get()
            ->filter(fn (TipoConsulta $t) => $t->atendidoEm($local))
            ->values();
    }

    private function local_(Request $request, string $origem = 'query'): Local
    {
        $id = $origem === 'query' ? $request->query('local') : $request->input('local');

        return Local::ativos()->whereKey((int) $id)->firstOr(fn () => abort(404));
    }

    private function tipo_(Request $request, Local $local, string $origem = 'query'): TipoConsulta
    {
        $id = $origem === 'query' ? $request->query('tipo') : $request->input('tipo');
        $tipo = TipoConsulta::ativos()->online()->with('locais')->whereKey((int) $id)->firstOr(fn () => abort(404));

        abort_unless($tipo->atendidoEm($local), 404);

        return $tipo;
    }

    private function dataDaUrl(?string $valor): CarbonImmutable
    {
        abort_unless(is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor), 404);

        return CarbonImmutable::createFromFormat('!Y-m-d', $valor, DataLocal::fuso()) ?: abort(404);
    }

    private function inicioDaUrl(?string $valor): CarbonImmutable
    {
        abort_unless(is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valor), 404);

        return CarbonImmutable::createFromFormat('Y-m-d\TH:i', $valor, DataLocal::fuso()) ?: abort(404);
    }

    private function rascunho(Request $request): ?array
    {
        $r = $request->session()->get(self::SESSAO);

        return is_array($r) && isset($r['local'], $r['tipo'], $r['inicio'], $r['telefone']) ? $r : null;
    }

    /** @return array{0: Local, 1: TipoConsulta, 2: CarbonImmutable} */
    private function doRascunho(array $rascunho): array
    {
        $local = Local::ativos()->whereKey($rascunho['local'])->firstOr(fn () => abort(404));
        $tipo = TipoConsulta::with('locais')->whereKey($rascunho['tipo'])->firstOr(fn () => abort(404));

        return [$local, $tipo, $this->inicioDaUrl($rascunho['inicio'])];
    }

    private function pacientesDoTelefone(string $telefone): Collection
    {
        return Paciente::where('telefone', $telefone)->whereNull('anonimizado_em')->orderBy('nome')->get();
    }

    private function horarioOcupado(Local $local, TipoConsulta $tipo, CarbonImmutable $inicio): RedirectResponse
    {
        return redirect()
            ->route('agendar.horario', ['local' => $local->id, 'tipo' => $tipo->id, 'data' => $inicio->format('Y-m-d')])
            ->with('aviso', 'Que pena: esse horário acabou de ser ocupado. Escolha outro, por favor.');
    }
}

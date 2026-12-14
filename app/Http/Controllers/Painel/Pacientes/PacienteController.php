<?php

namespace App\Http\Controllers\Painel\Pacientes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Services\Auditoria;
use App\Services\Lgpd\DadosDoPaciente;
use App\Support\Nome;
use App\Support\Telefone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pacientes (somente médico(a)): busca, correção e direitos do titular (LGPD).
 */
class PacienteController extends Controller
{
    public function __construct(private DadosDoPaciente $lgpd, private Auditoria $auditoria) {}

    public function index(Request $request): View
    {
        $busca = trim((string) $request->query('busca'));
        $telefone = preg_replace('/\D/', '', $busca);

        $pacientes = Paciente::whereNull('anonimizado_em')
            ->withCount('agendamentos')
            ->when($busca !== '', function ($q) use ($busca, $telefone) {
                $q->where(function ($q) use ($busca, $telefone) {
                    $q->where('nome', 'like', '%'.$busca.'%');
                    if (strlen($telefone) >= 4) {
                        $q->orWhere('telefone', 'like', '%'.$telefone.'%');
                    }
                });
            })
            ->orderBy('nome')
            ->paginate(25)
            ->withQueryString();

        return view('painel.pacientes.index', compact('pacientes', 'busca'));
    }

    public function show(Paciente $paciente): View
    {
        $paciente->load(['agendamentos' => fn ($q) => $q->with(['tipoConsulta', 'local'])->latest('inicio'), 'aceites.termo']);

        $this->auditoria->registrar(AcaoAuditoria::Visualizou, $paciente, 'Abriu o cadastro do paciente');

        return view('painel.pacientes.show', [
            'paciente' => $paciente,
            'consentiuWhatsapp' => $paciente->consentiuWhatsapp(),
        ]);
    }

    public function update(Request $request, Paciente $paciente): RedirectResponse
    {
        abort_if($paciente->anonimizado_em, 404);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'telefone' => ['required', 'string', 'max:30'],
        ]);

        $telefone = Telefone::normalizar($dados['telefone']);
        if (! $telefone) {
            throw ValidationException::withMessages(['telefone' => 'Informe um telefone válido com DDD.']);
        }

        $antes = ['nome' => $paciente->nome, 'telefone' => Telefone::mascarar($paciente->telefone)];
        $paciente->update(['nome' => Nome::normalizar($dados['nome']), 'telefone' => $telefone]);

        if ($paciente->wasChanged()) {
            $this->auditoria->registrar(AcaoAuditoria::Alterou, $paciente, 'Cadastro do paciente corrigido', [
                'antes' => $antes,
                'depois' => ['nome' => $paciente->nome, 'telefone' => Telefone::mascarar($paciente->telefone)],
            ]);
        }

        return back()->with('status', 'Cadastro atualizado.');
    }

    public function exportar(Paciente $paciente): Response
    {
        abort_if($paciente->anonimizado_em, 404);

        $json = json_encode($this->lgpd->exportar($paciente), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="paciente-'.$paciente->id.'-dados.json"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function revogarWhatsapp(Paciente $paciente): RedirectResponse
    {
        $this->lgpd->revogarWhatsapp($paciente, 'painel');

        return back()->with('status', 'O paciente não receberá mais mensagens pelo WhatsApp.');
    }

    public function anonimizar(Request $request, Paciente $paciente): RedirectResponse
    {
        $request->validate(['confirmacao' => ['required', 'in:EXCLUIR']], [
            'confirmacao.in' => 'Digite EXCLUIR para confirmar.',
            'confirmacao.required' => 'Digite EXCLUIR para confirmar.',
        ]);

        $this->lgpd->anonimizar($paciente);

        return redirect()->route('painel.pacientes.index')->with('status', 'Dados do paciente excluídos. O histórico da agenda foi mantido sem identificação.');
    }
}

<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Local;
use App\Models\TipoConsulta;
use App\Tenancy\TenantAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TipoConsultaController extends Controller
{
    public function index(): View
    {
        return view('painel.configuracoes.tipos.index', [
            'tipos' => TipoConsulta::with('locais')->orderBy('ordem')->orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('painel.configuracoes.tipos.form', [
            'tipo' => new TipoConsulta(['ativo' => true, 'agendamento_online' => true, 'duracao_minutos' => 30]),
            'locais' => Local::orderBy('ordem')->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$dados, $locais] = $this->validar($request);

        TipoConsulta::create($dados)->locais()->sync($locais);

        return redirect()->route('painel.configuracoes.tipos.index')->with('status', 'Tipo de consulta criado.');
    }

    public function edit(TipoConsulta $tipo): View
    {
        return view('painel.configuracoes.tipos.form', [
            'tipo' => $tipo->load('locais'),
            'locais' => Local::orderBy('ordem')->orderBy('nome')->get(),
        ]);
    }

    public function update(Request $request, TipoConsulta $tipo): RedirectResponse
    {
        [$dados, $locais] = $this->validar($request);

        $tipo->update($dados);
        $tipo->locais()->sync($locais);

        return redirect()->route('painel.configuracoes.tipos.index')->with('status', 'Tipo de consulta atualizado.');
    }

    public function destroy(TipoConsulta $tipo): RedirectResponse
    {
        if (Agendamento::where('tipo_consulta_id', $tipo->id)->exists()) {
            $tipo->update(['ativo' => false]);

            return back()->with('status', 'O tipo tem agendamentos no histórico, por isso foi apenas desativado.');
        }

        $tipo->delete();

        return redirect()->route('painel.configuracoes.tipos.index')->with('status', 'Tipo de consulta excluído.');
    }

    /**
     * @return array{0: array, 1: list<int>}
     */
    private function validar(Request $request): array
    {
        $tenantId = app(TenantAtual::class)->id();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'descricao' => ['nullable', 'string', 'max:255'],
            'duracao_minutos' => ['required', 'integer', 'min:5', 'max:480'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:999'],
            'locais' => ['nullable', 'array'],
            // Só aceita locais do próprio cliente (a tabela de vínculo não tem tenant_id).
            'locais.*' => ['integer', Rule::exists('locais', 'id')->where('tenant_id', $tenantId)],
        ]);

        return [
            [
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'] ?? null,
                'duracao_minutos' => $dados['duracao_minutos'],
                'ordem' => $dados['ordem'] ?? 0,
                'ativo' => $request->boolean('ativo'),
                'agendamento_online' => $request->boolean('agendamento_online'),
            ],
            array_map('intval', $dados['locais'] ?? []),
        ];
    }
}

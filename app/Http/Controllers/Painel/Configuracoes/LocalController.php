<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Local;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalController extends Controller
{
    public function index(): View
    {
        return view('painel.configuracoes.locais.index', [
            'locais' => Local::withCount('horarios')->orderBy('ordem')->orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('painel.configuracoes.locais.form', ['local' => new Local(['ativo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $local = Local::create($this->validar($request));

        return redirect()->route('painel.configuracoes.horarios.edit', $local)
            ->with('status', 'Local criado. Agora defina os horários de atendimento.');
    }

    public function edit(Local $local): View
    {
        return view('painel.configuracoes.locais.form', compact('local'));
    }

    public function update(Request $request, Local $local): RedirectResponse
    {
        $local->update($this->validar($request));

        return redirect()->route('painel.configuracoes.locais.index')->with('status', 'Local atualizado.');
    }

    public function destroy(Local $local): RedirectResponse
    {
        // Com histórico de agendamentos, apenas desativa (não perde o histórico).
        if (Agendamento::where('local_id', $local->id)->exists()) {
            $local->update(['ativo' => false]);

            return back()->with('status', 'O local tem agendamentos no histórico, por isso foi apenas desativado.');
        }

        $local->delete();

        return redirect()->route('painel.configuracoes.locais.index')->with('status', 'Local excluído.');
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:120'],
            'link_mapa' => ['nullable', 'url:https', 'max:500'],
            'instrucoes' => ['nullable', 'string', 'max:255'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        return $dados + ['ativo' => $request->boolean('ativo'), 'ordem' => $dados['ordem'] ?? 0];
    }
}

<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Bloqueio;
use App\Models\Local;
use App\Support\DataLocal;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bloqueios de agenda: férias, feriados, congressos.
 */
class BloqueioController extends Controller
{
    public function index(): View
    {
        return view('painel.configuracoes.bloqueios.index', [
            'bloqueios' => Bloqueio::with('local')->where('fim', '>=', now())->orderBy('inicio')->get(),
            'locais' => Local::orderBy('ordem')->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'data_inicio' => ['required', 'date_format:Y-m-d'],
            'hora_inicio' => ['nullable', 'date_format:H:i'],
            'data_fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'hora_fim' => ['nullable', 'date_format:H:i'],
            'local_id' => ['nullable', 'integer', Rule::exists('locais', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'motivo' => ['nullable', 'string', 'max:120'],
        ], [], ['data_inicio' => 'data de início', 'data_fim' => 'data de fim', 'hora_inicio' => 'hora de início', 'hora_fim' => 'hora de fim']);

        $inicio = DataLocal::paraUtc($dados['data_inicio'], $dados['hora_inicio'] ?? '00:00');

        // Sem hora de fim, o bloqueio vai até o fim do dia.
        $fim = isset($dados['hora_fim'])
            ? DataLocal::paraUtc($dados['data_fim'], $dados['hora_fim'])
            : CarbonImmutable::parse($dados['data_fim'], DataLocal::fuso())->addDay()->startOfDay()->utc();

        if ($fim->lessThanOrEqualTo($inicio)) {
            return back()->withInput()->withErrors(['hora_fim' => 'O fim precisa ser depois do início.']);
        }

        Bloqueio::create([
            'local_id' => $dados['local_id'] ?? null,
            'inicio' => $inicio,
            'fim' => $fim,
            'motivo' => $dados['motivo'] ?? null,
        ]);

        // Avisa (sem cancelar automaticamente) se já existem consultas marcadas no período.
        $afetados = Agendamento::ocupandoHorario()
            ->sobrepondo($inicio, $fim)
            ->when($dados['local_id'] ?? null, fn ($q, $local) => $q->where('local_id', $local))
            ->count();

        $mensagem = 'Bloqueio criado.';
        if ($afetados > 0) {
            $mensagem .= " Atenção: há {$afetados} consulta(s) marcada(s) nesse período. Elas NÃO foram canceladas; verifique na agenda.";
        }

        return redirect()->route('painel.configuracoes.bloqueios.index')->with('status', $mensagem);
    }

    public function destroy(Bloqueio $bloqueio): RedirectResponse
    {
        $bloqueio->delete();

        return redirect()->route('painel.configuracoes.bloqueios.index')->with('status', 'Bloqueio removido.');
    }
}

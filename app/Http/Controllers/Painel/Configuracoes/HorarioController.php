<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Grade semanal de atendimento de um local.
 */
class HorarioController extends Controller
{
    public function edit(Local $local): View
    {
        return view('painel.configuracoes.horarios.edit', [
            'local' => $local,
            'faixas' => $local->horarios->map(fn ($h) => [
                'dia_semana' => $h->dia_semana, 'inicio' => $h->inicio, 'fim' => $h->fim,
            ])->values(),
        ]);
    }

    public function update(Request $request, Local $local, Auditoria $auditoria): RedirectResponse
    {
        $dados = $request->validate([
            'faixas' => ['nullable', 'array', 'max:50'],
            'faixas.*.dia_semana' => ['required', 'integer', 'between:0,6'],
            'faixas.*.inicio' => ['required', 'date_format:H:i'],
            'faixas.*.fim' => ['required', 'date_format:H:i'],
        ], [], [
            'faixas.*.dia_semana' => 'dia da semana',
            'faixas.*.inicio' => 'início',
            'faixas.*.fim' => 'fim',
        ]);

        $faixas = collect($dados['faixas'] ?? [])->map(fn ($f) => [
            'dia_semana' => (int) $f['dia_semana'], 'inicio' => $f['inicio'], 'fim' => $f['fim'],
        ]);

        $this->validarFaixas($faixas->all());

        $antes = $local->horarios->map(fn ($h) => $this->texto($h->dia_semana, $h->inicio, $h->fim))->all();

        DB::transaction(function () use ($local, $faixas) {
            HorarioAtendimento::where('local_id', $local->id)->delete();

            foreach ($faixas as $faixa) {
                HorarioAtendimento::create($faixa + ['local_id' => $local->id]);
            }
        });

        $auditoria->registrar(AcaoAuditoria::Alterou, $local, 'Horários de atendimento: '.$local->nome, [
            'antes' => $antes,
            'depois' => $faixas->sortBy(['dia_semana', 'inicio'])->map(fn ($f) => $this->texto($f['dia_semana'], $f['inicio'], $f['fim']))->values()->all(),
        ]);

        return redirect()->route('painel.configuracoes.locais.index')->with('status', 'Horários de '.$local->nome.' salvos.');
    }

    /**
     * Fim depois do início e sem sobreposição no mesmo dia.
     */
    private function validarFaixas(array $faixas): void
    {
        $erros = [];

        foreach ($faixas as $i => $f) {
            if ($f['fim'] <= $f['inicio']) {
                $erros["faixas.{$i}.fim"] = 'O fim precisa ser depois do início.';
            }
        }

        foreach (collect($faixas)->groupBy('dia_semana') as $dia => $doDia) {
            $ordenadas = $doDia->sortBy('inicio')->values();

            for ($i = 1; $i < $ordenadas->count(); $i++) {
                if ($ordenadas[$i]['inicio'] < $ordenadas[$i - 1]['fim']) {
                    $erros['faixas'] = 'Há faixas sobrepostas em '.mb_strtolower(HorarioAtendimento::DIAS[$dia]).'.';
                }
            }
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    private function texto(int $dia, string $inicio, string $fim): string
    {
        return HorarioAtendimento::DIAS[$dia].' '.$inicio.'–'.$fim;
    }
}

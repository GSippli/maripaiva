<?php

namespace App\Http\Controllers\Painel;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Support\DataLocal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Consulta da auditoria (somente médico(a)): quem acessou e alterou o quê.
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
            'usuario' => ['nullable', 'integer'],
            'acao' => ['nullable', Rule::enum(AcaoAuditoria::class)],
        ]);

        $registros = RegistroAuditoria::with(['usuario', 'auditavel'])
            ->when($filtros['de'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', DataLocal::paraUtc($d)))
            ->when($filtros['ate'] ?? null, fn ($q, $d) => $q->where('created_at', '<', DataLocal::paraUtc($d)->addDay()))
            ->when($filtros['usuario'] ?? null, fn ($q, $u) => $q->where('user_id', $u))
            ->when($filtros['acao'] ?? null, fn ($q, $a) => $q->where('acao', $a))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('painel.auditoria.index', [
            'registros' => $registros,
            'filtros' => $filtros,
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'acoes' => AcaoAuditoria::cases(),
            'retencaoDias' => config('tenancy.auditoria_retencao_dias'),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\Auditoria;
use App\Tenancy\TenantAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Regras de agendamento online e textos/contatos exibidos aos pacientes.
 */
class RegrasController extends Controller
{
    public const CAMPOS = [
        'antecedencia_minima_horas', 'dias_maximos_futuro', 'cancelamento_limite_horas', 'intervalo_horarios_minutos',
        'texto_boas_vindas', 'texto_rodape', 'telefone_contato', 'whatsapp_contato', 'email_contato',
    ];

    public function edit(TenantAtual $tenantAtual): View
    {
        $tenant = $tenantAtual->obterOuFalhar();

        return view('painel.configuracoes.regras', [
            'valores' => collect(self::CAMPOS)->mapWithKeys(fn ($c) => [$c => $tenant->configuracao($c)])->all(),
        ]);
    }

    public function update(Request $request, TenantAtual $tenantAtual, Auditoria $auditoria): RedirectResponse
    {
        $dados = $request->validate([
            'antecedencia_minima_horas' => ['required', 'integer', 'min:0', 'max:720'],
            'dias_maximos_futuro' => ['required', 'integer', 'min:1', 'max:365'],
            'cancelamento_limite_horas' => ['required', 'integer', 'min:0', 'max:720'],
            'intervalo_horarios_minutos' => ['required', 'integer', 'in:10,15,20,30,45,60'],
            'texto_boas_vindas' => ['nullable', 'string', 'max:300'],
            'texto_rodape' => ['nullable', 'string', 'max:300'],
            'telefone_contato' => ['nullable', 'string', 'max:30'],
            'whatsapp_contato' => ['nullable', 'string', 'max:30'],
            'email_contato' => ['nullable', 'email', 'max:120'],
        ], [], [
            'antecedencia_minima_horas' => 'antecedência mínima',
            'dias_maximos_futuro' => 'limite de dias',
            'cancelamento_limite_horas' => 'prazo de cancelamento',
            'intervalo_horarios_minutos' => 'intervalo entre horários',
        ]);

        $tenant = $tenantAtual->obterOuFalhar();
        $antes = array_intersect_key($tenant->configuracoes ?? [], $dados);

        $tenant->update(['configuracoes' => array_merge($tenant->configuracoes ?? [], $dados)]);

        $auditoria->registrar(AcaoAuditoria::Alterou, $tenant, 'Regras de agendamento e textos', [
            'antes' => $antes,
            'depois' => $dados,
        ], tenant: $tenant);

        return redirect()->route('painel.configuracoes.regras.edit')->with('status', 'Regras salvas.');
    }
}

<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\TermoPrivacidade;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Termo de privacidade do cliente. Nunca é editado: cada alteração vira uma nova versão,
 * e cada aceite aponta para a versão que o paciente viu.
 */
class PrivacidadeController extends Controller
{
    public function edit(): View
    {
        $vigente = TermoPrivacidade::vigente();

        return view('painel.configuracoes.privacidade', [
            'vigente' => $vigente,
            'versoes' => TermoPrivacidade::withCount('aceites')->orderByDesc('versao')->get(),
        ]);
    }

    public function store(Request $request, Auditoria $auditoria): RedirectResponse
    {
        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:200', 'max:30000'],
        ], [], ['texto' => 'texto do termo']);

        $atual = TermoPrivacidade::vigente();

        if (trim($dados['texto']) === trim($atual->texto)) {
            return back()->with('status', 'O texto não mudou: nenhuma versão nova foi criada.');
        }

        $novo = TermoPrivacidade::create([
            'versao' => $atual->versao + 1,
            'texto' => trim($dados['texto']),
            'vigente_desde' => now(),
        ]);

        $auditoria->registrar(AcaoAuditoria::Criou, $novo, 'Nova versão do termo de privacidade: '.$novo->versao);

        return redirect()->route('painel.configuracoes.privacidade.edit')->with('status', "Versão {$novo->versao} publicada.");
    }
}

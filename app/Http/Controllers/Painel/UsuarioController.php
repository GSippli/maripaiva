<?php

namespace App\Http\Controllers\Painel;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Usuários do painel (somente médico(a)). A senha provisória aparece uma única vez.
 */
class UsuarioController extends Controller
{
    public function __construct(private Auditoria $auditoria) {}

    public function index(): View
    {
        return view('painel.usuarios.index', ['usuarios' => User::orderByDesc('ativo')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('painel.usuarios.form', ['usuario' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // O e-mail é único no sistema inteiro (login).
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'perfil' => ['required', Rule::enum(Perfil::class)],
        ], [], ['name' => 'nome']);

        $senha = Str::password(16, symbols: false);
        $usuario = User::create($dados + ['password' => $senha, 'ativo' => true]);

        $this->auditoria->registrar(AcaoAuditoria::Criou, $usuario, 'Usuário criado: '.$usuario->email.' ('.$usuario->perfil->rotulo().')');

        return redirect()->route('painel.usuarios.index')
            ->with('senha_provisoria', ['email' => $usuario->email, 'senha' => $senha]);
    }

    public function edit(User $usuario): View
    {
        return view('painel.usuarios.form', ['usuario' => $usuario]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'perfil' => ['required', Rule::enum(Perfil::class)],
            'ativo' => ['boolean'],
        ], [], ['name' => 'nome']);
        $dados['ativo'] = $request->boolean('ativo');

        $ehVoceMesmo = $usuario->is($request->user());
        if ($ehVoceMesmo && (! $dados['ativo'] || $dados['perfil'] !== Perfil::Medico->value)) {
            throw ValidationException::withMessages(['perfil' => 'Você não pode desativar o próprio acesso nem tirar seu perfil de médico(a).']);
        }

        $antes = ['nome' => $usuario->name, 'perfil' => $usuario->perfil->value, 'ativo' => $usuario->ativo];
        $usuario->update($dados);

        if ($usuario->wasChanged()) {
            $this->auditoria->registrar(AcaoAuditoria::Alterou, $usuario, 'Usuário alterado: '.$usuario->email, [
                'antes' => $antes,
                'depois' => ['nome' => $usuario->name, 'perfil' => $usuario->perfil->value, 'ativo' => $usuario->ativo],
            ]);
        }

        return redirect()->route('painel.usuarios.index')->with('status', 'Usuário atualizado.');
    }

    public function novaSenha(Request $request, User $usuario): RedirectResponse
    {
        abort_if($usuario->is($request->user()), 403, 'Use "Esqueci minha senha" para trocar a sua.');

        $senha = Str::password(16, symbols: false);
        $usuario->forceFill(['password' => $senha, 'remember_token' => Str::random(60)])->save();

        $this->auditoria->registrar(AcaoAuditoria::SenhaRedefinida, $usuario, 'Senha provisória gerada para '.$usuario->email);

        return redirect()->route('painel.usuarios.index')
            ->with('senha_provisoria', ['email' => $usuario->email, 'senha' => $senha]);
    }
}

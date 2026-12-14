<?php

namespace App\Http\Controllers\Painel\Acesso;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RegraSenha;
use Illuminate\View\View;

/**
 * "Esqueci minha senha" e redefinição por link enviado por e-mail.
 */
class SenhaController extends Controller
{
    public function formularioEsqueci(): View
    {
        return view('painel.acesso.esqueci-senha');
    }

    public function enviarLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        // A busca do usuário é filtrada pelo cliente atual (BelongsToTenant).
        Password::sendResetLink(['email' => mb_strtolower(trim($request->input('email'))), 'ativo' => true]);

        // Sempre a mesma resposta, exista ou não o e-mail (não revela quem tem conta).
        return back()->with('status', __('passwords.sent'));
    }

    public function formularioRedefinir(Request $request, string $token): View
    {
        return view('painel.acesso.redefinir-senha', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function redefinir(Request $request, Auditoria $auditoria): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', 'max:255', RegraSenha::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($request->input('email'))),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $usuario, string $senha) use ($auditoria) {
                $usuario->forceFill([
                    'password' => $senha,
                    'remember_token' => Str::random(60),
                ])->save();

                $auditoria->registrar(AcaoAuditoria::SenhaRedefinida, $usuario, 'Senha redefinida por e-mail', userId: $usuario->id);

                event(new PasswordReset($usuario));
            }
        );

        if ($status !== Password::PasswordReset) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', __($status));
    }
}

<?php

namespace App\Http\Controllers\Painel\Acesso;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auditoria;
use App\Tenancy\TenantAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Entrada e saída do painel, com proteção contra força bruta.
 */
class LoginController extends Controller
{
    /** Tentativas por e-mail + IP antes de bloquear. */
    private const MAX_TENTATIVAS = 5;

    /** Tentativas totais por IP (qualquer e-mail) em 10 minutos. */
    private const MAX_TENTATIVAS_IP = 20;

    public function __construct(private Auditoria $auditoria, private TenantAtual $tenantAtual) {}

    public function formulario(): View
    {
        return view('painel.acesso.login');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = mb_strtolower(trim($dados['email']));
        $chave = 'login:'.$this->tenantAtual->id().'|'.$email.'|'.$request->ip();
        $chaveIp = 'login-ip:'.$request->ip();

        foreach ([[$chave, self::MAX_TENTATIVAS], [$chaveIp, self::MAX_TENTATIVAS_IP]] as [$k, $max]) {
            if (RateLimiter::tooManyAttempts($k, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($k)]),
                ]);
            }
        }

        // A busca do usuário já é filtrada pelo cliente atual (BelongsToTenant):
        // um usuário de outro cliente não consegue entrar por este domínio.
        $credenciais = ['email' => $email, 'password' => $dados['password'], 'ativo' => true];

        if (! Auth::attempt($credenciais)) {
            RateLimiter::hit($chave, 60);
            RateLimiter::hit($chaveIp, 600);

            $this->auditoria->registrar(
                AcaoAuditoria::LoginFalhou,
                descricao: 'Tentativa de acesso com o e-mail '.$email,
                tenant: $this->tenantAtual->obterOuFalhar(),
            );

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();

        /** @var User $usuario */
        $usuario = Auth::user();
        $usuario->forceFill(['ultimo_acesso_em' => now()])->saveQuietly();

        $this->auditoria->registrar(AcaoAuditoria::Login, $usuario, 'Entrou no painel');

        return redirect()->intended(route('painel.inicio'));
    }

    public function sair(Request $request): RedirectResponse
    {
        if ($usuario = Auth::user()) {
            $this->auditoria->registrar(AcaoAuditoria::Logout, $usuario, 'Saiu do painel');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

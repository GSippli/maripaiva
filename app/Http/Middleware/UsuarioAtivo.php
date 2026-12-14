<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantAtual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Desconecta na hora um usuário que foi desativado enquanto estava logado.
 *
 * Também barra (defesa extra) um usuário de outro cliente: o login já é por cliente,
 * mas nenhuma tela do painel pode abrir com usuário e domínio de clientes diferentes.
 */
class UsuarioAtivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && $usuario->tenant_id !== app(TenantAtual::class)->id()) {
            abort(403);
        }

        if ($usuario && ! $usuario->ativo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Seu acesso foi desativado.']);
        }

        return $next($request);
    }
}

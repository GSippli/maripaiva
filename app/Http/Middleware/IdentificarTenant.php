<?php

namespace App\Http\Middleware;

use App\Models\TenantDomain;
use App\Tenancy\Tema;
use App\Tenancy\TenantAtual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifica o cliente (tenant) pelo domínio acessado.
 *
 * Domínio desconhecido ou cliente inativo => 404, sem revelar nada.
 */
class IdentificarTenant
{
    public function __construct(private TenantAtual $tenantAtual) {}

    public function handle(Request $request, Closure $next): Response
    {
        $dominio = TenantDomain::query()
            ->with('tenant.dominios')
            ->where('dominio', TenantDomain::normalizar($request->getHost()))
            ->first();

        $tenant = $dominio?->tenant;

        abort_if($tenant === null || ! $tenant->ativo, 404);

        $this->tenantAtual->definir($tenant);

        View::share('tenant', $tenant);
        View::share('tema', new Tema($tenant));

        return $next($request);
    }
}

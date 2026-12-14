<?php

use App\Http\Middleware\CabecalhosSeguranca;
use App\Http\Middleware\IdentificarTenant;
use App\Http\Middleware\UsuarioAtivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            // HTTPS obrigatório (produção) e cabeçalhos de segurança.
            CabecalhosSeguranca::class,
            // Toda rota web pertence a um cliente (tenant), identificado pelo domínio.
            IdentificarTenant::class,
        ]);

        // Atrás de um proxy (ex.: Render da demonstração), confiar nele para reconhecer HTTPS.
        // Na HostGator não é necessário: deixe TRUSTED_PROXIES vazio.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->alias(['ativo' => UsuarioAtivo::class]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('painel.inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

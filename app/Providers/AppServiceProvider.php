<?php

namespace App\Providers;

use App\Models\User;
use App\Services\WhatsApp\CanalWhatsApp;
use App\Services\WhatsApp\LogWhatsApp;
use App\Services\WhatsApp\MetaCloudWhatsApp;
use App\Tenancy\TenantAtual;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // WhatsApp: driver escolhido no .env (log = simulado, meta = API oficial).
        $this->app->bind(CanalWhatsApp::class, fn () => match (config('whatsapp.driver')) {
            'meta' => new MetaCloudWhatsApp(config('whatsapp.meta')),
            default => new LogWhatsApp,
        });

        // Cliente atual: zerado a cada requisição e a cada job da fila.
        $this->app->scoped(TenantAtual::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Em produção, todos os links gerados usam HTTPS.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Limites de uso das páginas públicas (proteção contra robôs e varredura de telefones).
        RateLimiter::for('agendamento-telefone', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('agendamento-confirmar', fn (Request $r) => [
            Limit::perMinute(5)->by($r->ip()),
            Limit::perDay(30)->by($r->ip()),
        ]);
        RateLimiter::for('consulta-link', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));

        // Endereços em português: /novo e /editar.
        Route::resourceVerbs(['create' => 'novo', 'edit' => 'editar']);

        // Permissões por perfil.
        // Secretária: apenas a agenda. Médico(a): acesso total.
        Gate::define('usar-agenda', fn (User $u) => $u->ativo);
        Gate::define('configurar', fn (User $u) => $u->ehMedico());
        Gate::define('gerenciar-pacientes', fn (User $u) => $u->ehMedico());
        Gate::define('gerenciar-usuarios', fn (User $u) => $u->ehMedico());
        Gate::define('ver-auditoria', fn (User $u) => $u->ehMedico());
        Gate::define('agenda-pessoal', fn (User $u) => $u->ehMedico());
    }
}

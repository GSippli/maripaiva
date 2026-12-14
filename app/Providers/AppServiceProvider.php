<?php

namespace App\Providers;

use App\Tenancy\TenantAtual;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cliente atual: zerado a cada requisição e a cada job da fila.
        $this->app->scoped(TenantAtual::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

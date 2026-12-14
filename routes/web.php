<?php

use App\Http\Controllers\Painel\Acesso\LoginController;
use App\Http\Controllers\Painel\Acesso\SenhaController;
use App\Http\Controllers\Painel\Configuracoes\BloqueioController;
use App\Http\Controllers\Painel\Configuracoes\HorarioController;
use App\Http\Controllers\Painel\Configuracoes\LocalController;
use App\Http\Controllers\Painel\Configuracoes\RegrasController;
use App\Http\Controllers\Painel\Configuracoes\TipoConsultaController;
use Illuminate\Support\Facades\Route;

/*
| Todas as rotas abaixo passam pelo middleware IdentificarTenant (bootstrap/app.php):
| o cliente é definido pelo domínio acessado.
*/

// ---------------------------------------------------------------------
// Área pública (pacientes)
// ---------------------------------------------------------------------
Route::view('/', 'publico.inicio')->name('inicio');

// ---------------------------------------------------------------------
// Painel (médico e secretária)
// ---------------------------------------------------------------------
Route::prefix('painel')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('entrar', [LoginController::class, 'formulario'])->name('login');
        Route::post('entrar', [LoginController::class, 'entrar']);

        Route::get('esqueci-senha', [SenhaController::class, 'formularioEsqueci'])->name('password.request');
        Route::post('esqueci-senha', [SenhaController::class, 'enviarLink'])
            ->middleware('throttle:5,10')->name('password.email');

        Route::get('redefinir-senha/{token}', [SenhaController::class, 'formularioRedefinir'])->name('password.reset');
        Route::post('redefinir-senha', [SenhaController::class, 'redefinir'])
            ->middleware('throttle:10,10')->name('password.update');
    });

    Route::middleware(['auth', 'ativo'])->group(function () {
        Route::post('sair', [LoginController::class, 'sair'])->name('logout');

        // A agenda completa chega na etapa 5.
        Route::view('/', 'painel.inicio')->name('painel.inicio');

        // Configurações da agenda: somente médico(a).
        Route::prefix('configuracoes')->name('painel.configuracoes.')->middleware('can:configurar')->group(function () {
            Route::view('/', 'painel.configuracoes.index')->name('index');

            Route::resource('locais', LocalController::class)->except('show')
                ->parameters(['locais' => 'local']);
            Route::resource('tipos', TipoConsultaController::class)->except('show')
                ->parameters(['tipos' => 'tipo']);

            Route::get('locais/{local}/horarios', [HorarioController::class, 'edit'])->name('horarios.edit');
            Route::put('locais/{local}/horarios', [HorarioController::class, 'update'])->name('horarios.update');

            Route::get('bloqueios', [BloqueioController::class, 'index'])->name('bloqueios.index');
            Route::post('bloqueios', [BloqueioController::class, 'store'])->name('bloqueios.store');
            Route::delete('bloqueios/{bloqueio}', [BloqueioController::class, 'destroy'])->name('bloqueios.destroy');

            Route::get('regras', [RegrasController::class, 'edit'])->name('regras.edit');
            Route::put('regras', [RegrasController::class, 'update'])->name('regras.update');
        });
    });
});

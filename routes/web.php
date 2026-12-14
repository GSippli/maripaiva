<?php

use App\Http\Controllers\Painel\Acesso\LoginController;
use App\Http\Controllers\Painel\Acesso\SenhaController;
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
    });
});

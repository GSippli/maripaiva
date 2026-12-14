<?php

use App\Http\Controllers\Painel\Acesso\LoginController;
use App\Http\Controllers\Painel\Acesso\SenhaController;
use App\Http\Controllers\Painel\Agenda\AgendaController;
use App\Http\Controllers\Painel\Agenda\AgendamentoController as PainelAgendamentoController;
use App\Http\Controllers\Painel\Configuracoes\BloqueioController;
use App\Http\Controllers\Painel\Configuracoes\HorarioController;
use App\Http\Controllers\Painel\Configuracoes\LocalController;
use App\Http\Controllers\Painel\Configuracoes\RegrasController;
use App\Http\Controllers\Painel\Configuracoes\TipoConsultaController;
use App\Http\Controllers\Publico\AgendamentoController;
use App\Http\Controllers\Publico\ConsultaController;
use Illuminate\Support\Facades\Route;

/*
| Todas as rotas abaixo passam pelo middleware IdentificarTenant (bootstrap/app.php):
| o cliente é definido pelo domínio acessado.
*/

// ---------------------------------------------------------------------
// Área pública (pacientes)
// ---------------------------------------------------------------------
Route::view('/', 'publico.inicio')->name('inicio');
Route::get('privacidade', [AgendamentoController::class, 'privacidade'])->name('privacidade');

// Agendamento (um passo por tela)
Route::prefix('agendar')->name('agendar.')->controller(AgendamentoController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('local', 'local')->name('local');
    Route::get('tipo', 'tipo')->name('tipo');
    Route::get('data', 'data')->name('data');
    Route::get('horario', 'horario')->name('horario');
    Route::get('telefone', 'telefone')->name('telefone');
    Route::post('telefone', 'salvarTelefone')->middleware('throttle:agendamento-telefone')->name('telefone.salvar');
    Route::get('paciente', 'paciente')->name('paciente');
    Route::post('paciente', 'salvarPaciente')->name('paciente.salvar');
    Route::get('revisar', 'revisar')->name('revisar');
    Route::post('confirmar', 'confirmar')->middleware('throttle:agendamento-confirmar')->name('confirmar');
    Route::get('concluido', 'concluido')->name('concluido');
});

// Link seguro do paciente (cancelar / remarcar)
Route::prefix('consulta/{token}')->name('consulta.')->controller(ConsultaController::class)
    ->middleware('throttle:consulta-link')->group(function () {
        Route::get('/', 'ver')->name('ver');
        Route::get('cancelar', 'confirmarCancelamento')->name('cancelar');
        Route::post('cancelar', 'cancelar')->name('cancelar.salvar');
        Route::get('remarcar', 'remarcar')->name('remarcar');
        Route::post('remarcar', 'salvarRemarcacao')->name('remarcar.salvar');
        Route::get('calendario.ics', 'calendario')->name('calendario');
    });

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

        // Agenda (médico e secretária).
        Route::middleware('can:usar-agenda')->group(function () {
            Route::get('/', [AgendaController::class, 'index'])->name('painel.inicio');

            Route::prefix('agendamentos')->name('painel.agendamentos.')->controller(PainelAgendamentoController::class)->group(function () {
                Route::get('novo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('pacientes-por-telefone', 'pacientesPorTelefone')->middleware('throttle:60,1')->name('pacientes');
                Route::get('horarios-livres', 'horariosLivres')->middleware('throttle:120,1')->name('horarios');
                Route::get('{agendamento}', 'show')->name('show');
                Route::get('{agendamento}/editar', 'edit')->name('edit');
                Route::put('{agendamento}', 'update')->name('update');
                Route::patch('{agendamento}/status', 'status')->name('status');
                Route::post('{agendamento}/cancelar', 'cancelar')->name('cancelar');
            });
        });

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

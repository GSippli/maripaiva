<?php

use App\Http\Controllers\Painel\Acesso\LoginController;
use App\Http\Controllers\Painel\Acesso\SenhaController;
use App\Http\Controllers\Painel\Agenda\AgendaController;
use App\Http\Controllers\Painel\Agenda\AgendamentoController as PainelAgendamentoController;
use App\Http\Controllers\Painel\AgendaPessoal\CalendarioController;
use App\Http\Controllers\Painel\AgendaPessoal\CompromissoController;
use App\Http\Controllers\Painel\AuditoriaController;
use App\Http\Controllers\Painel\Configuracoes\BloqueioController;
use App\Http\Controllers\Painel\Configuracoes\HorarioController;
use App\Http\Controllers\Painel\Configuracoes\LocalController;
use App\Http\Controllers\Painel\Configuracoes\MarcaController;
use App\Http\Controllers\Painel\Configuracoes\PrivacidadeController;
use App\Http\Controllers\Painel\Configuracoes\RegrasController;
use App\Http\Controllers\Painel\Configuracoes\TipoConsultaController;
use App\Http\Controllers\Painel\Pacientes\PacienteController;
use App\Http\Controllers\Painel\UsuarioController;
use App\Http\Controllers\Publico\AgendamentoController;
use App\Http\Controllers\Publico\AplicativoController;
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
// Aplicativo instalável (PWA) e arquivos da marca do cliente
Route::controller(AplicativoController::class)->name('aplicativo.')->group(function () {
    Route::get('manifest.webmanifest', 'manifesto')->name('manifesto');
    Route::get('marca/logo', 'logo')->name('logo');
    Route::get('marca/icone.svg', 'iconeSvg')->name('icone-svg');
    Route::get('marca/icone-{tamanho}.png', 'icone')->whereIn('tamanho', ['180', '192', '512'])->name('icone');
    Route::get('offline', 'offline')->name('offline');
});

// Calendário privado da médica para assinar no celular (sem login, protegido pelo token).
Route::get('calendario/{token}.ics', [CalendarioController::class, 'feed'])->middleware('throttle:30,1')->name('calendario.feed');

Route::prefix('consulta/{token}')->name('consulta.')->controller(ConsultaController::class)
    ->middleware('throttle:consulta-link')->group(function () {
        Route::get('/', 'ver')->name('ver');
        Route::get('cancelar', 'confirmarCancelamento')->name('cancelar');
        Route::post('cancelar', 'cancelar')->name('cancelar.salvar');
        Route::get('remarcar', 'remarcar')->name('remarcar');
        Route::post('remarcar', 'salvarRemarcacao')->name('remarcar.salvar');
        Route::get('calendario.ics', 'calendario')->name('calendario');
        Route::post('whatsapp/parar', 'pararWhatsapp')->name('whatsapp.parar');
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

        // Agenda pessoal (plantões e compromissos): somente a própria médica.
        Route::prefix('agenda-pessoal')->name('painel.agenda-pessoal.')->middleware('can:agenda-pessoal')->group(function () {
            Route::controller(CalendarioController::class)->group(function () {
                Route::get('celular', 'mostrar')->name('calendario');
                Route::post('celular', 'gerar')->name('calendario.gerar');
                Route::delete('celular', 'desligar')->name('calendario.desligar');
            });
            Route::controller(CompromissoController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('novo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('repeticoes/{serie}/editar', 'editarSerie')->name('serie.edit');
                Route::put('repeticoes/{serie}', 'atualizarSerie')->name('serie.update');
                Route::post('repeticoes/{serie}/encerrar', 'encerrarSerie')->name('serie.encerrar');
                Route::get('{compromisso}', 'show')->name('show');
                Route::get('{compromisso}/editar', 'edit')->name('edit');
                Route::put('{compromisso}', 'update')->name('update');
                Route::delete('{compromisso}', 'destroy')->name('destroy');
                Route::post('{compromisso}/repassar', 'repassar')->name('repassar');
                Route::delete('{compromisso}/repassar', 'desfazerRepasse')->name('repassar.desfazer');
            });
        });

        // Pacientes e LGPD: somente médico(a).
        Route::prefix('pacientes')->name('painel.pacientes.')->middleware('can:gerenciar-pacientes')
            ->controller(PacienteController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{paciente}', 'show')->name('show');
                Route::put('{paciente}', 'update')->name('update');
                Route::get('{paciente}/exportar', 'exportar')->name('exportar');
                Route::post('{paciente}/revogar-whatsapp', 'revogarWhatsapp')->name('revogar-whatsapp');
                Route::delete('{paciente}', 'anonimizar')->name('anonimizar');
            });

        Route::get('auditoria', [AuditoriaController::class, 'index'])->middleware('can:ver-auditoria')->name('painel.auditoria.index');

        Route::prefix('usuarios')->name('painel.usuarios.')->middleware('can:gerenciar-usuarios')
            ->controller(UsuarioController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('novo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{usuario}/editar', 'edit')->name('edit');
                Route::put('{usuario}', 'update')->name('update');
                Route::post('{usuario}/nova-senha', 'novaSenha')->name('nova-senha');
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

            Route::get('marca', [MarcaController::class, 'edit'])->name('marca.edit');
            Route::post('marca', [MarcaController::class, 'update'])->name('marca.update');
            Route::delete('marca/logo', [MarcaController::class, 'removerLogo'])->name('marca.logo.destroy');

            Route::get('privacidade', [PrivacidadeController::class, 'edit'])->name('privacidade.edit');
            Route::post('privacidade', [PrivacidadeController::class, 'store'])->name('privacidade.store');

            Route::get('regras', [RegrasController::class, 'edit'])->name('regras.edit');
            Route::put('regras', [RegrasController::class, 'update'])->name('regras.update');
        });
    });
});

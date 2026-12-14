<?php

use App\Agendador\Periodicidade;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Agendador
|--------------------------------------------------------------------------
|
| Acionado pelo cron do cPanel: php artisan schedule:run
| O cron pode rodar a cada 1, 5 ou 15 minutos. Por isso as tarefas são
| verificadas a cada execução (everyMinute) e controladas por Periodicidade,
| nunca por horário exato.
*/

// Limpeza da auditoria (LGPD): uma vez por dia.
Schedule::command('auditoria:limpar')
    ->everyMinute()
    ->when(fn () => Periodicidade::deveRodar('auditoria:limpar', minutos: 24 * 60))
    ->withoutOverlapping();

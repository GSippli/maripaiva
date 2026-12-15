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

// Repetições de plantões e compromissos: completa os próximos meses uma vez por dia.
Schedule::command('agenda:estender-repeticoes')
    ->everyMinute()
    ->when(fn () => Periodicidade::deveRodar('agenda:estender-repeticoes', minutos: 24 * 60))
    ->withoutOverlapping();

// Lembretes de WhatsApp da véspera: verifica a cada ~10 minutos (idempotente).
Schedule::command('whatsapp:lembretes')
    ->everyMinute()
    ->when(fn () => Periodicidade::deveRodar('whatsapp:lembretes', minutos: 10))
    ->withoutOverlapping();

// Fila (driver "database"): processa o que houver e termina. Sem processo contínuo.
// --max-time menor que 1 minuto para não acumular execuções quando o cron é a cada minuto.
Schedule::command('queue:work --stop-when-empty --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5);

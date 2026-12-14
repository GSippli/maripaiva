<?php

namespace App\Agendador;

use Illuminate\Support\Facades\Cache;

/**
 * Controla tarefas periódicas de forma independente da frequência do cron.
 *
 * Na hospedagem compartilhada o cron pode rodar a cada 1, 5 ou 15 minutos (ou em
 * minutos "quebrados"). Em vez de agendar para um horário exato (ex.: "00:00"), que
 * poderia ser perdido, a tarefa é verificada a cada execução do agendador e roda
 * se o intervalo mínimo desde a última execução já passou.
 *
 * Uso em routes/console.php:
 *   Schedule::command('auditoria:limpar')->everyMinute()
 *       ->when(fn () => Periodicidade::deveRodar('auditoria:limpar', minutos: 24 * 60));
 */
class Periodicidade
{
    public static function deveRodar(string $tarefa, int $minutos): bool
    {
        // Cache::add só grava se a chave não existir: funciona como "trava" com validade.
        return Cache::add('periodicidade:'.$tarefa, now()->toIso8601String(), $minutos * 60);
    }

    /**
     * Libera a tarefa para rodar de novo na próxima execução (ex.: após falha).
     */
    public static function liberar(string $tarefa): void
    {
        Cache::forget('periodicidade:'.$tarefa);
    }
}

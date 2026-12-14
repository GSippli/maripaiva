<?php

namespace App\Console\Commands;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Tenant;
use App\Services\Notificacoes\NotificadorAgendamento;
use App\Tenancy\TenantAtual;
use Illuminate\Console\Command;

/**
 * Lembretes da véspera por WhatsApp.
 *
 * Trabalha por janela, não por minuto exato: a partir do horário configurado
 * (padrão 10:00), qualquer execução no dia procura as consultas de amanhã que ainda
 * não receberam lembrete. Funciona com cron a cada 1, 5 ou 15 minutos e não duplica.
 */
class EnviarLembretes extends Command
{
    protected $signature = 'whatsapp:lembretes';

    protected $description = 'Coloca na fila os lembretes de WhatsApp das consultas de amanhã';

    public function handle(TenantAtual $tenantAtual, NotificadorAgendamento $notificador): int
    {
        $total = 0;

        foreach (Tenant::where('ativo', true)->get() as $tenant) {
            $total += $tenantAtual->executarComo($tenant, function (Tenant $tenant) use ($notificador) {
                if (! $tenant->configuracao('whatsapp.ativo', true)) {
                    return 0;
                }

                $agora = now($tenant->fuso());
                if ($agora->format('H:i') < (string) $tenant->configuracao('whatsapp.lembrete_a_partir_das', '10:00')) {
                    return 0;
                }

                $amanha = $agora->copy()->startOfDay()->addDay();
                $quantos = 0;

                Agendamento::with('paciente')
                    ->whereIn('status', [StatusAgendamento::Agendado, StatusAgendamento::Confirmado])
                    ->where('inicio', '>=', $amanha->copy()->utc())
                    ->where('inicio', '<', $amanha->copy()->addDay()->utc())
                    ->chunkById(100, function ($lote) use ($notificador, &$quantos) {
                        foreach ($lote as $agendamento) {
                            $n = $notificador->agendarLembrete($agendamento);
                            $quantos += $n?->wasRecentlyCreated ? 1 : 0;
                        }
                    });

                return $quantos;
            });
        }

        $this->info("Lembretes colocados na fila: {$total}");

        return self::SUCCESS;
    }
}

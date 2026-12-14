<?php

namespace App\Jobs;

use App\Enums\StatusNotificacao;
use App\Models\Notificacao;
use App\Models\Tenant;
use App\Services\Notificacoes\NotificadorAgendamento;
use App\Tenancy\TenantAtual;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Envia uma notificação (fila "database", processada pelo agendador).
 * Fora de uma requisição não há domínio: o cliente é definido explicitamente.
 */
class EnviarNotificacao implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Espera entre tentativas (segundos). Com cron a cada 15 min, a espera real pode ser maior. */
    public array $backoff = [120, 900];

    public function __construct(public int $tenantId, public int $notificacaoId) {}

    public function handle(TenantAtual $tenantAtual, NotificadorAgendamento $notificador): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            return;
        }

        $tenantAtual->executarComo($tenant, function () use ($notificador) {
            $notificacao = Notificacao::find($this->notificacaoId);

            if ($notificacao) {
                $notificador->enviar($notificacao);
            }
        });
    }

    public function failed(?Throwable $erro): void
    {
        $tenant = Tenant::find($this->tenantId);

        if ($tenant) {
            app(TenantAtual::class)->executarComo($tenant, fn () => Notificacao::whereKey($this->notificacaoId)
                ->where('status', StatusNotificacao::Pendente)
                ->update(['status' => StatusNotificacao::Falhou]));
        }
    }
}

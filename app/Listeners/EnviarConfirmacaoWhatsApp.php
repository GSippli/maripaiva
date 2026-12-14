<?php

namespace App\Listeners;

use App\Events\AgendamentoCriado;
use App\Events\AgendamentoRemarcado;
use App\Services\Notificacoes\NotificadorAgendamento;

/**
 * Ao criar ou remarcar: confirmação por WhatsApp (se o paciente consentiu).
 * Só cria a notificação e põe na fila; o envio acontece depois do commit.
 */
class EnviarConfirmacaoWhatsApp
{
    public function __construct(private NotificadorAgendamento $notificador) {}

    public function handle(AgendamentoCriado|AgendamentoRemarcado $evento): void
    {
        $this->notificador->agendarConfirmacao($evento->agendamento->refresh());
    }
}

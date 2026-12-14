<?php

namespace App\Events;

use App\Models\Agendamento;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Disparado após o commit no banco. Usado pelas notificações (WhatsApp).
 */
class AgendamentoRemarcado
{
    use Dispatchable;

    public function __construct(public Agendamento $agendamento) {}
}

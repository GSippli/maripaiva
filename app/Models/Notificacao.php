<?php

namespace App\Models;

use App\Enums\StatusNotificacao;
use App\Enums\TipoNotificacao;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensagem ao paciente (WhatsApp). Não guarda o texto nem o telefone: só o necessário
 * para saber o que foi enviado, quando e com qual resultado.
 */
class Notificacao extends Model
{
    use BelongsToTenant;

    protected $table = 'notificacoes';

    /** Valores padrão (iguais aos do banco), para o modelo recém-criado já tê-los. */
    protected $attributes = ['canal' => 'whatsapp', 'status' => 'pendente', 'tentativas' => 0];

    protected $fillable = ['agendamento_id', 'tipo', 'canal', 'referencia', 'status', 'tentativas', 'mensagem_id', 'erro', 'enviado_em'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoNotificacao::class,
            'status' => StatusNotificacao::class,
            'enviado_em' => 'datetime',
        ];
    }

    public function agendamento(): BelongsTo
    {
        return $this->belongsTo(Agendamento::class);
    }
}

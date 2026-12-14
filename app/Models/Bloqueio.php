<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Período sem atendimento (férias, feriado, congresso). Datas em UTC.
 *
 * @property CarbonImmutable $inicio
 * @property CarbonImmutable $fim
 * @property int|null $local_id null = todos os locais
 */
class Bloqueio extends Model
{
    use Auditavel, BelongsToTenant, HasFactory;

    protected $fillable = ['local_id', 'inicio', 'fim', 'motivo'];

    protected function casts(): array
    {
        return ['inicio' => 'immutable_datetime', 'fim' => 'immutable_datetime'];
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    public function descricaoAuditoria(): string
    {
        return 'Bloqueio: '.($this->motivo ?: 'sem motivo');
    }
}

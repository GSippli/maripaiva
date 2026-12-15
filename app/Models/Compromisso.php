<?php

namespace App\Models;

use App\Enums\TipoCompromisso;
use App\Models\Concerns\Auditavel;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Plantão ou compromisso da agenda pessoal. Datas em UTC.
 *
 * @property CarbonImmutable $inicio
 * @property CarbonImmutable $fim
 */
class Compromisso extends Model
{
    use Auditavel, BelongsToTenant;

    protected $fillable = [
        'user_id', 'serie_id', 'data_original', 'editado', 'tipo', 'titulo', 'lugar', 'inicio', 'fim',
        'bloqueia_agenda', 'observacao', 'cobrindo_colega', 'repassado_para', 'repassado_contato', 'repassado_em', 'cancelado_em',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCompromisso::class,
            'data_original' => 'immutable_date',
            'inicio' => 'immutable_datetime',
            'fim' => 'immutable_datetime',
            'repassado_em' => 'immutable_datetime',
            'cancelado_em' => 'immutable_datetime',
            'editado' => 'boolean',
            'bloqueia_agenda' => 'boolean',
        ];
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(CompromissoSerie::class, 'serie_id');
    }

    /** Ocorrências que aparecem na agenda (não removidas). */
    public function scopeAtivos(Builder $q): Builder
    {
        return $q->whereNull('cancelado_em');
    }

    /** Ocupam o horário da médica: impedem consultas nesse período. */
    public function scopeBloqueando(Builder $q): Builder
    {
        return $q->ativos()->where('bloqueia_agenda', true)->whereNull('repassado_para');
    }

    public function scopeSobrepondo(Builder $q, CarbonImmutable $inicio, CarbonImmutable $fim): Builder
    {
        return $q->where('inicio', '<', $fim->utc())->where('fim', '>', $inicio->utc());
    }

    public function repassado(): bool
    {
        return $this->repassado_para !== null;
    }

    public function ocupaAgenda(): bool
    {
        return $this->bloqueia_agenda && ! $this->repassado() && $this->cancelado_em === null;
    }

    public function horas(): float
    {
        return round($this->inicio->diffInMinutes($this->fim) / 60, 1);
    }

    public function descricaoAuditoria(): string
    {
        return $this->tipo->rotulo().': '.$this->titulo;
    }
}

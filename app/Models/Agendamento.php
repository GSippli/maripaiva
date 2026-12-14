<?php

namespace App\Models;

use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Agendamento de consulta. Datas em UTC.
 *
 * @property int $id
 * @property CarbonImmutable $inicio
 * @property CarbonImmutable $fim
 * @property StatusAgendamento $status
 * @property OrigemAgendamento $origem
 */
class Agendamento extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'paciente_id', 'tipo_consulta_id', 'local_id', 'inicio', 'fim',
        'status', 'origem', 'observacao', 'cancelado_em', 'cancelado_por',
    ];

    protected $hidden = ['token_gestao_hash', 'token_gestao_cifrado'];

    protected function casts(): array
    {
        return [
            'inicio' => 'immutable_datetime',
            'token_gestao_cifrado' => 'encrypted',
            'fim' => 'immutable_datetime',
            'cancelado_em' => 'immutable_datetime',
            'status' => StatusAgendamento::class,
            'origem' => OrigemAgendamento::class,
        ];
    }

    public function notificacoes(): HasMany
    {
        return $this->hasMany(Notificacao::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function tipoConsulta(): BelongsTo
    {
        return $this->belongsTo(TipoConsulta::class);
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    /**
     * Agendamentos que ocupam o horário (não cancelados).
     */
    public function scopeOcupandoHorario(Builder $query): void
    {
        $query->whereIn('status', StatusAgendamento::ocupamHorario());
    }

    /**
     * Agendamentos que se sobrepõem ao intervalo [inicio, fim).
     */
    public function scopeSobrepondo(Builder $query, \DateTimeInterface $inicio, \DateTimeInterface $fim): void
    {
        $query->where('inicio', '<', $fim)->where('fim', '>', $inicio);
    }

    /**
     * Link seguro do paciente (ver, cancelar, remarcar), se houver token.
     */
    public function linkDoPaciente(): ?string
    {
        if (! $this->token_gestao_cifrado) {
            return null;
        }

        $dominio = $this->tenant?->dominioPrincipal();
        $caminho = route('consulta.ver', $this->token_gestao_cifrado, absolute: false);

        return $dominio ? 'https://'.$dominio.$caminho : url($caminho);
    }
}

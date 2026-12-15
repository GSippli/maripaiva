<?php

namespace App\Models;

use App\Enums\TipoCompromisso;
use App\Models\Concerns\Auditavel;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regra de repetição de um plantão ou compromisso (toda semana ou a cada N semanas).
 *
 * @property list<int> $dias_semana 1 = segunda ... 7 = domingo
 */
class CompromissoSerie extends Model
{
    use Auditavel, BelongsToTenant;

    protected $table = 'compromisso_series';

    protected $fillable = [
        'user_id', 'tipo', 'titulo', 'lugar', 'hora_inicio', 'duracao_minutos', 'dias_semana',
        'intervalo_semanas', 'data_inicio', 'data_fim', 'bloqueia_agenda', 'observacao',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCompromisso::class,
            'dias_semana' => 'array',
            'data_inicio' => 'immutable_date',
            'data_fim' => 'immutable_date',
            'bloqueia_agenda' => 'boolean',
        ];
    }

    public function compromissos(): HasMany
    {
        return $this->hasMany(Compromisso::class, 'serie_id');
    }

    public function descricaoRepeticao(): string
    {
        $nomes = [1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado', 7 => 'domingo'];
        $dias = collect($this->dias_semana)->sort()->map(fn ($d) => $nomes[$d] ?? '')->filter()->values();
        $lista = $dias->count() > 1 ? $dias->slice(0, -1)->implode(', ').' e '.$dias->last() : $dias->first();
        $frequencia = $this->intervalo_semanas > 1 ? "A cada {$this->intervalo_semanas} semanas" : 'Toda semana';

        return "{$frequencia}: {$lista}".($this->data_fim ? ', até '.$this->data_fim->format('d/m/Y') : '');
    }

    public function descricaoAuditoria(): string
    {
        return 'Repetição: '.$this->titulo;
    }
}

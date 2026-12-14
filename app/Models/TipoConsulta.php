<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Tipo de consulta oferecido (ex.: "Primeira consulta", "Retorno").
 *
 * @property int $id
 * @property string $nome
 * @property int $duracao_minutos
 * @property bool $agendamento_online
 * @property bool $ativo
 */
class TipoConsulta extends Model
{
    use Auditavel, BelongsToTenant, HasFactory;

    protected $table = 'tipos_consulta';

    protected $fillable = ['nome', 'descricao', 'duracao_minutos', 'agendamento_online', 'ativo', 'ordem'];

    protected function casts(): array
    {
        return [
            'duracao_minutos' => 'integer',
            'agendamento_online' => 'boolean',
            'ativo' => 'boolean',
            'ordem' => 'integer',
        ];
    }

    /**
     * Locais onde é atendido. Lista vazia = atendido em todos os locais.
     */
    public function locais(): BelongsToMany
    {
        return $this->belongsToMany(Local::class, 'local_tipo_consulta');
    }

    public function atendidoEm(Local $local): bool
    {
        $locais = $this->relationLoaded('locais') ? $this->locais : $this->locais()->get();

        return $locais->isEmpty() || $locais->contains('id', $local->id);
    }

    public function scopeAtivos(Builder $query): void
    {
        $query->where('ativo', true)->orderBy('ordem')->orderBy('nome');
    }

    public function scopeOnline(Builder $query): void
    {
        $query->where('agendamento_online', true);
    }

    public function duracaoFormatada(): string
    {
        $h = intdiv($this->duracao_minutos, 60);
        $m = $this->duracao_minutos % 60;

        return trim(($h ? $h.'h' : '').($m ? ' '.$m.'min' : ''));
    }

    public function descricaoAuditoria(): string
    {
        return 'Tipo de consulta: '.$this->nome;
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Local de atendimento (consultório, clínica).
 *
 * @property int $id
 * @property string $nome
 * @property bool $ativo
 */
class Local extends Model
{
    use Auditavel, BelongsToTenant, HasFactory;

    protected $table = 'locais';

    protected $fillable = ['nome', 'endereco', 'cidade', 'link_mapa', 'instrucoes', 'ativo', 'ordem'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'ordem' => 'integer'];
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioAtendimento::class)->orderBy('dia_semana')->orderBy('inicio');
    }

    public function tiposConsulta(): BelongsToMany
    {
        return $this->belongsToMany(TipoConsulta::class, 'local_tipo_consulta');
    }

    public function scopeAtivos(Builder $query): void
    {
        $query->where('ativo', true)->orderBy('ordem')->orderBy('nome');
    }

    public function descricaoAuditoria(): string
    {
        return 'Local: '.$this->nome;
    }
}

<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paciente: apenas nome e telefone (LGPD — dado mínimo).
 * Um telefone pode ter vários pacientes (ex.: mãe que agenda para o filho).
 *
 * @property int $id
 * @property string $nome
 * @property string|null $telefone E.164
 */
class Paciente extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['nome', 'telefone'];

    protected function casts(): array
    {
        return ['anonimizado_em' => 'datetime'];
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }
}

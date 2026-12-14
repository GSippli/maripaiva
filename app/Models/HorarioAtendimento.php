<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Faixa de atendimento semanal de um local. Ex.: segunda, 08:00–12:00, Niterói.
 * Horários no fuso do cliente.
 *
 * @property int $dia_semana 0 = domingo ... 6 = sábado
 * @property string $inicio HH:MM
 * @property string $fim HH:MM
 */
class HorarioAtendimento extends Model
{
    // Sem auditoria por linha: o controller registra a grade inteira de uma vez.
    use BelongsToTenant, HasFactory;

    protected $table = 'horarios_atendimento';

    protected $fillable = ['local_id', 'dia_semana', 'inicio', 'fim'];

    public const DIAS = [
        0 => 'Domingo', 1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira',
        4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado',
    ];

    protected function casts(): array
    {
        return ['dia_semana' => 'integer'];
    }

    /** Sempre "HH:MM", seja SQLite ou MySQL. */
    public function getInicioAttribute(?string $valor): ?string
    {
        return $valor ? substr($valor, 0, 5) : null;
    }

    public function getFimAttribute(?string $valor): ?string
    {
        return $valor ? substr($valor, 0, 5) : null;
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }
}

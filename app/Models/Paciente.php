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

    public function aceites(): HasMany
    {
        return $this->hasMany(AceitePrivacidade::class);
    }

    /**
     * O paciente autorizou mensagens pelo WhatsApp? Vale o aceite mais recente.
     */
    public function consentiuWhatsapp(): bool
    {
        return (bool) $this->aceites()->latest('aceito_em')->latest('id')->value('consentiu_whatsapp');
    }

    /**
     * Nome parcial, para mostrar em telas públicas sem expor o nome completo.
     * Ex.: "Maria da Silva Santos" => "Maria S."
     */
    public function nomeParcial(): string
    {
        $partes = preg_split('/\s+/', trim($this->nome));
        $primeiro = $partes[0] ?? '';
        $ultimo = count($partes) > 1 ? end($partes) : null;

        return $ultimo ? $primeiro.' '.mb_strtoupper(mb_substr($ultimo, 0, 1)).'.' : $primeiro;
    }
}

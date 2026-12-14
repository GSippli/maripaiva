<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro do aceite do termo de privacidade (LGPD), com data, hora, IP e versão.
 */
class AceitePrivacidade extends Model
{
    use BelongsToTenant;

    protected $table = 'aceites_privacidade';

    protected $fillable = ['paciente_id', 'termo_privacidade_id', 'agendamento_id', 'consentiu_whatsapp', 'aceito_em', 'ip'];

    protected function casts(): array
    {
        return ['consentiu_whatsapp' => 'boolean', 'aceito_em' => 'datetime'];
    }

    public function termo(): BelongsTo
    {
        return $this->belongsTo(TermoPrivacidade::class, 'termo_privacidade_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }
}

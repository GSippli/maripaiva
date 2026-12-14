<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domínio (ou subdomínio) que aponta para um cliente.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $dominio
 * @property bool $principal
 */
class TenantDomain extends Model
{
    protected $fillable = ['tenant_id', 'dominio', 'principal'];

    protected function casts(): array
    {
        return ['principal' => 'boolean'];
    }

    /**
     * Guarda o domínio sempre em minúsculas, sem protocolo, barra ou porta.
     */
    public function setDominioAttribute(string $valor): void
    {
        $this->attributes['dominio'] = self::normalizar($valor);
    }

    public static function normalizar(string $valor): string
    {
        $valor = strtolower(trim($valor));
        $valor = preg_replace('#^https?://#', '', $valor);
        $valor = explode('/', $valor)[0];

        return explode(':', $valor)[0];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}

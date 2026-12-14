<?php

namespace App\Models;

use App\Enums\AcaoAuditoria;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Um registro de auditoria. Somente inclusão: nunca é alterado.
 *
 * @property AcaoAuditoria $acao
 */
class RegistroAuditoria extends Model
{
    use BelongsToTenant;

    protected $table = 'auditoria';

    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'user_id', 'acao', 'auditavel_type', 'auditavel_id', 'descricao', 'dados', 'ip'];

    protected function casts(): array
    {
        return [
            'acao' => AcaoAuditoria::class,
            'dados' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Registros de auditoria não podem ser alterados.'));
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function auditavel(): MorphTo
    {
        return $this->morphTo();
    }
}

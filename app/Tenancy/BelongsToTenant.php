<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Tenancy\Exceptions\TenantNaoDefinido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Use em TODO modelo com dados de um cliente.
 *
 * - Filtra automaticamente as consultas pelo cliente atual (TenantScope).
 * - Preenche tenant_id ao criar e impede gravar sem cliente definido.
 * - Impede mover um registro para outro cliente.
 *
 * Para consultar sem o filtro (apenas em comandos administrativos), use
 * Modelo::withoutGlobalScope(TenantScope::class) de forma explícita e comentada.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            $tenantId = app(TenantAtual::class)->id();

            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', $tenantId ?? throw new TenantNaoDefinido);
            }
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('tenant_id')) {
                throw new \LogicException('Não é permitido mover um registro para outro cliente.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}

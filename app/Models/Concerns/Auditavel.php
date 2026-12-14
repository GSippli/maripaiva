<?php

namespace App\Models\Concerns;

use App\Enums\AcaoAuditoria;
use App\Services\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Registra automaticamente na auditoria a criação, alteração e exclusão
 * feitas por um usuário logado no painel.
 *
 * Usado nos modelos de configuração. Agendamentos e pacientes têm registros
 * mais detalhados feitos pelos serviços (cancelou, remarcou, exportou...).
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::created(fn (Model $m) => static::auditar(AcaoAuditoria::Criou, $m, ['depois' => $m->getAttributes()]));
        static::updated(fn (Model $m) => static::auditar(AcaoAuditoria::Alterou, $m, app(Auditoria::class)->diferenca($m)));
        static::deleted(fn (Model $m) => static::auditar(AcaoAuditoria::Excluiu, $m, ['antes' => $m->getOriginal()]));
    }

    protected static function auditar(AcaoAuditoria $acao, Model $modelo, array $dados): void
    {
        if (! Auth::check()) {
            return;
        }

        app(Auditoria::class)->registrar($acao, $modelo, $modelo->descricaoAuditoria(), $dados);
    }

    /**
     * Texto curto que identifica o registro na tela de auditoria.
     */
    public function descricaoAuditoria(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }
}

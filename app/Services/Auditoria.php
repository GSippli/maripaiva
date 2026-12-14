<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Registra ações no log de auditoria (LGPD).
 *
 * Uso: app(Auditoria::class)->registrar(AcaoAuditoria::Alterou, $agendamento, 'Status alterado', [...]);
 */
class Auditoria
{
    /**
     * Campos que nunca devem ir para a auditoria.
     */
    private const CAMPOS_OCULTOS = ['password', 'remember_token', 'token_gestao_hash', 'token_gestao_cifrado'];

    public function registrar(
        AcaoAuditoria $acao,
        ?Model $registro = null,
        ?string $descricao = null,
        array $dados = [],
        ?Tenant $tenant = null,
        ?int $userId = null,
    ): RegistroAuditoria {
        return RegistroAuditoria::create([
            // Se o tenant não for informado, o trait BelongsToTenant usa o cliente atual.
            'tenant_id' => $tenant?->id ?? $registro?->getAttribute('tenant_id'),
            'user_id' => $userId ?? Auth::id(),
            'acao' => $acao,
            'auditavel_type' => $registro?->getMorphClass(),
            'auditavel_id' => $registro?->getKey(),
            'descricao' => $descricao ? mb_substr($descricao, 0, 255) : null,
            'dados' => $dados ? $this->limpar($dados) : null,
            'ip' => Request::ip(),
        ]);
    }

    /**
     * Diferença entre o estado anterior e o atual de um modelo alterado.
     *
     * @return array{antes: array, depois: array}
     */
    public function diferenca(Model $registro): array
    {
        $depois = $registro->getChanges();
        unset($depois['updated_at']);

        $antes = array_intersect_key($registro->getOriginal(), $depois);

        return ['antes' => $antes, 'depois' => $depois];
    }

    private function limpar(array $dados): array
    {
        array_walk_recursive($dados, function (&$valor, $chave) {
            if (in_array($chave, self::CAMPOS_OCULTOS, true)) {
                $valor = '[oculto]';
            }

            if ($valor instanceof \BackedEnum) {
                $valor = $valor->value;
            }

            if ($valor instanceof \DateTimeInterface) {
                $valor = $valor->format(DATE_ATOM);
            }
        });

        return $dados;
    }
}

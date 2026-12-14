<?php

namespace App\Console\Commands;

use App\Models\RegistroAuditoria;
use App\Tenancy\TenantScope;
use Illuminate\Console\Command;

/**
 * Apaga registros de auditoria mais antigos que o prazo de guarda (padrão: 2 anos).
 * Idempotente: pode rodar quantas vezes for preciso.
 */
class LimparAuditoria extends Command
{
    protected $signature = 'auditoria:limpar';

    protected $description = 'Apaga registros de auditoria mais antigos que o prazo de guarda configurado';

    public function handle(): int
    {
        $dias = max(1, (int) config('tenancy.auditoria_retencao_dias'));
        $limite = now()->subDays($dias);
        $total = 0;

        // Tarefa administrativa de todos os clientes: filtro de cliente desligado de propósito.
        do {
            $apagados = RegistroAuditoria::withoutGlobalScope(TenantScope::class)
                ->where('created_at', '<', $limite)
                ->limit(1000)
                ->delete();

            $total += $apagados;
        } while ($apagados > 0);

        $this->info("{$total} registro(s) de auditoria com mais de {$dias} dias apagado(s).");

        return self::SUCCESS;
    }
}

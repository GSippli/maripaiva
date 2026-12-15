<?php

namespace App\Console\Commands;

use App\Models\CompromissoSerie;
use App\Models\Tenant;
use App\Services\AgendaPessoal\AgendaPessoal;
use App\Tenancy\TenantAtual;
use Illuminate\Console\Command;

/**
 * Completa as repetições de plantões e compromissos até o horizonte configurado.
 * Idempotente: rodar várias vezes não duplica nada.
 */
class EstenderRepeticoes extends Command
{
    protected $signature = 'agenda:estender-repeticoes';

    protected $description = 'Gera as próximas ocorrências dos plantões e compromissos que se repetem';

    public function handle(TenantAtual $tenantAtual, AgendaPessoal $agenda): int
    {
        $total = 0;

        foreach (Tenant::where('ativo', true)->get() as $tenant) {
            $total += $tenantAtual->executarComo($tenant, fn () => CompromissoSerie::query()
                ->where(fn ($q) => $q->whereNull('data_fim')->orWhere('data_fim', '>=', now($tenant->fuso())->format('Y-m-d')))
                ->get()
                ->sum(fn (CompromissoSerie $s) => $agenda->gerarOcorrencias($s)));
        }

        $this->info("Ocorrências criadas: {$total}");

        return self::SUCCESS;
    }
}

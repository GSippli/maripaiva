<?php

namespace Database\Seeders;

use App\Models\HorarioAtendimento;
use App\Models\Local;
use App\Models\Tenant;
use App\Tenancy\TenantAtual;
use Illuminate\Database\Seeder;

/**
 * Horários de exemplo para testar o agendamento localmente. NUNCA roda em produção
 * (os horários reais são definidos pela médica no painel).
 */
class AgendaDeDesenvolvimentoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();

        app(TenantAtual::class)->executarComo($tenant, function () {
            $grade = [
                'Consultório Niterói' => [[1, '08:00', '12:00'], [3, '08:00', '12:00'], [3, '14:00', '18:00']],
                'Consultório Rio de Janeiro' => [[2, '09:00', '13:00'], [4, '14:00', '19:00']],
            ];

            foreach ($grade as $nome => $faixas) {
                $local = Local::where('nome', $nome)->first();

                if (! $local || $local->horarios()->exists()) {
                    continue;
                }

                foreach ($faixas as [$dia, $inicio, $fim]) {
                    HorarioAtendimento::create(['local_id' => $local->id, 'dia_semana' => $dia, 'inicio' => $inicio, 'fim' => $fim]);
                }
            }
        });
    }
}

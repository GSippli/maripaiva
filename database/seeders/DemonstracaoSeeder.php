<?php

namespace Database\Seeders;

use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Services\Agenda\AgendarConsulta;
use App\Services\Agenda\CalculadoraHorarios;
use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Consultas fictícias para a versão de demonstração (APP_ENV=demo), para a agenda não aparecer vazia.
 * Nomes e telefones inventados. Roda só na demonstração.
 */
class DemonstracaoSeeder extends Seeder
{
    private const PACIENTES = [
        ['Ana Ribeiro', '+5521990000001'],
        ['Carlos Mendes', '+5521990000002'],
        ['Juliana Costa', '+5521990000003'],
        ['Roberto Lima', '+5521990000004'],
        ['Helena Souza', '+5521990000005'],
        ['Pedro Souza', '+5521990000005'],
        ['Marta Oliveira', '+5521990000006'],
        ['José Almeida', '+5521990000007'],
    ];

    public function run(): void
    {
        if (! app()->environment('demo')) {
            return;
        }

        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();

        app(TenantAtual::class)->executarComo($tenant, function () use ($tenant) {
            $pacientes = collect(self::PACIENTES)->map(fn ($p) => Paciente::create(['nome' => $p[0], 'telefone' => $p[1]]));
            $tipos = TipoConsulta::where('ativo', true)->get();
            $locais = Local::where('ativo', true)->get();
            $calculadora = app(CalculadoraHorarios::class);
            $agendar = app(AgendarConsulta::class);
            $hoje = CarbonImmutable::now($tenant->fuso())->startOfDay();

            $criadas = 0;
            for ($dia = 0; $dia < 21 && $criadas < 14; $dia++) {
                $data = $hoje->addDays($dia);

                foreach ($locais as $local) {
                    $tipo = $tipos->first(fn ($t) => $t->atendidoEm($local));
                    if (! $tipo) {
                        continue;
                    }

                    // Sem as regras do paciente (antecedência), para preencher também hoje.
                    foreach (array_slice($calculadora->horariosDoDia($tipo, $local, $data, false), 0, 3) as $i => $horario) {
                        $inicio = $horario instanceof CarbonImmutable ? $horario : CarbonImmutable::parse($horario, $tenant->fuso());
                        $paciente = $pacientes[$criadas % $pacientes->count()];
                        $a = $agendar->criar($paciente, $tipo, $local, $inicio, $i % 2 ? OrigemAgendamento::Painel : OrigemAgendamento::Online, Str::random(48));
                        if ($dia === 0 && $i === 0) {
                            $a->update(['status' => StatusAgendamento::Confirmado]);
                        }
                        $criadas++;
                    }
                }
            }
        });
    }
}

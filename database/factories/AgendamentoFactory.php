<?php

namespace Database\Factories;

use App\Enums\OrigemAgendamento;
use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Local;
use App\Models\Paciente;
use App\Models\TipoConsulta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Agendamento> */
class AgendamentoFactory extends Factory
{
    public function definition(): array
    {
        $inicio = now()->addDays(3)->setTime(9, 0);

        return [
            'paciente_id' => Paciente::factory(),
            'tipo_consulta_id' => TipoConsulta::factory(),
            'local_id' => Local::factory(),
            'inicio' => $inicio,
            'fim' => $inicio->copy()->addMinutes(30),
            'status' => StatusAgendamento::Agendado,
            'origem' => OrigemAgendamento::Online,
        ];
    }

    /** Define início (fuso do cliente informado como string 'Y-m-d H:i') e duração. */
    public function em(string $dataHoraLocal, int $minutos = 30, string $fuso = 'America/Sao_Paulo'): static
    {
        $inicio = CarbonImmutable::parse($dataHoraLocal, $fuso)->utc();

        return $this->state(['inicio' => $inicio, 'fim' => $inicio->addMinutes($minutos)]);
    }
}

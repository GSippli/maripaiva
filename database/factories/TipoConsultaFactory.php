<?php

namespace Database\Factories;

use App\Models\TipoConsulta;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TipoConsulta> */
class TipoConsultaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => 'Consulta',
            'duracao_minutos' => 30,
            'agendamento_online' => true,
            'ativo' => true,
            'ordem' => 0,
        ];
    }
}

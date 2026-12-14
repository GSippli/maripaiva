<?php

namespace Database\Factories;

use App\Models\HorarioAtendimento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HorarioAtendimento> */
class HorarioAtendimentoFactory extends Factory
{
    public function definition(): array
    {
        return ['dia_semana' => 1, 'inicio' => '08:00', 'fim' => '12:00'];
    }
}

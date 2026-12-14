<?php

namespace Database\Factories;

use App\Models\Bloqueio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bloqueio> */
class BloqueioFactory extends Factory
{
    public function definition(): array
    {
        return ['inicio' => now(), 'fim' => now()->addDay(), 'motivo' => 'Férias'];
    }
}

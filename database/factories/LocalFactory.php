<?php

namespace Database\Factories;

use App\Models\Local;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Local> */
class LocalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => 'Consultório '.$this->faker->city(),
            'endereco' => $this->faker->streetAddress(),
            'cidade' => $this->faker->city(),
            'ativo' => true,
            'ordem' => 0,
        ];
    }
}

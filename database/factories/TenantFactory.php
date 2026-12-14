<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $nome = 'Dr. '.$this->faker->name();

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.Str::lower(Str::random(4)),
            'especialidade' => 'Clínica Médica',
            'fuso_horario' => 'America/Sao_Paulo',
            'marca' => [],
            'configuracoes' => [],
            'ativo' => true,
        ];
    }

    /**
     * Cria o cliente já com um domínio.
     */
    public function comDominio(string $dominio): static
    {
        return $this->afterCreating(fn (Tenant $tenant) => $tenant->dominios()->create([
            'dominio' => $dominio,
            'principal' => true,
        ]));
    }
}

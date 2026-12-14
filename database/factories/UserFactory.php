<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantAtual;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'tenant_id' => fn () => app(TenantAtual::class)->id() ?? Tenant::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('senha-de-teste'),
            'perfil' => Perfil::Medico,
            'ativo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function secretaria(): static
    {
        return $this->state(['perfil' => Perfil::Secretaria]);
    }

    public function inativo(): static
    {
        return $this->state(['ativo' => false]);
    }
}

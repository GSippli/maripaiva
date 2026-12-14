<?php

namespace Database\Seeders;

use Database\Seeders\Clientes\MariannaPaivaSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Dados para desenvolvimento local.
     */
    public function run(): void
    {
        $this->call(MariannaPaivaSeeder::class);
        $this->call(UsuariosDeDesenvolvimentoSeeder::class);
        $this->call(AgendaDeDesenvolvimentoSeeder::class);

        if (app()->environment('demo')) {
            $this->call(DemonstracaoSeeder::class);
        }
    }
}

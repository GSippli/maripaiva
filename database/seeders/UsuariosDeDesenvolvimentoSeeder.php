<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantAtual;
use Illuminate\Database\Seeder;

/**
 * Usuários de exemplo para testar o painel localmente. NUNCA roda em produção.
 *
 *   medico@exemplo.test     / senha-local-123 (acesso total)
 *   secretaria@exemplo.test / senha-local-123 (apenas agenda)
 *
 * Na demonstração (APP_ENV=demo) a senha vem de DEMO_SENHA.
 */
class UsuariosDeDesenvolvimentoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $tenant = Tenant::where('slug', 'marianna-paiva')->firstOrFail();

        $senha = config('tenancy.demo.senha') ?: 'senha-local-123';

        app(TenantAtual::class)->executarComo($tenant, function () use ($senha) {
            foreach (['medico' => Perfil::Medico, 'secretaria' => Perfil::Secretaria] as $nome => $perfil) {
                User::updateOrCreate(['email' => "{$nome}@exemplo.test"], [
                    'name' => $perfil === Perfil::Medico ? 'Médica (exemplo)' : 'Secretária (exemplo)',
                    'password' => $senha,
                    'perfil' => $perfil,
                    'ativo' => true,
                ]);
            }
        });
    }
}

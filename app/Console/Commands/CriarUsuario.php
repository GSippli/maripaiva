<?php

namespace App\Console\Commands;

use App\Enums\Perfil;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantAtual;
use App\Tenancy\TenantScope;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Cria um usuário do painel para um cliente. Gera uma senha forte e a exibe uma única vez.
 *
 * Exemplo: php artisan usuario:criar marianna-paiva secretaria@exemplo.com.br --nome="Joana" --perfil=secretaria
 */
class CriarUsuario extends Command
{
    protected $signature = 'usuario:criar
        {slug : Identificador do cliente}
        {email : E-mail de acesso}
        {--nome= : Nome da pessoa}
        {--perfil=medico : medico (acesso total) ou secretaria (apenas agenda)}';

    protected $description = 'Cria um usuário do painel (médico ou secretária) para um cliente';

    public function handle(TenantAtual $tenantAtual): int
    {
        $tenant = Tenant::where('slug', $this->argument('slug'))->first();
        $perfil = Perfil::tryFrom((string) $this->option('perfil'));
        $email = mb_strtolower(trim($this->argument('email')));

        if (! $tenant) {
            $this->error('Cliente não encontrado.');

            return self::FAILURE;
        }

        if (! $perfil) {
            $this->error('Perfil inválido. Use "medico" ou "secretaria".');

            return self::FAILURE;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail inválido.');

            return self::FAILURE;
        }

        // O e-mail é único no sistema inteiro: a verificação ignora o filtro de cliente de propósito.
        if (User::withoutGlobalScope(TenantScope::class)->where('email', $email)->exists()) {
            $this->error('Já existe um usuário com este e-mail.');

            return self::FAILURE;
        }

        $senha = Str::password(16, symbols: false);

        $tenantAtual->executarComo($tenant, fn () => User::create([
            'name' => $this->option('nome') ?: Str::before($email, '@'),
            'email' => $email,
            'password' => $senha,
            'perfil' => $perfil,
            'ativo' => true,
        ]));

        $this->info("Usuário criado para {$tenant->nome} ({$perfil->rotulo()}).");
        $this->line("E-mail: {$email}");
        $this->line("Senha provisória: {$senha}");
        $this->warn('Anote a senha agora: ela não será exibida novamente. Peça para a pessoa trocá-la pelo "Esqueci minha senha".');

        return self::SUCCESS;
    }
}

<?php

namespace Database\Seeders\Clientes;

use App\Models\Local;
use App\Models\Tenant;
use App\Models\TipoConsulta;
use App\Tenancy\TenantAtual;
use Illuminate\Database\Seeder;

/**
 * Implantação do cliente Dra. Marianna Paiva.
 *
 * Este é o ÚNICO lugar do código com dados desta cliente (regra do CLAUDE.md).
 * Pode ser executado mais de uma vez: atualiza em vez de duplicar.
 *
 *   php artisan db:seed --class="Database\Seeders\Clientes\MariannaPaivaSeeder"
 *
 * Domínios: em produção, defina IMPLANTACAO_DOMINIO no .env antes de rodar
 * (ex.: agenda.dramariannapaiva.com.br). Sem ele, usa um domínio provisório.
 */
class MariannaPaivaSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::updateOrCreate(['slug' => 'marianna-paiva'], [
            'nome' => 'Dra. Marianna Paiva',
            'especialidade' => 'Clínica Médica',
            'fuso_horario' => 'America/Sao_Paulo',
            'marca' => [
                // Identidade visual em construção — valores iniciais aprovados.
                'cor_primaria' => '#A86260',
                'cor_secundaria' => '#A67743',
                'cor_destaque' => '#B9B08F',
                'cor_fundo' => '#FAF7F2',
                'cor_texto' => '#2E2624',
                'fonte_titulo' => 'amarna',
                'fonte_texto' => 'plus-jakarta-sans',
            ],
            'configuracoes' => [
                'antecedencia_minima_horas' => 12,
                'dias_maximos_futuro' => 60,
                'cancelamento_limite_horas' => 24,
                'texto_boas_vindas' => 'Agende sua consulta em Niterói ou no Rio de Janeiro de forma rápida e simples.',
            ],
            'ativo' => true,
        ]);

        $dominios = array_filter([
            config('tenancy.implantacao_dominio') ?: 'agenda-marianna.test', // provisório
            app()->environment('local') ? 'localhost' : null,
            app()->environment('local') ? '127.0.0.1' : null,
        ]);

        foreach (array_values($dominios) as $i => $dominio) {
            $tenant->dominios()->updateOrCreate(['dominio' => $dominio], ['principal' => $i === 0]);
        }

        // Ponto de partida da agenda. Endereços e horários ainda não definidos:
        // a médica completa pelo painel (Configurações). Só cria se ainda não existir.
        app(TenantAtual::class)->executarComo($tenant, function () {
            foreach (['Niterói' => 1, 'Rio de Janeiro' => 2] as $cidade => $ordem) {
                Local::firstOrCreate(['nome' => 'Consultório '.$cidade], ['cidade' => $cidade, 'ordem' => $ordem, 'ativo' => true]);
            }

            foreach ([['Primeira consulta', 60, 1], ['Retorno', 30, 2]] as [$nome, $duracao, $ordem]) {
                TipoConsulta::firstOrCreate(['nome' => $nome], ['duracao_minutos' => $duracao, 'ordem' => $ordem, 'ativo' => true, 'agendamento_online' => true]);
            }
        });
    }
}

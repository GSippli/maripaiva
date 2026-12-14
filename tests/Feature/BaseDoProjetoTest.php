<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Garante as decisões da etapa 0: idioma, fuso, drivers compatíveis com
 * hospedagem compartilhada e fontes hospedadas localmente.
 */
class BaseDoProjetoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_inicial_responde_em_portugues(): void
    {
        $this->get($this->urlDe($this->criarTenant(definirComoAtual: false)))
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertSee('Agendar consulta');
    }

    public function test_idioma_padrao_e_portugues_do_brasil(): void
    {
        $this->assertSame('pt_BR', config('app.locale'));
        $this->assertSame('Preencha o campo nome.', __('validation.required', ['attribute' => 'nome']));
        $this->assertSame('E-mail ou senha incorretos.', __('auth.failed'));
    }

    public function test_banco_grava_datas_em_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }

    public function test_fila_padrao_usa_banco_de_dados(): void
    {
        // Hospedagem compartilhada: sem Redis e sem processo contínuo.
        // (Nos testes a fila roda em modo "sync" pelo phpunit.xml; aqui validamos o padrão real.)
        $env = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('QUEUE_CONNECTION=database', $env);
        $this->assertStringContainsString('CACHE_STORE=database', $env);
        $this->assertStringContainsString('SESSION_DRIVER=database', $env);
    }

    public function test_catalogo_de_fontes_aponta_para_arquivos_existentes(): void
    {
        $fontes = config('fontes');

        $this->assertArrayHasKey('amarna', $fontes);
        $this->assertArrayHasKey('plus-jakarta-sans', $fontes);

        foreach ($fontes as $chave => $fonte) {
            $this->assertFileExists(base_path($fonte['arquivo']), "Arquivo da fonte {$chave} não encontrado.");
            $this->assertNotEmpty($fonte['familia']);
        }
    }

    public function test_css_nao_usa_fontes_externas(): void
    {
        foreach (glob(resource_path('css/**/*.css')) + glob(resource_path('css/*.css')) as $arquivo) {
            $conteudo = file_get_contents($arquivo);
            $this->assertStringNotContainsString('fonts.googleapis.com', $conteudo, $arquivo);
            $this->assertStringNotContainsString('fonts.bunny.net', $conteudo, $arquivo);
        }
    }

    public function test_env_example_nao_contem_segredos(): void
    {
        $linhas = file(base_path('.env.example'), FILE_IGNORE_NEW_LINES);

        foreach ($linhas as $linha) {
            if (preg_match('/^(APP_KEY|DB_PASSWORD|MAIL_PASSWORD|[A-Z_]*TOKEN|[A-Z_]*SECRET[A-Z_]*)=(.*)$/', $linha, $m)) {
                $this->assertSame('', trim($m[2]), "A variável {$m[1]} deve ficar vazia no .env.example.");
            }
        }
    }
}

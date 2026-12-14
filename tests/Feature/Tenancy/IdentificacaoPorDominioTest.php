<?php

namespace Tests\Feature\Tenancy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentificacaoPorDominioTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_dominio_mostra_o_seu_cliente(): void
    {
        $a = $this->criarTenant('dra-ana.test', ['nome' => 'Dra. Ana Exemplo'], false);
        $b = $this->criarTenant('dr-bruno.test', ['nome' => 'Dr. Bruno Exemplo'], false);

        $this->get($this->urlDe($a))->assertOk()->assertSee('Dra. Ana Exemplo')->assertDontSee('Dr. Bruno Exemplo');
        $this->get($this->urlDe($b))->assertOk()->assertSee('Dr. Bruno Exemplo')->assertDontSee('Dra. Ana Exemplo');
    }

    public function test_dominio_desconhecido_retorna_404(): void
    {
        $this->criarTenant('dra-ana.test', definirComoAtual: false);

        $this->get('http://desconhecido.test/')->assertNotFound();
    }

    public function test_cliente_inativo_retorna_404(): void
    {
        $tenant = $this->criarTenant('inativo.test', ['ativo' => false], false);

        $this->get($this->urlDe($tenant))->assertNotFound();
    }

    public function test_dominio_e_comparado_sem_diferenciar_maiusculas(): void
    {
        $tenant = $this->criarTenant('Clinica.Test', ['nome' => 'Clínica Maiúscula'], false);

        $this->assertSame('clinica.test', $tenant->dominioPrincipal());
        $this->get('http://CLINICA.test/')->assertOk()->assertSee('Clínica Maiúscula');
    }

    public function test_pagina_aplica_cores_e_fontes_do_cliente(): void
    {
        $tenant = $this->criarTenant('dra-ana.test', [
            'marca' => ['cor_primaria' => '#A86260', 'fonte_titulo' => 'amarna'],
        ], false);

        $this->get($this->urlDe($tenant))
            ->assertOk()
            ->assertSee('--marca-primaria: #A86260;', false)
            ->assertSee("'Amarna Variable'", false);
    }

    public function test_texto_de_boas_vindas_vem_da_configuracao_do_cliente(): void
    {
        $tenant = $this->criarTenant('dra-ana.test', [
            'configuracoes' => ['texto_boas_vindas' => 'Bem-vindo ao consultório de teste.'],
        ], false);

        $this->get($this->urlDe($tenant))->assertSee('Bem-vindo ao consultório de teste.');
    }
}

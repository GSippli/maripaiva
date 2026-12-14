<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Tenancy\Cor;
use App\Tenancy\Tema;
use Tests\TestCase;

class TemaTest extends TestCase
{
    private function tema(array $marca): Tema
    {
        return new Tema(new Tenant(['marca' => $marca]));
    }

    public function test_usa_padroes_quando_cliente_nao_configurou(): void
    {
        $variaveis = $this->tema([])->variaveis();

        $this->assertSame(config('tenancy.marca.cor_primaria'), $variaveis['--marca-primaria']);
    }

    public function test_cor_invalida_volta_ao_padrao_e_nao_injeta_css(): void
    {
        $css = $this->tema(['cor_primaria' => 'red; } body { display:none'])->css();

        $this->assertStringNotContainsString('display:none', $css);
        $this->assertStringContainsString('--marca-primaria: '.config('tenancy.marca.cor_primaria').';', $css);
    }

    public function test_fonte_desconhecida_volta_ao_padrao(): void
    {
        $tema = $this->tema(['fonte_titulo' => 'fonte-que-nao-existe']);

        $this->assertSame([config('fontes.plus-jakarta-sans.arquivo')], $tema->arquivosDeFonte());
    }

    public function test_carrega_apenas_as_fontes_usadas(): void
    {
        $tema = $this->tema(['fonte_titulo' => 'amarna', 'fonte_texto' => 'plus-jakarta-sans']);

        $this->assertEqualsCanonicalizing([
            config('fontes.amarna.arquivo'),
            config('fontes.plus-jakarta-sans.arquivo'),
        ], $tema->arquivosDeFonte());
    }

    public function test_textos_sempre_tem_contraste_minimo(): void
    {
        // Paleta com texto claro demais: o tema deve corrigir.
        $variaveis = $this->tema([
            'cor_primaria' => '#B9B08F',
            'cor_fundo' => '#FAF7F2',
            'cor_texto' => '#C8C0A8',
        ])->variaveis();

        $fundo = $variaveis['--marca-fundo'];

        $this->assertGreaterThanOrEqual(4.5, Cor::contraste($variaveis['--marca-texto'], $fundo));
        $this->assertGreaterThanOrEqual(4.5, Cor::contraste($variaveis['--marca-primaria-escura'], $fundo));
    }
}

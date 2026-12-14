<?php

namespace Tests\Unit;

use App\Tenancy\Cor;
use PHPUnit\Framework\TestCase;

class CorTest extends TestCase
{
    public function test_contraste_entre_preto_e_branco_e_21(): void
    {
        $this->assertEqualsWithDelta(21.0, Cor::contraste('#000000', '#FFFFFF'), 0.01);
    }

    public function test_valida_formatos_de_cor(): void
    {
        $this->assertTrue(Cor::valida('#A86260'));
        $this->assertTrue(Cor::valida('#abc'));
        $this->assertFalse(Cor::valida('A86260'));
        $this->assertFalse(Cor::valida('red'));
        $this->assertFalse(Cor::valida('#A86260; } body { display:none'));
        $this->assertFalse(Cor::valida(null));
    }

    public function test_escurece_cor_clara_ate_atingir_contraste_aa(): void
    {
        // Cor clara (bege) sobre fundo claro: sem contraste para texto.
        $this->assertLessThan(4.5, Cor::contraste('#B9B08F', '#FAF7F2'));

        $escura = Cor::escurecerAteContraste('#B9B08F', '#FAF7F2');

        $this->assertGreaterThanOrEqual(4.5, Cor::contraste($escura, '#FAF7F2'));
    }

    public function test_escolhe_texto_branco_ou_escuro_conforme_o_fundo(): void
    {
        $this->assertSame('#FFFFFF', Cor::textoSobre('#1F2937'));
        $this->assertSame('#111111', Cor::textoSobre('#F9FAFB'));
    }
}

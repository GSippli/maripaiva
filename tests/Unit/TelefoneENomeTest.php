<?php

namespace Tests\Unit;

use App\Models\Paciente;
use App\Support\Nome;
use App\Support\Telefone;
use PHPUnit\Framework\TestCase;

class TelefoneENomeTest extends TestCase
{
    public function test_normaliza_telefones_brasileiros(): void
    {
        foreach (['(21) 98765-4321', '21987654321', '+55 21 98765-4321', '5521987654321', '021 98765-4321'] as $entrada) {
            $this->assertSame('+5521987654321', Telefone::normalizar($entrada), $entrada);
        }

        $this->assertSame('+552126543210', Telefone::normalizar('(21) 2654-3210')); // fixo
    }

    public function test_recusa_telefones_invalidos(): void
    {
        foreach (['', '98765-4321', '(01) 98765-4321', '123', '(21) 1234-5678', 'abc'] as $entrada) {
            $this->assertNull(Telefone::normalizar($entrada), $entrada);
        }
    }

    public function test_formata_e_mascara(): void
    {
        $this->assertSame('(21) 98765-4321', Telefone::formatar('+5521987654321'));
        $this->assertSame('(21) 2654-3210', Telefone::formatar('+552126543210'));
        $this->assertSame('(21) 9****-**21', Telefone::mascarar('+5521987654321'));
    }

    public function test_normaliza_nomes(): void
    {
        $this->assertSame('Maria da Silva', Nome::normalizar('  maria   DA silva '));
        $this->assertSame('João dos Santos e Souza', Nome::normalizar('JOÃO DOS SANTOS E SOUZA'));
    }

    public function test_nome_parcial_nao_expoe_sobrenome_completo(): void
    {
        $this->assertSame('Maria S.', (new Paciente(['nome' => 'Maria da Silva Santos']))->nomeParcial());
        $this->assertSame('Ana', (new Paciente(['nome' => 'Ana']))->nomeParcial());
    }
}

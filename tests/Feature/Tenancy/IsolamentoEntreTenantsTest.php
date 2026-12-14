<?php

namespace Tests\Feature\Tenancy;

use App\Tenancy\BelongsToTenant;
use App\Tenancy\Exceptions\TenantNaoDefinido;
use App\Tenancy\TenantAtual;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Modelo usado só neste teste para provar o comportamento do trait BelongsToTenant.
 */
class ItemDeTeste extends Model
{
    use BelongsToTenant;

    protected $table = 'itens_de_teste';

    protected $guarded = [];
}

class IsolamentoEntreTenantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('itens_de_teste', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->string('nome');
            $table->timestamps();
        });
    }

    public function test_cada_cliente_enxerga_apenas_os_seus_dados(): void
    {
        $a = $this->criarTenant('a.test');
        ItemDeTeste::create(['nome' => 'Item de A']);

        $b = $this->criarTenant('b.test');
        ItemDeTeste::create(['nome' => 'Item de B']);

        $this->usarTenant($a);
        $this->assertSame(['Item de A'], ItemDeTeste::pluck('nome')->all());

        $this->usarTenant($b);
        $this->assertSame(['Item de B'], ItemDeTeste::pluck('nome')->all());
    }

    public function test_nao_encontra_registro_de_outro_cliente_nem_pelo_id(): void
    {
        $this->criarTenant('a.test');
        $item = ItemDeTeste::create(['nome' => 'Item de A']);

        $this->criarTenant('b.test');

        $this->assertNull(ItemDeTeste::find($item->id));
    }

    public function test_sem_cliente_definido_nenhum_dado_e_retornado(): void
    {
        $this->criarTenant('a.test');
        ItemDeTeste::create(['nome' => 'Item de A']);

        $this->usarTenant(null);

        $this->assertSame(0, ItemDeTeste::count());
    }

    public function test_preenche_o_cliente_automaticamente_ao_criar(): void
    {
        $tenant = $this->criarTenant('a.test');

        $this->assertSame($tenant->id, ItemDeTeste::create(['nome' => 'X'])->tenant_id);
    }

    public function test_impede_criar_registro_sem_cliente_definido(): void
    {
        $this->usarTenant(null);

        $this->expectException(TenantNaoDefinido::class);

        ItemDeTeste::create(['nome' => 'Órfão']);
    }

    public function test_impede_mover_registro_para_outro_cliente(): void
    {
        $this->criarTenant('a.test');
        $item = ItemDeTeste::create(['nome' => 'Item de A']);
        $b = $this->criarTenant('b.test', definirComoAtual: false);

        $this->expectException(\LogicException::class);

        $item->update(['tenant_id' => $b->id]);
    }

    public function test_filtro_pode_ser_desligado_explicitamente(): void
    {
        $this->criarTenant('a.test');
        ItemDeTeste::create(['nome' => 'A']);
        $this->criarTenant('b.test');
        ItemDeTeste::create(['nome' => 'B']);

        $this->assertSame(2, ItemDeTeste::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_executar_como_restaura_o_cliente_anterior(): void
    {
        $a = $this->criarTenant('a.test');
        $b = $this->criarTenant('b.test', definirComoAtual: false);

        $contexto = app(TenantAtual::class);
        $dentro = $contexto->executarComo($b, fn () => $contexto->id());

        $this->assertSame($b->id, $dentro);
        $this->assertSame($a->id, $contexto->id());
    }
}

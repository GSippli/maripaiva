<?php

namespace Tests\Feature\Aplicativo;

use App\Models\RegistroAuditoria;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\Clientes\MariannaPaivaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AplicativoEMarcaTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->tenant = $this->criarTenant('clinica.test', [
            'nome' => 'Dra. Marianna Paiva',
            'marca' => ['cor_primaria' => '#A86260', 'cor_fundo' => '#FAF7F2'],
        ]);
    }

    private function url(string $caminho): string
    {
        return $this->urlDe($this->tenant, $caminho);
    }

    private function dadosMarca(array $extra = []): array
    {
        return array_merge([
            'nome' => 'Dra. Marianna Paiva', 'especialidade' => 'Clínica Médica', 'registro_profissional' => 'CRM-RJ 123',
            'nome_curto' => 'Dra. Marianna',
            'cor_primaria' => '#a86260', 'cor_secundaria' => '#A67743', 'cor_destaque' => '#B9B08F',
            'cor_fundo' => '#FAF7F2', 'cor_texto' => '#2E2624', 'cor_suave' => '#E8D8BF',
            'fonte_titulo' => 'amarna', 'fonte_texto' => 'plus-jakarta-sans',
        ], $extra);
    }

    // ---------- PWA ----------

    public function test_manifesto_do_cliente(): void
    {
        $resposta = $this->get($this->url('/manifest.webmanifest'))->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json');

        $m = $resposta->json();
        $this->assertSame('Dra. Marianna Paiva', $m['name']);
        $this->assertSame('standalone', $m['display']);
        $this->assertSame('#A86260', $m['theme_color']);
        $this->assertSame('#FAF7F2', $m['background_color']);
        $this->assertSame('/', $m['scope']);

        $tamanhos = collect($m['icons'])->pluck('sizes')->all();
        $this->assertContains('any', $tamanhos);
        if (function_exists('imagecreatetruecolor')) {
            $this->assertContains('192x192', $tamanhos);
            $this->assertContains('512x512', $tamanhos);
            $this->assertContains('maskable', collect($m['icons'])->pluck('purpose')->all());
        }
    }

    public function test_cada_cliente_tem_seu_manifesto(): void
    {
        $outro = $this->criarTenant('outra.test', ['nome' => 'Dr. Outro', 'marca' => ['cor_primaria' => '#1D4ED8']]);

        $this->get($this->urlDe($outro, '/manifest.webmanifest'))
            ->assertJsonPath('name', 'Dr. Outro')->assertJsonPath('theme_color', '#1D4ED8');
        $this->get($this->url('/manifest.webmanifest'))->assertJsonPath('name', 'Dra. Marianna Paiva');
    }

    public function test_icones(): void
    {
        $svg = $this->get($this->url('/marca/icone.svg'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('>MP<', $svg->getContent());
        $this->assertStringContainsString('#A86260', $svg->getContent());

        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD indisponível');
        }

        foreach ([180, 192, 512] as $tam) {
            $png = $this->get($this->url("/marca/icone-{$tam}.png"))->assertOk();
            [$w, $h] = getimagesizefromstring(file_get_contents($png->baseResponse->getFile()->getPathname()));
            $this->assertSame([$tam, $tam], [$w, $h]);
        }

        $this->get($this->url('/marca/icone-100.png'))->assertNotFound();
    }

    public function test_paginas_tem_manifesto_e_pagina_offline_existe(): void
    {
        $this->get($this->url('/'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-touch-icon', false);
        $this->get($this->url('/offline'))->assertOk()->assertSee('Sem conexão');
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringNotContainsString('/painel', file_get_contents(public_path('sw.js')) === false ? '' : preg_replace('#/\*.*?\*/#s', '', file_get_contents(public_path('sw.js'))));
    }

    // ---------- Identidade visual ----------

    public function test_secretaria_nao_altera_a_marca(): void
    {
        $this->actingAs(User::factory()->secretaria()->create())->get($this->url('/painel/configuracoes/marca'))->assertForbidden();
    }

    public function test_medico_altera_marca_e_tema_muda(): void
    {
        $medico = User::factory()->create();
        $this->actingAs($medico)->get($this->url('/painel/configuracoes/marca'))->assertOk();

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca(['cor_primaria' => '#1d4ed8']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $t = $this->tenant->refresh();
        $this->assertSame('#1D4ED8', $t->marca['cor_primaria']);
        $this->assertSame('amarna', $t->marca['fonte_titulo']);
        $this->assertSame('Clínica Médica', $t->especialidade);
        $this->assertSame('Dra. Marianna', $t->configuracao('nome_curto'));

        $this->get($this->url('/'))->assertSee('--marca-primaria: #1D4ED8', false)->assertSee('CRM-RJ 123');
        $this->get($this->url('/manifest.webmanifest'))->assertJsonPath('short_name', 'Dra. Marianna');
        $this->assertTrue(RegistroAuditoria::where('descricao', 'Identidade visual alterada')->where('user_id', $medico->id)->exists());
    }

    public function test_valida_cores_e_fontes(): void
    {
        $medico = User::factory()->create();

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'cor_primaria' => 'red; } body { display:none', 'fonte_texto' => 'comic-sans',
        ]))->assertSessionHasErrors(['cor_primaria', 'fonte_texto']);

        $this->assertSame('#A86260', $this->tenant->refresh()->marca['cor_primaria']);
    }

    public function test_avisa_quando_ajusta_contraste(): void
    {
        $this->tenant->update(['marca' => ['cor_fundo' => '#FFFFFF', 'cor_texto' => '#DDDDDD', 'cor_primaria' => '#B9B08F']]);

        $this->actingAs(User::factory()->create())->get($this->url('/painel/configuracoes/marca'))
            ->assertSee('A cor do texto tem pouco contraste');
    }

    public function test_logo_envio_exibicao_e_remocao(): void
    {
        $medico = User::factory()->create();

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
        ]))->assertSessionHasNoErrors();

        $caminho = $this->tenant->refresh()->marca['logo'];
        $this->assertStringStartsWith('marcas/'.$this->tenant->id.'/logo-', $caminho);
        Storage::disk('local')->assertExists($caminho);

        $pagina = $this->get($this->url('/'))->assertOk();
        $this->assertMatchesRegularExpression('#<img src="/marca/logo\?v=[a-f0-9]{8}" alt="Dra. Marianna Paiva"#', $pagina->getContent());
        $this->get($this->url('/marca/logo'))->assertOk();

        // Outro cliente não vê o logo deste
        $outro = $this->criarTenant('outra.test');
        $this->get($this->urlDe($outro, '/marca/logo'))->assertNotFound();
        $this->usarTenant($this->tenant);

        $this->actingAs($medico)->delete($this->url('/painel/configuracoes/marca/logo'))->assertRedirect();
        Storage::disk('local')->assertMissing($caminho);
        $this->assertNull($this->tenant->refresh()->marca['logo'] ?? null);
        $this->get($this->url('/marca/logo'))->assertNotFound();
    }

    public function test_logo_com_nome_ao_lado(): void
    {
        $medico = User::factory()->create();

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'logo' => UploadedFile::fake()->image('monograma.png', 300, 300),
            'logo_com_nome' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertTrue($this->tenant->refresh()->marca['logo_com_nome']);
        $pagina = $this->get($this->url('/'))->assertOk()->getContent();
        // O logo vira decorativo e o nome aparece escrito
        $this->assertMatchesRegularExpression('#<img src="/marca/logo\?v=[a-f0-9]{8}" alt=""#', $pagina);
        $this->assertStringContainsString('Clínica Médica', $pagina);

        // Desmarcado: volta a ser só o logo, com o nome no texto alternativo
        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca())->assertSessionHasNoErrors();
        $this->assertFalse($this->tenant->refresh()->marca['logo_com_nome']);
        $this->assertMatchesRegularExpression('#<img src="/marca/logo\?v=[a-f0-9]{8}" alt="Dra. Marianna Paiva"#', $this->get($this->url('/'))->getContent());
    }

    public function test_implantacao_da_cliente_instala_o_monograma(): void
    {
        $this->seed(MariannaPaivaSeeder::class);
        $cliente = Tenant::where('slug', 'marianna-paiva')->first();

        Storage::disk('local')->assertExists($cliente->marca['logo']);
        $this->assertTrue($cliente->marca['logo_com_nome']);
        $this->assertSame('#F4EBE2', $cliente->marca['cor_fundo']);

        // Rodar de novo não perde o logo
        $this->seed(MariannaPaivaSeeder::class);
        Storage::disk('local')->assertExists($cliente->refresh()->marca['logo']);
    }

    public function test_logo_svg_ou_grande_demais_e_recusado(): void
    {
        $medico = User::factory()->create();

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ]))->assertSessionHasErrors('logo');

        $this->actingAs($medico)->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200)->size(3000),
        ]))->assertSessionHasErrors('logo');
    }

    public function test_icone_usa_o_logo_e_muda_de_versao(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD indisponível');
        }

        $antes = collect($this->get($this->url('/manifest.webmanifest'))->json('icons'))->pluck('src')->implode(',');

        $this->actingAs(User::factory()->create())->post($this->url('/painel/configuracoes/marca'), $this->dadosMarca([
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
        ]));

        $depois = collect($this->get($this->url('/manifest.webmanifest'))->json('icons'))->pluck('src')->implode(',');
        $this->assertNotSame($antes, $depois);
        $this->get($this->url('/marca/icone-512.png'))->assertOk();
    }
}

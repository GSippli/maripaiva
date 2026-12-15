<?php

namespace App\Http\Controllers\Painel\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\Auditoria;
use App\Services\Marca\ArquivosDaMarca;
use App\Tenancy\Cor;
use App\Tenancy\Tema;
use App\Tenancy\TenantAtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Identidade visual do cliente: nome, logo, cores e fontes. Nada disso fica no código.
 */
class MarcaController extends Controller
{
    public const CORES = [
        'cor_primaria' => 'Cor principal (botões)',
        'cor_secundaria' => 'Cor secundária',
        'cor_destaque' => 'Cor de destaque (fundos claros)',
        'cor_fundo' => 'Fundo das páginas',
        'cor_texto' => 'Texto',
        'cor_suave' => 'Cor suave (plantões e compromissos)',
    ];

    public function __construct(private TenantAtual $tenantAtual, private ArquivosDaMarca $arquivos, private Auditoria $auditoria) {}

    public function edit(): View
    {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $marca = $tenant->marcaCompleta();
        $vars = (new Tema($tenant))->variaveis();

        return view('painel.configuracoes.marca', [
            'tenant' => $tenant,
            'marca' => $marca,
            'fontes' => config('fontes'),
            'avisos' => $this->avisosDeContraste($marca, $vars),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $hex = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'nome_curto' => ['nullable', 'string', 'max:20'],
            'especialidade' => ['nullable', 'string', 'max:120'],
            'registro_profissional' => ['nullable', 'string', 'max:60'],
            'fonte_titulo' => ['required', Rule::in(array_keys(config('fontes')))],
            'fonte_texto' => ['required', Rule::in(array_keys(config('fontes')))],
            'logo_com_nome' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000'],
        ] + array_fill_keys(array_keys(self::CORES), $hex), [
            'regex' => 'Use uma cor no formato #RRGGBB.',
            'logo.mimes' => 'O logo precisa ser PNG, JPG ou WEBP.',
        ], array_merge(self::CORES, ['nome_curto' => 'nome curto', 'fonte_titulo' => 'fonte dos títulos', 'fonte_texto' => 'fonte do texto']));

        $antes = ['nome' => $tenant->nome, 'marca' => $tenant->marca];

        $marca = array_merge($tenant->marca ?? [], collect($dados)->only([...array_keys(self::CORES), 'fonte_titulo', 'fonte_texto'])
            ->map(fn ($v) => is_string($v) && str_starts_with($v, '#') ? strtoupper($v) : $v)->all(),
            ['logo_com_nome' => $request->boolean('logo_com_nome')]);

        $tenant->update([
            'nome' => $dados['nome'],
            'especialidade' => $dados['especialidade'] ?? null,
            'registro_profissional' => $dados['registro_profissional'] ?? null,
            'marca' => $marca,
            'configuracoes' => array_merge($tenant->configuracoes ?? [], ['nome_curto' => $dados['nome_curto'] ?? null]),
        ]);

        if ($request->hasFile('logo')) {
            $this->arquivos->salvarLogo($tenant, $request->file('logo'));
        }

        $this->arquivos->limparIcones($tenant);

        $this->auditoria->registrar(AcaoAuditoria::Alterou, $tenant, 'Identidade visual alterada', [
            'antes' => $antes,
            'depois' => ['nome' => $tenant->nome, 'marca' => $tenant->fresh()->marca],
        ]);

        return redirect()->route('painel.configuracoes.marca.edit')->with('status', 'Identidade visual salva.');
    }

    public function removerLogo(): RedirectResponse
    {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $this->arquivos->removerLogo($tenant);
        $this->auditoria->registrar(AcaoAuditoria::Alterou, $tenant, 'Logo removido');

        return redirect()->route('painel.configuracoes.marca.edit')->with('status', 'Logo removido.');
    }

    /**
     * O sistema corrige o contraste dos textos automaticamente; aqui explicamos o que foi ajustado.
     *
     * @return list<string>
     */
    private function avisosDeContraste(array $marca, array $vars): array
    {
        $avisos = [];

        if (strcasecmp($vars['--marca-texto'], $marca['cor_texto']) !== 0) {
            $avisos[] = "A cor do texto tem pouco contraste com o fundo; usamos {$vars['--marca-texto']} no lugar.";
        }
        if (strcasecmp($vars['--marca-primaria-escura'], $marca['cor_primaria']) !== 0) {
            $avisos[] = "Para links e títulos, a cor principal foi escurecida para {$vars['--marca-primaria-escura']} (leitura mais fácil).";
        }
        if (Cor::contraste($marca['cor_primaria'], $vars['--marca-sobre-primaria']) < 4.5) {
            $avisos[] = 'O texto dos botões fica com pouco contraste na cor principal. Escolha uma cor principal mais escura ou mais clara.';
        }

        return $avisos;
    }
}

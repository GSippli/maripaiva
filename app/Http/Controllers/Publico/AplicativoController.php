<?php

namespace App\Http\Controllers\Publico;

use App\Http\Controllers\Controller;
use App\Services\Marca\ArquivosDaMarca;
use App\Tenancy\Tema;
use App\Tenancy\TenantAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Aplicativo instalável (PWA) e arquivos da marca de cada cliente.
 */
class AplicativoController extends Controller
{
    public function __construct(private TenantAtual $tenantAtual, private ArquivosDaMarca $arquivos) {}

    public function manifesto(): JsonResponse
    {
        $tenant = $this->tenantAtual->obterOuFalhar();
        $vars = (new Tema($tenant))->variaveis();
        $v = $this->arquivos->versao($tenant);

        $icones = [['src' => route('aplicativo.icone-svg', ['v' => $v], false), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any']];

        if ($this->arquivos->podeGerarPng()) {
            foreach ([192, 512] as $tam) {
                $icones[] = ['src' => route('aplicativo.icone', ['tamanho' => $tam, 'v' => $v], false), 'sizes' => "{$tam}x{$tam}", 'type' => 'image/png', 'purpose' => 'any'];
            }
            $icones[] = ['src' => route('aplicativo.icone', ['tamanho' => 512, 'v' => $v], false), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
        }

        return response()->json([
            'name' => $tenant->nome,
            'short_name' => (string) $tenant->configuracao('nome_curto', Str::limit($tenant->nome, 12, '')),
            'description' => 'Agendamento de consultas — '.$tenant->nome,
            'lang' => 'pt-BR',
            'start_url' => '/?origem=app',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $vars['--marca-fundo'],
            'theme_color' => $vars['--marca-primaria'],
            'icons' => $icones,
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function icone(int $tamanho): BinaryFileResponse
    {
        $arquivo = $this->arquivos->iconePng($this->tenantAtual->obterOuFalhar(), $tamanho);
        abort_unless($arquivo, 404);

        return response()->file($arquivo, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
    }

    public function iconeSvg(): Response
    {
        return response($this->arquivos->iconeSvg($this->tenantAtual->obterOuFalhar()), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function logo(): BinaryFileResponse
    {
        $logo = $this->tenantAtual->obterOuFalhar()->marca['logo'] ?? null;
        abort_unless($logo && Storage::disk('local')->exists($logo), 404);

        return response()->file(Storage::disk('local')->path($logo), ['Cache-Control' => 'public, max-age=604800']);
    }

    public function offline(): View
    {
        return view('publico.offline');
    }
}

<?php

namespace App\Services\Marca;

use App\Models\Tenant;
use App\Tenancy\Cor;
use App\Tenancy\Tema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logo e ícones do aplicativo (PWA) de cada cliente.
 *
 * Os arquivos ficam em storage/app/private/marcas/{cliente}/ e são servidos por rota
 * (não precisa de "storage:link", que nem sempre funciona em hospedagem compartilhada).
 */
class ArquivosDaMarca
{
    public const TAMANHOS_ICONE = [180, 192, 512];

    public function pasta(Tenant $tenant): string
    {
        return 'marcas/'.$tenant->id;
    }

    public function salvarLogo(Tenant $tenant, UploadedFile $arquivo): string
    {
        $this->removerLogo($tenant);

        $caminho = $arquivo->storeAs($this->pasta($tenant), 'logo-'.Str::lower(Str::random(8)).'.'.$arquivo->extension(), 'local');

        $tenant->update(['marca' => array_merge($tenant->marca ?? [], ['logo' => $caminho])]);

        return $caminho;
    }

    public function removerLogo(Tenant $tenant): void
    {
        $atual = $tenant->marca['logo'] ?? null;

        if ($atual) {
            Storage::disk('local')->delete($atual);
            $tenant->update(['marca' => array_merge($tenant->marca ?? [], ['logo' => null])]);
        }

        $this->limparIcones($tenant);
    }

    public function limparIcones(Tenant $tenant): void
    {
        foreach (Storage::disk('local')->files($this->pasta($tenant)) as $arquivo) {
            if (str_starts_with(basename($arquivo), 'icone-')) {
                Storage::disk('local')->delete($arquivo);
            }
        }
    }

    /**
     * Versão curta da marca (muda quando logo ou cores mudam): usada nas URLs para renovar o cache.
     */
    public function versao(Tenant $tenant): string
    {
        $m = $tenant->marcaCompleta();

        return substr(md5(json_encode([$m['logo'], $m['cor_primaria'], $m['cor_fundo'], $tenant->nome])), 0, 10);
    }

    public function podeGerarPng(): bool
    {
        return function_exists('imagecreatetruecolor') && function_exists('imagepng');
    }

    /**
     * Ícone PNG quadrado (gerado uma vez e guardado). Com logo: logo centralizado sobre a cor
     * de fundo. Sem logo: um calendário simples nas cores do cliente.
     */
    public function iconePng(Tenant $tenant, int $tamanho): ?string
    {
        if (! in_array($tamanho, self::TAMANHOS_ICONE, true) || ! $this->podeGerarPng()) {
            return null;
        }

        $caminho = $this->pasta($tenant).'/icone-'.$tamanho.'-'.$this->versao($tenant).'.png';

        if (! Storage::disk('local')->exists($caminho)) {
            Storage::disk('local')->put($caminho, $this->desenharIcone($tenant, $tamanho));
        }

        return Storage::disk('local')->path($caminho);
    }

    /**
     * Ícone vetorial com as iniciais (não depende de GD).
     */
    public function iconeSvg(Tenant $tenant): string
    {
        $tema = new Tema($tenant);
        $vars = $tema->variaveis();

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
            .'<rect width="512" height="512" rx="96" fill="'.e($vars['--marca-primaria']).'"/>'
            .'<text x="256" y="270" font-family="Arial, Helvetica, sans-serif" font-size="200" font-weight="700" '
            .'fill="'.e($vars['--marca-sobre-primaria']).'" text-anchor="middle" dominant-baseline="middle">'.e($this->iniciais($tenant->nome)).'</text>'
            .'</svg>';
    }

    public function iniciais(string $nome): string
    {
        $partes = collect(preg_split('/\s+/', trim($nome)))
            ->reject(fn ($p) => in_array(mb_strtolower(rtrim($p, '.')), ['dr', 'dra', 'de', 'da', 'do', 'das', 'dos', 'e'], true))
            ->values();

        $iniciais = mb_strtoupper(mb_substr($partes->first() ?? '', 0, 1).($partes->count() > 1 ? mb_substr($partes->last(), 0, 1) : ''));

        return $iniciais !== '' ? $iniciais : 'A';
    }

    private function desenharIcone(Tenant $tenant, int $tam): string
    {
        $marca = $tenant->marcaCompleta();
        $tema = (new Tema($tenant))->variaveis();
        $img = imagecreatetruecolor($tam, $tam);
        $cor = fn (string $hex) => imagecolorallocate($img, ...Cor::rgb($hex));

        $logo = $marca['logo'] && Storage::disk('local')->exists($marca['logo'])
            ? @imagecreatefromstring(Storage::disk('local')->get($marca['logo']))
            : false;

        if ($logo) {
            imagefill($img, 0, 0, $cor($tema['--marca-fundo']));
            imagealphablending($img, true);
            // Área segura de ícones "maskable": 80% do centro. Usamos 70%.
            $max = (int) round($tam * 0.7);
            $w = imagesx($logo);
            $h = imagesy($logo);
            $escala = min($max / $w, $max / $h);
            $nw = (int) round($w * $escala);
            $nh = (int) round($h * $escala);
            imagecopyresampled($img, $logo, (int) (($tam - $nw) / 2), (int) (($tam - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
            imagedestroy($logo);
        } else {
            imagefill($img, 0, 0, $cor($tema['--marca-primaria']));
            $claro = $cor($tema['--marca-sobre-primaria']);
            $primaria = $cor($tema['--marca-primaria']);
            $u = $tam / 100;
            // Corpo do calendário
            imagefilledrectangle($img, (int) (24 * $u), (int) (30 * $u), (int) (76 * $u), (int) (76 * $u), $claro);
            // Faixa superior e argolas
            imagefilledrectangle($img, (int) (24 * $u), (int) (30 * $u), (int) (76 * $u), (int) (40 * $u), $claro);
            imagefilledrectangle($img, (int) (34 * $u), (int) (24 * $u), (int) (39 * $u), (int) (34 * $u), $claro);
            imagefilledrectangle($img, (int) (61 * $u), (int) (24 * $u), (int) (66 * $u), (int) (34 * $u), $claro);
            imagefilledrectangle($img, (int) (24 * $u), (int) (40 * $u), (int) (76 * $u), (int) (42 * $u), $primaria);
            // Dias
            foreach ([0, 1, 2] as $col) {
                foreach ([0, 1] as $lin) {
                    $x = 31 + $col * 14;
                    $y = 49 + $lin * 13;
                    imagefilledrectangle($img, (int) ($x * $u), (int) ($y * $u), (int) (($x + 8) * $u), (int) (($y + 7) * $u), $primaria);
                }
            }
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}

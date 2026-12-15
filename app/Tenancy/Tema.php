<?php

namespace App\Tenancy;

use App\Models\Tenant;

/**
 * Gera o tema visual (variáveis CSS e fontes) a partir da configuração do cliente.
 *
 * As classes do Tailwind (bg-primaria, text-texto, font-titulo...) leem essas variáveis,
 * então trocar de cliente não exige recompilar o CSS.
 */
class Tema
{
    private array $marca;

    public function __construct(private ?Tenant $tenant = null)
    {
        $marca = $tenant?->marcaCompleta() ?? config('tenancy.marca');
        $padrao = config('tenancy.marca');

        // Cores inválidas voltam ao padrão, para nunca quebrar o CSS.
        foreach (['cor_primaria', 'cor_secundaria', 'cor_destaque', 'cor_fundo', 'cor_texto', 'cor_suave'] as $chave) {
            if (! Cor::valida($marca[$chave] ?? null)) {
                $marca[$chave] = $padrao[$chave];
            }
        }

        // Fontes desconhecidas voltam ao padrão.
        foreach (['fonte_titulo', 'fonte_texto'] as $chave) {
            if (! array_key_exists($marca[$chave] ?? '', config('fontes'))) {
                $marca[$chave] = $padrao[$chave];
            }
        }

        $this->marca = $marca;
    }

    /**
     * Variáveis CSS do tema, com contraste mínimo garantido para textos.
     *
     * @return array<string,string>
     */
    public function variaveis(): array
    {
        $fundo = $this->marca['cor_fundo'];
        $primaria = $this->marca['cor_primaria'];

        // Texto principal: se a cor escolhida não tiver contraste, escurecemos.
        $texto = Cor::contraste($this->marca['cor_texto'], $fundo) >= 4.5
            ? $this->marca['cor_texto']
            : Cor::escurecerAteContraste($this->marca['cor_texto'], $fundo);

        return [
            '--marca-primaria' => $primaria,
            // Versão da primária segura para texto e links sobre o fundo
            '--marca-primaria-escura' => Cor::escurecerAteContraste($primaria, $fundo, 4.5),
            '--marca-secundaria' => $this->marca['cor_secundaria'],
            '--marca-destaque' => $this->marca['cor_destaque'],
            '--marca-fundo' => $fundo,
            '--marca-suave' => $this->marca['cor_suave'],
            '--marca-texto' => $texto,
            // Cor do texto em cima de botões com a cor primária
            '--marca-sobre-primaria' => Cor::textoSobre($primaria),
            '--fonte-titulo' => config("fontes.{$this->marca['fonte_titulo']}.familia"),
            '--fonte-texto' => config("fontes.{$this->marca['fonte_texto']}.familia"),
        ];
    }

    /**
     * Bloco CSS pronto para o <head>.
     */
    public function css(): string
    {
        $linhas = [];

        foreach ($this->variaveis() as $nome => $valor) {
            // Os valores vêm validados (cores hex e catálogo de fontes), mas removemos
            // qualquer caractere que permita sair da declaração CSS por segurança.
            $valor = str_replace(['<', '>', '{', '}', ';'], '', $valor);
            $linhas[] = "{$nome}: {$valor};";
        }

        return ':root { '.implode(' ', $linhas).' }';
    }

    /**
     * Arquivos de fonte (entradas do Vite) usados por este cliente.
     *
     * @return list<string>
     */
    public function arquivosDeFonte(): array
    {
        return array_values(array_unique([
            config("fontes.{$this->marca['fonte_titulo']}.arquivo"),
            config("fontes.{$this->marca['fonte_texto']}.arquivo"),
        ]));
    }

    public function corPrimaria(): string
    {
        return $this->marca['cor_primaria'];
    }

    public function corFundo(): string
    {
        return $this->marca['cor_fundo'];
    }

    public function urlLogo(): ?string
    {
        $logo = $this->marca['logo'] ?? null;

        // Servido por rota (sem storage:link). O "v" muda quando o arquivo muda.
        return $logo ? route('aplicativo.logo', ['v' => substr(md5($logo), 0, 8)], false) : null;
    }
}

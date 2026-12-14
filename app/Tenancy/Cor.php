<?php

namespace App\Tenancy;

use InvalidArgumentException;

/**
 * Utilitários de cor para gerar o tema com contraste acessível (WCAG).
 */
final class Cor
{
    public static function valida(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex) === 1;
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    public static function rgb(string $hex): array
    {
        if (! self::valida($hex)) {
            throw new InvalidArgumentException("Cor inválida: {$hex}");
        }

        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    public static function hex(int $r, int $g, int $b): string
    {
        return sprintf('#%02X%02X%02X', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    /**
     * Luminância relativa (WCAG 2.x).
     */
    public static function luminancia(string $hex): float
    {
        $canais = array_map(function (int $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $canais[0] + 0.7152 * $canais[1] + 0.0722 * $canais[2];
    }

    /**
     * Razão de contraste entre duas cores (1 a 21). Texto normal precisa de 4,5 (WCAG AA).
     */
    public static function contraste(string $a, string $b): float
    {
        $la = self::luminancia($a);
        $lb = self::luminancia($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Mistura a cor com preto. $fator 0 = cor original, 1 = preto.
     */
    public static function escurecer(string $hex, float $fator): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return self::hex((int) round($r * (1 - $fator)), (int) round($g * (1 - $fator)), (int) round($b * (1 - $fator)));
    }

    /**
     * Escurece a cor até atingir o contraste mínimo com o fundo informado.
     */
    public static function escurecerAteContraste(string $hex, string $fundo, float $minimo = 4.5): string
    {
        $cor = self::hex(...self::rgb($hex));

        for ($fator = 0.0; $fator <= 1.0; $fator += 0.05) {
            $cor = self::escurecer($hex, $fator);

            if (self::contraste($cor, $fundo) >= $minimo) {
                return $cor;
            }
        }

        return '#000000';
    }

    /**
     * Branco ou quase-preto: o que tiver mais contraste sobre a cor de fundo informada.
     */
    public static function textoSobre(string $fundo): string
    {
        return self::contraste('#FFFFFF', $fundo) >= self::contraste('#111111', $fundo) ? '#FFFFFF' : '#111111';
    }
}

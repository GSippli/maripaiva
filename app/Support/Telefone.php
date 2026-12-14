<?php

namespace App\Support;

/**
 * Telefones brasileiros: normaliza para o formato internacional (E.164) usado pelo WhatsApp
 * e formata para exibição.
 */
final class Telefone
{
    /**
     * "(21) 99999-0000", "21999990000", "+55 21 99999-0000" => "+5521999990000".
     * Retorna null se não for um telefone brasileiro válido (DDD + 8 ou 9 dígitos).
     */
    public static function normalizar(?string $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);

        if (strlen($digitos) >= 12 && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
        }

        // Remove o zero de discagem de longa distância (ex.: 021...).
        if (strlen($digitos) > 11 && str_starts_with($digitos, '0')) {
            $digitos = ltrim($digitos, '0');
        }

        if (! preg_match('/^([1-9][1-9])(9\d{8}|[2-8]\d{7})$/', $digitos)) {
            return null;
        }

        return '+55'.$digitos;
    }

    /**
     * "+5521999990000" => "(21) 99999-0000".
     */
    public static function formatar(?string $e164): string
    {
        $d = preg_replace('/^\+55/', '', (string) $e164);

        return match (strlen($d)) {
            11 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7)),
            10 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)),
            default => (string) $e164,
        };
    }

    /**
     * "+5521999990000" => "(21) 9****-**00" (para telas públicas).
     */
    public static function mascarar(?string $e164): string
    {
        $f = self::formatar($e164);

        return preg_replace_callback('/\) (\d)(\d+)-(\d+)(\d\d)$/', fn ($m) => ') '.$m[1].str_repeat('*', strlen($m[2])).'-'.str_repeat('*', strlen($m[3])).$m[4], $f);
    }
}

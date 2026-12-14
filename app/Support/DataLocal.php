<?php

namespace App\Support;

use App\Tenancy\TenantAtual;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Conversão entre o horário do cliente (o que as pessoas digitam e leem) e UTC (o que fica no banco).
 */
final class DataLocal
{
    public static function fuso(): string
    {
        return app(TenantAtual::class)->obterOuFalhar()->fuso();
    }

    /**
     * Data/hora digitada no fuso do cliente => UTC.
     */
    public static function paraUtc(string $data, string $hora = '00:00'): CarbonImmutable
    {
        return CarbonImmutable::parse("{$data} {$hora}", self::fuso())->utc();
    }

    /**
     * Data/hora do banco (UTC) => fuso do cliente.
     */
    public static function local(?CarbonInterface $data): ?CarbonImmutable
    {
        return $data ? CarbonImmutable::instance($data)->setTimezone(self::fuso()) : null;
    }

    public static function hoje(): CarbonImmutable
    {
        return CarbonImmutable::now(self::fuso())->startOfDay();
    }

    /**
     * Ex.: "terça-feira, 5 de janeiro de 2027".
     */
    public static function porExtenso(CarbonInterface $data): string
    {
        return self::local($data)->locale('pt_BR')->translatedFormat('l, j \d\e F \d\e Y');
    }
}

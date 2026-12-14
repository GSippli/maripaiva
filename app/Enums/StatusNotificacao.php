<?php

namespace App\Enums;

enum StatusNotificacao: string
{
    case Pendente = 'pendente';
    case Enviado = 'enviado';
    case Simulado = 'simulado';   // driver "log": registrada, mas não enviada de verdade
    case Falhou = 'falhou';
    case Ignorado = 'ignorado';   // ex.: consulta cancelada ou remarcada antes do envio

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Na fila',
            self::Enviado => 'Enviada',
            self::Simulado => 'Simulada (sem envio real)',
            self::Falhou => 'Falhou',
            self::Ignorado => 'Não enviada',
        };
    }
}

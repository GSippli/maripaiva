<?php

namespace App\Enums;

enum AcaoAuditoria: string
{
    case Login = 'login';
    case LoginFalhou = 'login_falhou';
    case Logout = 'logout';
    case SenhaRedefinida = 'senha_redefinida';
    case Visualizou = 'visualizou';
    case Criou = 'criou';
    case Alterou = 'alterou';
    case Excluiu = 'excluiu';
    case Cancelou = 'cancelou';
    case Remarcou = 'remarcou';
    case Exportou = 'exportou';
    case Anonimizou = 'anonimizou';

    public function rotulo(): string
    {
        return match ($this) {
            self::Login => 'Entrou no painel',
            self::LoginFalhou => 'Tentativa de acesso falhou',
            self::Logout => 'Saiu do painel',
            self::SenhaRedefinida => 'Redefiniu a senha',
            self::Visualizou => 'Visualizou',
            self::Criou => 'Criou',
            self::Alterou => 'Alterou',
            self::Excluiu => 'Excluiu',
            self::Cancelou => 'Cancelou',
            self::Remarcou => 'Remarcou',
            self::Exportou => 'Exportou dados',
            self::Anonimizou => 'Excluiu dados pessoais',
        };
    }
}

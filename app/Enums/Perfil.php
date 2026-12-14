<?php

namespace App\Enums;

/**
 * Perfis de acesso ao painel.
 */
enum Perfil: string
{
    /** Acesso total: agenda, configurações, pacientes (LGPD), usuários e auditoria. */
    case Medico = 'medico';

    /** Apenas a agenda: ver, criar, editar, remarcar e cancelar agendamentos. */
    case Secretaria = 'secretaria';

    public function rotulo(): string
    {
        return match ($this) {
            self::Medico => 'Médico(a)',
            self::Secretaria => 'Secretária(o)',
        };
    }
}

<?php

/*
|--------------------------------------------------------------------------
| Valores padrão de cada cliente (tenant)
|--------------------------------------------------------------------------
|
| Estes valores são genéricos e valem para qualquer cliente novo.
| Cada cliente pode sobrescrever qualquer item nas colunas JSON "marca" e
| "configuracoes" da tabela tenants. NUNCA coloque aqui dados de um médico
| específico — eles ficam no banco (veja database/seeders/Clientes/).
*/

return [

    /*
    | Identidade visual padrão (neutra).
    | Cores em hexadecimal. Fontes: chaves de config/fontes.php.
    */
    'marca' => [
        'cor_primaria' => '#4B5563',   // Botões e elementos principais
        'cor_secundaria' => '#6B7280', // Detalhes e links secundários
        'cor_destaque' => '#D1D5DB',   // Fundos de realce (cor clara, nunca usada em texto)
        'cor_fundo' => '#F9FAFB',      // Fundo das páginas
        'cor_texto' => '#111827',      // Texto principal
        'fonte_titulo' => 'plus-jakarta-sans',
        'fonte_texto' => 'plus-jakarta-sans',
        'logo' => null,                // Caminho no disco "public" (storage/app/public/...)
    ],

    /*
    | Regras de agendamento e textos padrão.
    */
    'configuracoes' => [
        // Agendamento online pelo paciente
        'antecedencia_minima_horas' => 12,  // Não permite marcar com menos de X horas
        'dias_maximos_futuro' => 60,        // Não permite marcar além de X dias
        'cancelamento_limite_horas' => 24,  // Cancelar/remarcar pelo link até X horas antes
        'intervalo_horarios_minutos' => 30, // De quanto em quanto tempo os horários são oferecidos

        // Textos da página pública
        'texto_boas_vindas' => 'Agende sua consulta de forma rápida e simples.',
        'texto_rodape' => null,

        // Contato exibido ao paciente (ex.: para dúvidas)
        'telefone_contato' => null,
        'whatsapp_contato' => null,
        'email_contato' => null,
    ],

    /*
    | Domínio usado pelos seeders de implantação de clientes (database/seeders/Clientes).
    */
    'implantacao_dominio' => env('IMPLANTACAO_DOMINIO'),

    /*
    | Tempo de guarda dos registros de auditoria, em dias (padrão: 2 anos).
    | Registros mais antigos são apagados automaticamente pelo agendador.
    */
    'auditoria_retencao_dias' => (int) env('AUDITORIA_RETENCAO_DIAS', 730),

];

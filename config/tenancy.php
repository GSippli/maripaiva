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
        'cor_suave' => '#E5E7EB',      // Plantões e compromissos na agenda (cor clara, nunca usada em texto)
        'fonte_titulo' => 'plus-jakarta-sans',
        'fonte_texto' => 'plus-jakarta-sans',
        'logo' => null,                // Caminho no disco "local" (storage/app/private/marcas/...)
        'logo_com_nome' => false,      // true quando o logo é só um símbolo: o nome aparece escrito ao lado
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

        // Nome curto (até 12 letras) mostrado abaixo do ícone do aplicativo no celular
        'nome_curto' => null,

        // Textos da página pública
        'texto_boas_vindas' => 'Agende sua consulta de forma rápida e simples.',
        'texto_rodape' => null,

        // Contato exibido ao paciente (ex.: para dúvidas)
        'telefone_contato' => null,
        'whatsapp_contato' => null,
        'email_contato' => null,

        // WhatsApp (API oficial). Mensagens só para pacientes que consentiram.
        // Os modelos (templates) precisam estar aprovados na Meta com 6 variáveis, nesta ordem:
        // {{1}} primeiro nome, {{2}} médico(a), {{3}} data, {{4}} hora, {{5}} local, {{6}} link.
        'whatsapp' => [
            'ativo' => true,
            'phone_number_id' => null,            // vazio = usa WHATSAPP_META_PHONE_NUMBER_ID do .env
            'idioma' => 'pt_BR',
            'modelo_confirmacao' => 'confirmacao_consulta',
            'modelo_lembrete' => 'lembrete_consulta',
            'lembrete_a_partir_das' => '10:00',   // na véspera, a partir deste horário (fuso do cliente)
            // Texto equivalente ao modelo aprovado (usado no envio simulado e no painel).
            'texto_confirmacao' => 'Olá, {nome}! Sua consulta com {medico} está marcada para {data}, às {hora}, em {local}. Para ver, cancelar ou remarcar: {link}',
            'texto_lembrete' => 'Olá, {nome}! Lembrete: sua consulta com {medico} é amanhã, {data}, às {hora}, em {local}. Para cancelar ou remarcar: {link}',
        ],
    ],

    /*
    | Domínio usado pelos seeders de implantação de clientes (database/seeders/Clientes).
    */
    'implantacao_dominio' => env('IMPLANTACAO_DOMINIO'),

    // Versão de demonstração (APP_ENV=demo): senha dos usuários de exemplo.
    'demo' => [
        'senha' => env('DEMO_SENHA'),
        // Mostrar a senha na tela de login (só na cópia para computador, com dados fictícios).
        'mostrar_senha' => (bool) env('DEMO_MOSTRAR_SENHA', false),
        // Texto da faixa de aviso exibida no topo de todas as telas.
        'aviso' => env('DEMO_AVISO', 'Versão de demonstração: dados fictícios, apagados periodicamente. Nenhuma mensagem é enviada de verdade.'),
    ],

    /*
    | Tempo de guarda dos registros de auditoria, em dias (padrão: 2 anos).
    | Registros mais antigos são apagados automaticamente pelo agendador.
    */
    'auditoria_retencao_dias' => (int) env('AUDITORIA_RETENCAO_DIAS', 730),

];

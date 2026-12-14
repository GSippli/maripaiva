<?php

namespace App\Services\WhatsApp;

/**
 * Mensagem baseada em modelo (template) aprovado na Meta.
 * Mensagens iniciadas pela empresa precisam usar modelos aprovados.
 */
final readonly class MensagemModelo
{
    /**
     * @param  string  $telefone  E.164 (ex.: +5521987654321)
     * @param  list<string>  $parametros  variáveis {{1}}, {{2}}... do corpo do modelo
     * @param  string  $texto  texto equivalente, legível (usado no envio simulado)
     * @param  string|null  $phoneNumberId  número remetente (por cliente); null = padrão do .env
     */
    public function __construct(
        public string $telefone,
        public string $modelo,
        public string $idioma,
        public array $parametros,
        public string $texto,
        public ?string $phoneNumberId = null,
    ) {}
}

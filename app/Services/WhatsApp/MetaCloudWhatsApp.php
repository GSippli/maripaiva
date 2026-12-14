<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Meta WhatsApp Cloud API (oficial).
 * POST https://graph.facebook.com/{versão}/{phone_number_id}/messages
 */
class MetaCloudWhatsApp implements CanalWhatsApp
{
    public function __construct(private array $config) {}

    public function enviarModelo(MensagemModelo $mensagem): string
    {
        $token = $this->config['token'] ?? null;
        $phoneNumberId = $mensagem->phoneNumberId ?: ($this->config['phone_number_id'] ?? null);

        if (! $token || ! $phoneNumberId) {
            throw new FalhaNoEnvio('WhatsApp (Meta) não configurado: falta token ou phone_number_id.', definitiva: true);
        }

        $url = rtrim($this->config['url_base'], '/').'/'.$this->config['versao_api'].'/'.$phoneNumberId.'/messages';

        $corpo = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => ltrim($mensagem->telefone, '+'),
            'type' => 'template',
            'template' => [
                'name' => $mensagem->modelo,
                'language' => ['code' => $mensagem->idioma],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(fn (string $valor) => ['type' => 'text', 'text' => $valor], $mensagem->parametros),
                ]],
            ],
        ];

        try {
            $resposta = Http::withToken($token)
                ->acceptJson()
                ->timeout($this->config['timeout_segundos'] ?? 15)
                ->post($url, $corpo);
        } catch (ConnectionException $e) {
            throw new FalhaNoEnvio('Sem conexão com a Meta: '.$e->getMessage());
        }

        if ($resposta->successful() && $resposta->json('messages.0.id')) {
            return $resposta->json('messages.0.id');
        }

        $erro = $resposta->json('error.message') ?? ('HTTP '.$resposta->status());
        $codigo = $resposta->json('error.code');
        // 429 (limite) e 5xx: tentar de novo depois. Demais 4xx: erro de cadastro/modelo/número.
        $temporaria = $resposta->status() === 429 || $resposta->serverError();

        throw new FalhaNoEnvio(trim("Meta recusou a mensagem ({$codigo}): {$erro}"), definitiva: ! $temporaria);
    }

    public function simulado(): bool
    {
        return false;
    }
}

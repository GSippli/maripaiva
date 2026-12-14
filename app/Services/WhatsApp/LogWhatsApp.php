<?php

namespace App\Services\WhatsApp;

use App\Support\Telefone;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Envio simulado: registra em storage/logs/whatsapp-AAAA-MM-DD.log, com telefone e link mascarados.
 */
class LogWhatsApp implements CanalWhatsApp
{
    public function enviarModelo(MensagemModelo $mensagem): string
    {
        $id = 'simulado-'.Str::uuid();

        Log::channel('whatsapp')->info('WhatsApp simulado (não enviado)', [
            'id' => $id,
            'para' => Telefone::mascarar($mensagem->telefone),
            'modelo' => $mensagem->modelo,
            'idioma' => $mensagem->idioma,
            // O código do link dá acesso à consulta: no log fica só o final.
            'texto' => preg_replace_callback('#/consulta/([A-Za-z0-9]{48})#', fn ($m) => '/consulta/…'.substr($m[1], -4), $mensagem->texto),
        ]);

        return $id;
    }

    public function simulado(): bool
    {
        return true;
    }
}

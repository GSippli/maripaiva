<?php

namespace App\Services\WhatsApp;

/**
 * Interface única de envio de WhatsApp. Drivers: LogWhatsApp (simulado) e MetaCloudWhatsApp.
 * Nunca usar bibliotecas não oficiais.
 */
interface CanalWhatsApp
{
    /**
     * Envia a mensagem e devolve o id da mensagem.
     *
     * @throws FalhaNoEnvio
     */
    public function enviarModelo(MensagemModelo $mensagem): string;

    /** true quando não há envio real (driver "log"). */
    public function simulado(): bool;
}

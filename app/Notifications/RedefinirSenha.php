<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail com o link para redefinir a senha do painel.
 */
class RedefinirSenha extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $usuario): MailMessage
    {
        $dominio = $usuario->tenant->dominioPrincipal();
        $caminho = route('password.reset', ['token' => $this->token, 'email' => $usuario->email], false);
        $url = ($dominio ? 'https://'.$dominio : rtrim(config('app.url'), '/')).$caminho;
        $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Redefinição de senha — '.$usuario->tenant->nome)
            ->greeting('Olá, '.$usuario->name.'!')
            ->line('Recebemos um pedido para redefinir a senha do seu acesso ao painel de agendamentos.')
            ->action('Criar nova senha', $url)
            ->line("Este link vale por {$minutos} minutos.")
            ->line('Se você não pediu a redefinição, ignore este e-mail. Sua senha continua a mesma.')
            ->salutation('Atenciosamente, '.$usuario->tenant->nome);
    }
}

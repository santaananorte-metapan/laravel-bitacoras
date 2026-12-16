<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo con el enlace para crear una nueva contraseña (se envía al momento, sin cola). */
class RestablecerClave extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutos = config('auth.passwords.admins.expire', 60);

        // Vista propia: lleva el logo incrustado (se ve aunque el correo se abra sin internet al servidor)
        return (new MailMessage)
            ->subject('Recuperar contraseña — Sistema Municipal de Ticket de Soporte')
            ->view('correos.recuperar-clave', [
                'nombre' => $notifiable->nombre,
                'usuario' => $notifiable->usuario,
                'url' => $url,
                'minutos' => $minutos,
            ]);
    }
}

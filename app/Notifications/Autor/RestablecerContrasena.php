<?php

namespace App\Notifications\Autor;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * El correo con el enlace para elegir una contraseña nueva.
 *
 * Como VerificarCorreo: clase con nombre para que pueda encolarse y para que
 * una prueba pueda afirmar que se envía. La URL de serie apunta a
 * route('password.reset'), que aquí no existe —el panel no tiene recuperación
 * de contraseña—, así que se construye contra la ruta del portal.
 *
 * Va en cola, y no solo por rapidez: enviada en línea, el tiempo de respuesta
 * delata si la dirección existe. Quien pide el enlace para un correo registrado
 * espera una conexión SMTP; quien lo pide para uno inexistente, no. Cronometrando
 * se averigua quién tiene cuenta, justo lo que el mensaje único evita decir.
 */
class RestablecerContrasena extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /** En español: el texto de serie de Laravel llegaba en inglés. */
    public function toMail($notifiable): MailMessage
    {
        $minutos = (int) config('auth.passwords.autores.expire', 60);

        return (new MailMessage)
            ->subject('Elige una contraseña nueva')
            ->greeting('Hola:')
            ->line('Recibimos una solicitud para cambiar la contraseña de tu cuenta de autor.')
            ->action('Elegir una contraseña nueva', $this->resetUrl($notifiable))
            ->line('El enlace caduca en '.$minutos.' minutos.')
            ->line('Si no pediste el cambio, ignora este mensaje: tu contraseña sigue siendo la misma.')
            ->salutation('Equipo editorial');
    }

    protected function resetUrl($notifiable): string
    {
        return route('revista.autor.restablecer', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}

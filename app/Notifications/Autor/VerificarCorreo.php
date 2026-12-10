<?php

namespace App\Notifications\Autor;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * El correo que confirma la dirección de un autor.
 *
 * Existe como clase con nombre, y no como subclase anónima dentro del modelo,
 * por dos razones: una clase anónima no se puede poner en cola —no hay nombre
 * que serializar— y no se puede nombrar en una prueba, así que nadie podría
 * comprobar que este correo llega a salir.
 *
 * Redefine la URL porque la de serie apunta a route('verification.verify'), que
 * este proyecto no define: las pantallas de cuenta viven bajo /revista para
 * heredar el tema del micrositio, y sus rutas se llaman «revista.autor.*».
 *
 * Va en cola, y no solo por rapidez: enviada en línea, el tiempo de respuesta
 * delata si la dirección existe. Quien pide el enlace para un correo registrado
 * espera una conexión SMTP; quien lo pide para uno inexistente, no. Cronometrando
 * se averigua quién tiene cuenta, justo lo que el mensaje único evita decir.
 */
class VerificarCorreo extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * El texto de serie está en inglés y Lang::get no lo traduce sin un
     * es.json completo: el autor recibía «Verify Email Address».
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma tu correo en la revista')
            ->greeting('Hola:')
            ->line('Para terminar de crear tu cuenta de autor, confirma que esta dirección de correo es tuya.')
            ->action('Confirmar mi correo', $this->verificationUrl($notifiable))
            ->line('El enlace caduca en '.(int) config('auth.verification.expire', 60).' minutos.')
            ->line('Si no has creado una cuenta, puedes ignorar este mensaje.')
            ->salutation('Equipo editorial');
    }

    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'revista.autor.verificar',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }
}

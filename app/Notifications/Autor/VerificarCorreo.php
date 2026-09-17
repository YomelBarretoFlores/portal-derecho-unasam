<?php

namespace App\Notifications\Autor;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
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

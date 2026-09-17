<?php

namespace App\Notifications\Autor;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * «Alguien intentó registrarse con tu correo, y ya tienes cuenta.»
 *
 * Existe para que el registro pueda responder siempre lo mismo. Si al recibir
 * un correo ya registrado el formulario dijera «ese correo ya existe», el
 * portal se convertiría en un comprobador de direcciones: cualquiera podría
 * averiguar qué docentes tienen cuenta probando nombres. Respondiendo siempre
 * «te hemos enviado un correo» no se puede distinguir un caso del otro —y el
 * único que se entera de algo es el dueño legítimo de la dirección, que recibe
 * este aviso.
 */
class YaTienesCuenta extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ya tienes una cuenta en la revista')
            ->greeting('Hola:')
            ->line('Alguien ha intentado crear una cuenta con esta dirección de correo, y ya existe una.')
            ->line('Si has sido tú, simplemente inicia sesión. Si no recuerdas tu contraseña, puedes restablecerla.')
            ->action('Restablecer mi contraseña', route('revista.autor.recuperar'))
            ->line('Si no has sido tú, puedes ignorar este mensaje: tu cuenta no ha cambiado.');
    }
}

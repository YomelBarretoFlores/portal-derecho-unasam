<?php

namespace App\Notifications\Autor;

use App\Models\RevistaEnvioEvento;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * El correo que le dice al autor que su manuscrito se ha movido.
 *
 * Hasta ahora el portal no avisaba de nada: el autor tenía que acordarse de ir
 * a consultar con su código. Eso significaba, en la práctica, que quien no
 * volvía a mirar no se enteraba de que le habían observado el trabajo —y el
 * manuscrito se quedaba parado esperando una corrección que nadie sabía que
 * había que mandar—.
 *
 * No se avisa de todo. Solo de lo que le pide algo al autor o le cierra el
 * expediente: los movimientos internos («pasa a revisión editorial», «se
 * registró un dictamen») son ruido para quien está fuera, y un buzón lleno de
 * avisos que no piden nada acaba en la carpeta de no deseados, llevándose por
 * delante el aviso que sí importaba.
 */
class MovimientoEnElEnvio extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Los movimientos de los que se avisa, y el asunto de cada uno.
     *
     * @var array<string, string>
     */
    public const AVISABLES = [
        'envio_recibido' => 'Hemos recibido tu manuscrito',
        'observado' => 'Tu manuscrito necesita correcciones',
        'aceptado' => 'Tu manuscrito ha sido aceptado',
        'rechazado' => 'Decisión sobre tu manuscrito',
        'publicado' => 'Tu artículo ya está publicado',
    ];

    public function __construct(private readonly RevistaEnvioEvento $evento)
    {
        /*
         * Se encola DESPUÉS de confirmar la transacción.
         *
         * El evento se escribe dentro de una transacción, junto al cambio de
         * estado. Sin esto, el trabajo en cola puede arrancar antes de que esa
         * transacción confirme y buscar en la base un evento que todavía no
         * existe: el correo se pierde y en el registro queda un fallo que no
         * hay manera de reproducir a mano.
         *
         * Se llama al método del trait en vez de declarar la propiedad:
         * Queueable ya define $afterCommit sin tipo, y redeclararla tipada
         * rompe la composición del trait con un error fatal.
         */
        $this->afterCommit();
    }

    public static function avisable(RevistaEnvioEvento $evento): bool
    {
        return $evento->visible_para_autor
            && array_key_exists($evento->tipo, self::AVISABLES);
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $envio = $this->evento->envio;
        $mensaje = (new MailMessage)
            ->subject(self::AVISABLES[$this->evento->tipo].' · '.$envio->codigo_seguimiento)
            ->greeting('Estimado/a '.$envio->nombre_completo.':')
            ->line($this->entradilla($envio->titulo));

        if ($this->evento->nota_publica) {
            $mensaje->line('**Mensaje del equipo editorial:**')->line($this->evento->nota_publica);
        }

        /*
         * El enlace depende de si hay cuenta detrás.
         *
         * Con cuenta se le manda a su expediente, donde está todo. Sin ella
         * —los envíos anteriores a las cuentas— a la consulta por código, que
         * es lo único que puede abrir. Mandarle a un sitio donde va a encontrar
         * una pantalla de acceso que no puede pasar sería peor que no enlazar.
         */
        $mensaje->action(
            $envio->autor_id ? 'Ver mi expediente' : 'Consultar mi envío',
            $envio->autor_id
                ? route('revista.autor.envio', $envio->codigo_seguimiento)
                : route('revista.envios.consulta'),
        );

        return $mensaje->line('Tu código de seguimiento es **'.$envio->codigo_seguimiento.'**.')
            ->salutation('Equipo editorial');
    }

    private function entradilla(string $titulo): string
    {
        return match ($this->evento->tipo) {
            'envio_recibido' => 'Hemos recibido tu manuscrito «'.$titulo.'». A partir de ahora puedes seguir su recorrido editorial.',
            'observado' => 'El equipo editorial ha revisado «'.$titulo.'» y necesita que hagas algunas correcciones antes de continuar.',
            'aceptado' => 'Nos complace informarte de que «'.$titulo.'» ha sido aceptado para su publicación.',
            'rechazado' => 'El equipo editorial ha tomado una decisión sobre «'.$titulo.'».',
            'publicado' => '«'.$titulo.'» ya está publicado y disponible para su consulta.',
            default => 'Hay novedades sobre «'.$titulo.'».',
        };
    }
}

<?php

namespace App\Services;

use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioEvento;
use App\Notifications\Autor\MovimientoEnElEnvio;
use Carbon\CarbonImmutable as CarbonInmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * El único sitio desde el que se mueve el estado de un manuscrito.
 *
 * Antes el estado se cambiaba desde un desplegable del panel, y ahí se acababa
 * la historia: nadie sabía quién lo movió, desde dónde ni por qué. Ahora mover
 * el estado y dejar constancia son la misma operación y ocurren dentro de una
 * transacción, así que no puede pasar que el manuscrito avance y la bitácora se
 * quede atrás —ni al revés—.
 */
class BitacoraDeEnvios
{
    /**
     * Aplica una decisión editorial: comprueba, mueve y registra.
     *
     * @throws ValidationException si la decisión no cabe desde el estado actual
     */
    public function aplicar(
        RevistaEnvio $envio,
        string $accion,
        ?string $notaPublica = null,
        ?string $notaInterna = null,
        ?Model $actor = null,
        ?string $ocurridoEn = null,
    ): RevistaEnvioEvento {
        $definicion = RevistaEnvio::ACCIONES_EDITORIALES[$accion] ?? null;

        if ($definicion === null) {
            throw ValidationException::withMessages(['accion' => 'Esa decisión editorial no existe.']);
        }

        /*
         * Se comprueba aquí y no solo en el panel.
         *
         * El panel ya esconde los botones que no caben, pero esconder no es
         * impedir: una pestaña abierta desde hace media hora enseña los botones
         * del estado de entonces. Sin esta comprobación, pulsar «Publicar» en
         * una pantalla vieja publicaría un manuscrito que entretanto fue
         * rechazado.
         */
        if (! in_array($envio->estado, $definicion['desde'], true)) {
            throw ValidationException::withMessages([
                'accion' => sprintf(
                    '«%s» no procede sobre un manuscrito en estado «%s». Vuelve a cargar la página: es posible que alguien lo haya movido.',
                    $definicion['etiqueta'],
                    RevistaEnvio::ESTADOS[$envio->estado] ?? $envio->estado,
                ),
            ]);
        }

        /*
         * La fecha puede ser anterior a hoy, nunca posterior.
         *
         * Un dictamen llega por correo el jueves y el editor lo anota el lunes:
         * la bitácora debe decir el jueves. Lo que no puede es anotar algo que
         * todavía no ha pasado, que sería fabricar historia en vez de
         * registrarla. «created_at» guarda aparte cuándo se escribió la línea,
         * así que las dos fechas quedan y se puede ver la diferencia.
         */
        $momento = $ocurridoEn === null ? now() : CarbonInmutable::parse($ocurridoEn);

        if ($momento->isFuture()) {
            throw ValidationException::withMessages([
                'ocurrido_en' => 'No se puede registrar algo que todavía no ha ocurrido.',
            ]);
        }

        if ($definicion['nota_publica'] === 'obligatoria' && blank($notaPublica)) {
            throw ValidationException::withMessages([
                'nota_publica' => 'Esta decisión necesita una explicación para el autor.',
            ]);
        }

        return DB::transaction(function () use ($envio, $accion, $definicion, $notaPublica, $notaInterna, $actor, $momento): RevistaEnvioEvento {
            // Se relee con bloqueo: entre que se dibujó la pantalla y se pulsó
            // el botón, otro editor puede haber movido el mismo manuscrito.
            $bloqueado = RevistaEnvio::query()->lockForUpdate()->findOrFail($envio->getKey());
            $desde = $bloqueado->estado;

            if ($definicion['a_estado'] !== null) {
                $bloqueado->moverEstadoA($definicion['a_estado']);
                $bloqueado->save();
            }

            $evento = $this->escribir($bloqueado, $accion, [
                'de_estado' => $desde,
                'a_estado' => $definicion['a_estado'],
                'nota_publica' => $notaPublica,
                'nota_interna' => $notaInterna,
                'visible_para_autor' => true,
                'ocurrido_en' => $momento,
            ], $actor);

            $envio->setAttribute('estado', $bloqueado->estado);

            return $evento;
        });
    }

    /**
     * La salida de emergencia: corregir el estado a mano.
     *
     * Existe porque quitar el desplegable del todo dejaría un error tipográfico
     * sin más arreglo que entrar en la base de datos. Pide siempre un motivo,
     * no se le enseña al autor —no es una decisión editorial, es una enmienda
     * administrativa— y deja su propia huella: la corrección también consta.
     */
    public function corregirEstado(
        RevistaEnvio $envio,
        string $estado,
        string $motivo,
        ?Model $actor = null,
    ): RevistaEnvioEvento {
        if (! array_key_exists($estado, RevistaEnvio::ESTADOS)) {
            throw ValidationException::withMessages(['estado' => 'Ese estado no existe.']);
        }

        if (blank($motivo)) {
            throw ValidationException::withMessages(['motivo' => 'Una corrección manual necesita un motivo.']);
        }

        return DB::transaction(function () use ($envio, $estado, $motivo, $actor): RevistaEnvioEvento {
            $bloqueado = RevistaEnvio::query()->lockForUpdate()->findOrFail($envio->getKey());
            $desde = $bloqueado->estado;
            $bloqueado->moverEstadoA($estado);
            $bloqueado->save();

            $evento = $this->escribir($bloqueado, 'correccion_manual', [
                'de_estado' => $desde,
                'a_estado' => $estado,
                'nota_interna' => $motivo,
                'visible_para_autor' => false,
            ], $actor);

            $envio->setAttribute('estado', $estado);

            return $evento;
        });
    }

    /**
     * Los dos eventos que no decide nadie: los provoca el autor.
     *
     * No llevan actor porque no hay ninguna persona del equipo detrás. Poner al
     * autor como «actor» sería técnicamente cierto y editorialmente confuso: en
     * esta bitácora el actor es quien toma una decisión sobre el manuscrito.
     */
    public function registrarRecepcion(RevistaEnvio $envio): RevistaEnvioEvento
    {
        return $this->escribir($envio, 'envio_recibido', [
            'a_estado' => $envio->estado,
            'visible_para_autor' => true,
        ], sinActor: true);
    }

    public function registrarCorreccionDelAutor(RevistaEnvio $envio, ?string $nota, int $numero, ?string $desde = null): RevistaEnvioEvento
    {
        return $this->escribir($envio, 'correccion_recibida', [
            // De dónde venía. Faltaba, y el historial registraba un cambio de
            // estado real —de «observado» a «corrección recibida»— sin decir de
            // dónde salía, justo lo contrario de lo que promete la tabla.
            'de_estado' => $desde,
            'a_estado' => $envio->estado,
            'nota_publica' => trim('Versión '.$numero.' recibida.'.($nota ? ' Nota del autor: '.$nota : '')),
            'visible_para_autor' => true,
        ], sinActor: true);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function escribir(RevistaEnvio $envio, string $tipo, array $datos, ?Model $actor = null, bool $sinActor = false): RevistaEnvioEvento
    {
        /*
         * El guard, explícito: auth('web'), nunca auth() a secas.
         *
         * Si un autor está en sesión, auth() devuelve el autor, y el expediente
         * diría que una decisión editorial la tomó el propio interesado.
         */
        $actor ??= auth('web')->user();

        /*
         * Los eventos que provoca el autor no tienen actor, ni siquiera cuando
         * hay un editor con sesión en el mismo navegador —el que prueba el
         * formulario público con el panel abierto—. Sin esto, la recepción y la
         * corrección quedaban firmadas por ese editor.
         */
        if ($sinActor) {
            $actor = null;
        }

        $evento = $envio->eventos()->create([
            'tipo' => $tipo,
            'de_estado' => $datos['de_estado'] ?? null,
            'a_estado' => $datos['a_estado'] ?? null,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            // Copia del nombre: sobrevive a que esa cuenta se borre algún día.
            // Las dos identidades nombran su campo distinto: «name» en los
            // usuarios del panel, «nombres»+«apellidos» —reunidos en
            // «nombre_completo»— en las cuentas de autor. La columna
            // es polimórfica, así que preguntar solo por «name» dejaba el
            // expediente diciendo «El sistema» en cuanto el actor fuera un autor.
            'actor_nombre' => $actor?->getAttribute('name') ?? $actor?->getAttribute('nombre_completo'),
            'nota_publica' => $datos['nota_publica'] ?? null,
            'nota_interna' => $datos['nota_interna'] ?? null,
            'visible_para_autor' => $datos['visible_para_autor'] ?? true,
            // Cuándo ocurrió de verdad; «created_at» lo pone Eloquent y dice
            // cuándo se escribió la línea. Son la misma fecha salvo cuando el
            // editor anota algo que pasó antes.
            'ocurrido_en' => $datos['ocurrido_en'] ?? now(),
        ]);

        $this->avisaAlAutor($evento);

        return $evento;
    }

    /**
     * Le escribe al autor, si procede.
     *
     * Se llama desde aquí —el único sitio por el que pasa todo evento— para
     * que no pueda darse el caso de que una decisión se registre y el aviso se
     * quede sin mandar porque alguien añadió un camino nuevo y no se acordó.
     *
     * Falla en silencio a propósito, igual que el aviso al equipo editorial de
     * RevistaSubmissionService: un servidor de correo caído no puede tumbar la
     * decisión editorial que ya está tomada y guardada.
     */
    private function avisaAlAutor(RevistaEnvioEvento $evento): void
    {
        // La misma comprobación que hace la página de Envíos para decidir si
        // promete avisos. Si se hicieran por separado, una podría prometer lo
        // que la otra no cumple.
        if (! app(AvisosAlAutorService::class)->avisaAlAutor() || ! MovimientoEnElEnvio::avisable($evento)) {
            return;
        }

        try {
            $envio = $evento->envio;
            $aviso = new MovimientoEnElEnvio($evento);

            /*
             * Con cuenta, a la cuenta. Sin ella, al correo que se declaró.
             *
             * Los envíos anteriores a las cuentas no tienen a quién notificar
             * como modelo, pero sí tienen la dirección con la que se
             * presentaron: Notification::route() sirve justo para eso.
             */
            if ($envio->autor) {
                $envio->autor->notify($aviso);

                return;
            }

            Notification::route('mail', $envio->email_institucional)->notify($aviso);
        } catch (\Throwable $excepcion) {
            report($excepcion);
        }
    }
}

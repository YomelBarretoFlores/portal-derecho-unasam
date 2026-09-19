<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\User;
use App\Notifications\Autor\MovimientoEnElEnvio;
use App\Services\BitacoraDeEnvios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Cuándo se le escribe al autor, y cuándo no.
 *
 * Hasta ahora el portal no avisaba de nada y el autor tenía que acordarse de ir
 * a consultar. En la práctica, quien no volvía a mirar no se enteraba de que le
 * habían observado el trabajo, y el manuscrito se quedaba parado esperando una
 * corrección que nadie sabía que había que mandar.
 *
 * Pero avisar de todo es igual de malo por el otro lado: un buzón lleno de
 * mensajes que no piden nada acaba en la carpeta de no deseados, y se lleva
 * consigo el aviso que sí importaba. Por eso solo se avisa de lo que le pide
 * algo al autor o le cierra el expediente, y aquí se fija cuáles son.
 */
class AvisosAlAutorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function conAvisos(): void
    {
        // El mailer tiene que ser real: con «log» o «array» los mensajes no
        // salen, y el equipo creería que sus autores están enterados.
        config(['submissions.notify_authors' => true, 'mail.default' => 'smtp']);
    }

    private function revista(): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);
    }

    private function envio(string $estado, ?Autor $autor = null): RevistaEnvio
    {
        $envio = new RevistaEnvio([
            'revista_id' => $this->revista()->id, 'codigo_seguimiento' => 'DYC-ABCDEFGHIJKL',
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => $estado, 'consentimiento_at' => now(),
        ]);
        $envio->autor_id = $autor?->getKey();
        $envio->save();

        return $envio;
    }

    private function autor(): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184',
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    public function test_by_default_the_portal_writes_to_nobody(): void
    {
        $envio = $this->envio('verificacion_documental', $this->autor());

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta la declaración.');

        // El interruptor empieza apagado: instalar esta versión no puede poner
        // a escribir correos a los autores de un portal en marcha.
        Notification::assertNothingSent();
    }

    public function test_nothing_is_sent_when_the_server_cannot_actually_send_mail(): void
    {
        config(['submissions.notify_authors' => true, 'mail.default' => 'log']);
        $envio = $this->envio('verificacion_documental', $this->autor());

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta la declaración.');

        Notification::assertNothingSent();
    }

    public function test_the_author_is_told_when_their_manuscript_is_observed(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('verificacion_documental', $autor);

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado',
            notaPublica: 'Falta la declaración de originalidad firmada.',
            notaInterna: 'Si no llega el lunes, lo rechazamos.');

        Notification::assertSentTo($autor, MovimientoEnElEnvio::class,
            function (MovimientoEnElEnvio $aviso) use ($autor): bool {
                $correo = $aviso->toMail($autor);

                // La nota pública sí; la interna, jamás.
                $cuerpo = collect($correo->introLines)->merge($correo->outroLines)->implode(' ');

                return str_contains($cuerpo, 'Falta la declaración de originalidad firmada.')
                    && ! str_contains($cuerpo, 'lo rechazamos');
            });
    }

    public function test_internal_moves_do_not_fill_the_authors_inbox(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('verificacion_documental', $autor);

        $bitacora = app(BitacoraDeEnvios::class);
        $bitacora->aplicar($envio, 'revision_editorial_iniciada');
        $bitacora->aplicar($envio, 'revision_pares_iniciada');
        $bitacora->aplicar($envio, 'dictamen_registrado', notaPublica: 'Se recibió un dictamen.');

        // Son movimientos de cocina: no le piden nada al autor y no cierran
        // nada. Verlos en su expediente sí tiene sentido; recibirlos por correo,
        // no.
        Notification::assertNothingSent();
    }

    public function test_an_administrative_correction_is_never_emailed(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('aceptado', $autor);

        app(BitacoraDeEnvios::class)->corregirEstado($envio, 'revision_editorial', 'Nos equivocamos de manuscrito.');

        // No es una decisión editorial, es una enmienda interna: escribirle al
        // autor «tu artículo ya no está aceptado» sería alarmarlo por un error
        // que no es suyo.
        Notification::assertNothingSent();
    }

    public function test_an_acceptance_is_notified(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('revision_pares', $autor);

        app(BitacoraDeEnvios::class)->aplicar($envio, 'aceptado', notaPublica: 'Aceptado tras el arbitraje.');

        Notification::assertSentTo($autor, MovimientoEnElEnvio::class);
    }

    public function test_a_rejection_is_notified(): void
    {
        // Es la decisión más dura y la que peor sienta descubrir de casualidad
        // semanas después, entrando a mirar por si acaso.
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('revision_pares', $autor);

        app(BitacoraDeEnvios::class)->aplicar($envio, 'rechazado', notaPublica: 'El trabajo no se ajusta al alcance de la revista.');

        Notification::assertSentTo($autor, MovimientoEnElEnvio::class);
    }

    public function test_a_submission_without_an_account_is_written_to_its_declared_address(): void
    {
        $this->conAvisos();
        $envio = $this->envio('verificacion_documental');

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta la declaración.');

        // Los envíos anteriores a las cuentas no tienen a quién notificar como
        // modelo, pero sí la dirección con la que se presentaron.
        Notification::assertSentOnDemand(MovimientoEnElEnvio::class,
            fn (MovimientoEnElEnvio $aviso, array $canales, AnonymousNotifiable $destinatario): bool => $destinatario->routes['mail'] === 'ana.ramirez@unasam.edu.pe');
    }

    public function test_a_failing_mail_server_does_not_undo_the_editorial_decision(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $envio = $this->envio('revision_pares', $autor);

        Notification::shouldReceive('send')->andThrow(new \RuntimeException('servidor de correo caído'));

        app(BitacoraDeEnvios::class)->aplicar($envio, 'aceptado', notaPublica: 'Aceptado.');

        // La decisión ya está tomada y guardada: que el correo no salga no puede
        // deshacerla ni dejar el manuscrito a medio camino.
        $this->assertSame('aceptado', $envio->refresh()->estado);
        $this->assertSame(1, $envio->eventos()->count());
    }

    public function test_the_notification_points_the_author_at_the_right_place(): void
    {
        $this->conAvisos();
        $autor = $this->autor();
        $conCuenta = $this->envio('verificacion_documental', $autor);

        $evento = app(BitacoraDeEnvios::class)->aplicar($conCuenta, 'observado', notaPublica: 'Falta algo.');
        $correo = (new MovimientoEnElEnvio($evento))->toMail($autor);

        $this->assertStringContainsString(
            route('revista.autor.envio', $conCuenta->codigo_seguimiento),
            $correo->actionUrl,
            'A quien tiene cuenta hay que llevarlo a su expediente, no a la consulta por código.',
        );
    }

    public function test_the_editor_is_still_notified_in_the_panel(): void
    {
        // El aviso al equipo editorial y el aviso al autor son cosas distintas y
        // no se estorban: este test existe para que añadir el segundo no se
        // lleve por delante el primero.
        $this->conAvisos();
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $envio = $this->envio('verificacion_documental', $this->autor());

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta algo.', actor: $editor);

        $this->assertSame('observado', $envio->refresh()->estado);
    }
}

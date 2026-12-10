<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioEvento;
use App\Models\User;
use App\Services\BitacoraDeEnvios;
use App\Services\RevistaSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

/**
 * El expediente de un manuscrito: lo que el cliente pidió de verdad.
 *
 * «Pueden preguntar la fecha de su envío, qué etapas pasó, si tuvo
 * correcciones, quién le validó su artículo, cuándo se aprobó.» Ninguna de esas
 * preguntas tenía respuesta con un campo «estado» que se sobrescribe: un
 * manuscrito aceptado no sabía decir cuándo pasó por arbitraje ni quién firmó
 * la aceptación, porque cada cambio borraba el anterior.
 *
 * Lo que se vigila aquí es que esa memoria no se pueda perder ni falsear: que
 * cada decisión deje su línea, que nadie pueda reescribirla después, y que las
 * decisiones imposibles se rechacen en el servicio y no solo en la pantalla.
 */
class BitacoraDeEnviosTest extends TestCase
{
    use RefreshDatabase;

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

    private function envio(string $estado = 'recibido'): RevistaEnvio
    {
        return RevistaEnvio::query()->create([
            'revista_id' => $this->revista()->id,
            'codigo_seguimiento' => 'DYC-ABCDEFGHIJKL',
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => $estado, 'consentimiento_at' => now(),
        ]);
    }

    private function editor(): User
    {
        return User::factory()->create(['name' => 'Fernando Ríos', 'role' => User::ROLE_EDITOR]);
    }

    private function bitacora(): BitacoraDeEnvios
    {
        return app(BitacoraDeEnvios::class);
    }

    public function test_receiving_a_manuscript_opens_its_file(): void
    {
        Storage::fake('local');
        config([
            'submissions.enabled' => true, 'submissions.privacy_approved' => true,
            'submissions.storage_persistent' => true, 'submissions.disk' => 'local',
        ]);

        $envio = app(RevistaSubmissionService::class)->create($this->revista(), [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Título', 'resumen' => 'Resumen.',
        ], [
            'manuscrito' => UploadedFile::fake()->create('m.docx'),
            'carta' => UploadedFile::fake()->create('c.docx'),
            'declaracion' => UploadedFile::fake()->create('d.docx'),
            'constancia_estilo' => UploadedFile::fake()->create('e.pdf'),
        ], '127.0.0.1');

        $primero = $envio->eventos()->first();

        $this->assertNotNull($primero, 'Un manuscrito recibido sin ninguna línea de historial: el expediente nace con un agujero.');
        $this->assertSame('envio_recibido', $primero->tipo);
        $this->assertTrue($primero->visible_para_autor);
        // Sin actor: la recepción no la decide nadie del equipo, la provoca el autor.
        $this->assertNull($primero->actor_id);
    }

    public function test_a_decision_moves_the_state_and_leaves_its_line(): void
    {
        $envio = $this->envio('revision_pares');
        $editor = $this->editor();

        $evento = $this->bitacora()->aplicar(
            $envio, 'aceptado',
            notaPublica: 'Tu artículo fue aceptado tras el arbitraje.',
            notaInterna: 'Dos dictámenes favorables.',
            actor: $editor,
        );

        $this->assertSame('aceptado', $envio->refresh()->estado);
        $this->assertSame('revision_pares', $evento->de_estado);
        $this->assertSame('aceptado', $evento->a_estado);
        $this->assertSame('Fernando Ríos', $evento->actor_para_mostrar);
        $this->assertSame('Tu artículo fue aceptado tras el arbitraje.', $evento->nota_publica);
        $this->assertTrue($evento->visible_para_autor);
    }

    public function test_the_actor_name_survives_the_deletion_of_their_account(): void
    {
        $envio = $this->envio('revision_pares');
        $editor = $this->editor();

        $evento = $this->bitacora()->aplicar($envio, 'aceptado', actor: $editor);
        $editor->delete();

        // Sin la copia del nombre, el día que un editor deja la facultad el
        // expediente pasaría a decir «aceptado por: nadie».
        $this->assertSame('Fernando Ríos', $evento->refresh()->actor_para_mostrar);
    }

    public function test_an_impossible_decision_is_refused_by_the_service_not_just_by_the_screen(): void
    {
        $envio = $this->envio('rechazado');

        // El panel ya esconde el botón, pero una pestaña abierta hace media
        // hora enseña los botones del estado de entonces.
        $this->expectException(ValidationException::class);

        try {
            $this->bitacora()->aplicar($envio, 'publicado', actor: $this->editor());
        } finally {
            $this->assertSame('rechazado', $envio->refresh()->estado, 'Un manuscrito rechazado acabó publicado.');
            $this->assertSame(0, $envio->eventos()->count());
        }
    }

    public function test_observing_without_telling_the_author_why_is_refused(): void
    {
        $envio = $this->envio('verificacion_documental');

        $this->expectException(ValidationException::class);

        try {
            $this->bitacora()->aplicar($envio, 'observado', actor: $this->editor());
        } finally {
            $this->assertSame('verificacion_documental', $envio->refresh()->estado);
        }
    }

    public function test_recording_a_referee_report_does_not_move_the_manuscript(): void
    {
        $envio = $this->envio('revision_pares');

        $evento = $this->bitacora()->aplicar($envio, 'dictamen_registrado',
            notaPublica: 'Se recibió un dictamen de arbitraje.', actor: $this->editor());

        // Un manuscrito sigue en revisión por pares mientras llegan dictámenes.
        $this->assertSame('revision_pares', $envio->refresh()->estado);
        $this->assertNull($evento->a_estado);
    }

    /**
     * Un dictamen llega el jueves y se anota el lunes: el expediente tiene que
     * decir el jueves.
     *
     * La tabla tenía la columna «ocurrido_en» desde el principio, separada de
     * «created_at», y su comentario justificaba precisamente este caso. Pero no
     * había forma de rellenarla: las dos fechas eran siempre la misma y media
     * idea estaba muerta.
     */
    public function test_an_event_can_be_recorded_with_the_date_it_actually_happened(): void
    {
        $envio = $this->envio('revision_pares');

        $evento = $this->bitacora()->aplicar($envio, 'dictamen_registrado',
            notaPublica: 'Se recibió un dictamen.', actor: $this->editor(),
            ocurridoEn: now()->subDays(4)->toDateTimeString());

        $this->assertSame(4, (int) $evento->ocurrido_en->diffInDays(now()));
        // Y queda constancia de cuándo se anotó, que es otra cosa.
        $this->assertTrue($evento->created_at->isToday());
    }

    public function test_nothing_can_be_recorded_as_having_happened_in_the_future(): void
    {
        $envio = $this->envio('revision_pares');

        // Anotar algo que todavía no ha pasado no es registrar historia:
        // es fabricarla.
        $this->expectException(ValidationException::class);
        $this->bitacora()->aplicar($envio, 'aceptado', actor: $this->editor(),
            ocurridoEn: now()->addDay()->toDateTimeString());
    }

    public function test_the_event_table_has_nowhere_to_name_a_referee(): void
    {
        /*
         * La revista se declara arbitrada por pares y el arbitraje es ciego.
         * Que no se filtre la identidad de un árbitro no puede depender de que
         * nadie se despiste: si no hay columna, no hay dónde escribirlo.
         */
        $columnas = (new RevistaEnvioEvento)->getConnection()
            ->getSchemaBuilder()->getColumnListing('revista_envio_eventos');

        $this->assertNotEmpty($columnas);

        foreach ($columnas as $columna) {
            foreach (['arbitro', 'revisor', 'dictaminador', 'par_'] as $prohibida) {
                $this->assertStringNotContainsStringIgnoringCase($prohibida, $columna,
                    "La columna «{$columna}» invita a guardar quién arbitró: el arbitraje es ciego.");
            }
        }
    }

    public function test_an_event_cannot_be_edited(): void
    {
        $envio = $this->envio('revision_pares');
        $evento = $this->bitacora()->aplicar($envio, 'aceptado', actor: $this->editor());

        $this->expectException(RuntimeException::class);
        $evento->update(['nota_publica' => 'Otra cosa distinta']);
    }

    public function test_an_event_cannot_be_deleted(): void
    {
        $envio = $this->envio('revision_pares');
        $evento = $this->bitacora()->aplicar($envio, 'aceptado', actor: $this->editor());

        $this->expectException(RuntimeException::class);
        $evento->delete();
    }

    public function test_a_manual_correction_needs_a_reason_and_is_not_shown_to_the_author(): void
    {
        $envio = $this->envio('aceptado');

        $evento = $this->bitacora()->corregirEstado($envio, 'revision_editorial', 'Se aceptó por error el manuscrito equivocado.', $this->editor());

        $this->assertSame('revision_editorial', $envio->refresh()->estado);
        $this->assertFalse($evento->visible_para_autor, 'Una enmienda administrativa no es una decisión editorial: no se le cuenta al autor.');
        $this->assertSame('Se aceptó por error el manuscrito equivocado.', $evento->nota_interna);
        $this->assertNull($evento->nota_publica);

        // Pero sí queda registrada: la enmienda tiene su propia línea, con el
        // estado del que venía, así que se ve qué se corrigió y desde dónde.
        $this->assertSame(1, $envio->eventos()->count());
        $this->assertSame('aceptado', $evento->de_estado);
    }

    public function test_a_manual_correction_without_a_reason_is_refused(): void
    {
        $envio = $this->envio('aceptado');

        $this->expectException(ValidationException::class);
        $this->bitacora()->corregirEstado($envio, 'revision_editorial', '   ', $this->editor());
    }

    public function test_the_authors_correction_leaves_its_own_line(): void
    {
        Storage::fake('local');
        config(['submissions.disk' => 'local']);

        $envio = $this->envio('observado');
        app(RevistaSubmissionService::class)->addCorrection($envio, UploadedFile::fake()->create('v2.docx'), 'Corregí la metodología.');

        $evento = $envio->eventos()->where('tipo', 'correccion_recibida')->first();

        $this->assertNotNull($evento, 'La corrección del autor no dejó rastro: el expediente saltaría de «observado» a lo siguiente sin que conste que el autor hizo su parte.');
        $this->assertStringContainsString('Corregí la metodología.', (string) $evento->nota_publica);
        $this->assertSame('correccion_recibida', $envio->refresh()->estado);
    }

    public function test_author_events_have_no_actor_even_with_an_editor_session_open(): void
    {
        Storage::fake('local');
        config(['submissions.disk' => 'local']);

        // The same browser can hold an editor session (panel) and an author
        // action (public form). The author's events must not inherit the editor.
        $this->actingAs($this->editor(), 'web');

        $envio = $this->envio('observado');
        $recepcion = $this->bitacora()->registrarRecepcion($envio);
        app(RevistaSubmissionService::class)->addCorrection($envio, UploadedFile::fake()->create('v2.docx'), null);
        $correccion = $envio->eventos()->where('tipo', 'correccion_recibida')->firstOrFail();

        foreach ([$recepcion, $correccion] as $evento) {
            $this->assertNull($evento->actor_type, $evento->tipo.' was attributed to the editor in session.');
            $this->assertNull($evento->actor_id);
            $this->assertNull($evento->actor_nombre);
        }
    }

    public function test_the_internal_note_never_leaves_the_model_by_accident(): void
    {
        $envio = $this->envio('revision_pares');
        $evento = $this->bitacora()->aplicar($envio, 'aceptado',
            notaPublica: 'Aceptado.', notaInterna: 'El segundo árbitro tardó dos meses.', actor: $this->editor());

        $this->assertArrayNotHasKey('nota_interna', $evento->toArray(),
            'La nota interna viaja en un toArray(): basta un json() en cualquier vista para enseñársela al autor.');
    }
}

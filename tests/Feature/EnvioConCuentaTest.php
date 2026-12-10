<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaLineaInvestigacion;
use App\Models\User;
use App\Services\BitacoraDeEnvios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * El envío deja de ser anónimo y el autor tiene por fin dónde consultarlo.
 *
 * Dos cosas se vigilan por encima de todo:
 *
 * 1. **Que nadie envíe a nombre de otro.** Los datos del autor ya no viajan en
 *    el formulario; se leen de la cuenta en el servidor. Hay una prueba que los
 *    manda a mano, como haría cualquiera con las herramientas del navegador, y
 *    comprueba que se ignoran.
 * 2. **Que nadie vea el expediente de otro.** El filtro va en la consulta, no
 *    en una comprobación posterior, y responde 404 en vez de 403 para que ni
 *    siquiera se pueda averiguar qué códigos existen.
 *
 * Y se prueban los DOS caminos —con cuentas y sin ellas—, porque el interruptor
 * puede estar apagado en el servidor y el camino anónimo tiene que seguir
 * funcionando mientras lo esté.
 */
class EnvioConCuentaTest extends TestCase
{
    use RefreshDatabase;

    private Revista $revista;

    private RevistaLineaInvestigacion $linea;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'submissions.enabled' => true, 'submissions.privacy_approved' => true,
            'submissions.storage_persistent' => true, 'submissions.disk' => 'local',
        ]);

        $this->revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);

        $this->linea = RevistaLineaInvestigacion::query()->create([
            'revista_id' => $this->revista->id, 'nombre' => 'Antropología jurídica', 'activa' => true,
        ]);
    }

    private function conCuentas(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);
    }

    private function autor(array $extra = []): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184', ...$extra,
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    /** @return array<string, mixed> */
    private function manuscrito(array $extra = []): array
    {
        return [
            'tipo_contribucion' => 'ensayo',
            'revista_linea_investigacion_id' => $this->linea->id,
            'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Un resumen breve del trabajo.',
            'manuscrito' => UploadedFile::fake()->create('m.docx'),
            'carta' => UploadedFile::fake()->create('c.docx'),
            'declaracion' => UploadedFile::fake()->create('d.docx'),
            'constancia_estilo' => UploadedFile::fake()->create('e.pdf'),
            'consentimiento' => '1',
            ...$extra,
        ];
    }

    /** @return array<string, string> */
    private function datosDeAutorEnElFormulario(): array
    {
        return [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
        ];
    }

    public function test_without_accounts_the_anonymous_four_step_form_still_works(): void
    {
        // El interruptor puede estar apagado en el servidor —hoy lo está—, y
        // mientras lo esté este camino es el único que hay.
        $html = $this->get(route('revista.envios'))->assertOk()->getContent();
        $this->assertSame(4, preg_match_all('/data-paso(?![\w-])/', $html));
        $this->assertStringContainsString('name="nombres"', $html);
        $this->assertStringContainsString('name="apellidos"', $html);
        // El país también aquí sale de la lista: si el formulario anónimo
        // siguiera siendo texto libre, la mitad de los envíos escaparía a la
        // normalización por el único camino que hoy está abierto.
        $this->assertStringContainsString('<option value="Perú"', $html);

        $this->post(route('revista.envios.store'), [...$this->datosDeAutorEnElFormulario(), ...$this->manuscrito()])
            ->assertRedirect(route('revista.envios'));

        $envio = RevistaEnvio::query()->firstOrFail();
        $this->assertNull($envio->autor_id);
        $this->assertSame('Ana Ramírez', $envio->nombre_completo);
    }

    /**
     * Una cuenta anterior a la separación puede no tener apellidos: la
     * migración deja sin partir los nombres de una sola palabra, en vez de
     * inventárselos. Esa persona tiene que poder seguir enviando.
     *
     * Exigírselos en la revalidación de lo ya guardado la dejaría fuera, y el
     * perfil tampoco la salvaría: allí los apellidos también son obligatorios.
     * El criterio es el mismo que con el país: estricto con lo que se teclea,
     * indulgente con lo que ya está en la base.
     */
    public function test_an_account_from_before_the_split_can_still_submit(): void
    {
        $this->conCuentas();
        $autor = $this->autor(['apellidos' => null]);

        $this->actingAs($autor, 'autor')->get(route('revista.envios'))->assertOk();

        $this->actingAs($autor, 'autor')
            ->post(route('revista.envios.store'), $this->manuscrito())
            ->assertSessionHasNoErrors();

        $envio = RevistaEnvio::query()->firstOrFail();
        $this->assertSame($autor->id, $envio->autor_id);
        $this->assertNull($envio->apellidos);
        $this->assertSame('Ana', $envio->nombre_completo);
    }

    /**
     * Lo que de verdad dolía: descubrir que falta un dato DESPUÉS de haber
     * subido los cuatro archivos. La redirección se los lleva por delante —un
     * navegador no deja volver a rellenar un campo de archivo— y hay que
     * elegirlos otra vez uno por uno. Por eso se comprueba al entrar.
     */
    public function test_an_account_with_something_missing_is_sent_to_the_profile_before_uploading_anything(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        // Un dato que la cuenta guardó antes de que se endureciera la regla.
        $autor->forceFill(['whatsapp' => '950061184'])->save();

        $this->actingAs($autor, 'autor')
            ->get(route('revista.envios'))
            ->assertRedirect(route('revista.autor.perfil'))
            ->assertSessionHasErrors('whatsapp');

        // Y al llegar allí se le dice por qué, no solo qué.
        $this->actingAs($autor, 'autor')
            ->withSession(['perfil_incompleto' => true])
            ->get(route('revista.autor.perfil'))
            ->assertOk()
            ->assertSee('Falta completar tu perfil antes de enviar.');
    }

    public function test_with_accounts_a_guest_is_invited_to_identify_instead_of_seeing_the_form(): void
    {
        $this->conCuentas();

        // La página sigue siendo pública: las normas y las fases se leen sin
        // sesión, que es justo lo que mira un evaluador de indexación.
        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $this->assertStringContainsString('identifícate', $html);
        $this->assertStringNotContainsString('name="manuscrito"', $html);

        $this->post(route('revista.envios.store'), $this->manuscrito())
            ->assertRedirect(route('revista.autor.acceso'));

        $this->assertSame(0, RevistaEnvio::query()->count());
    }

    public function test_closed_reception_answers_before_the_missing_session(): void
    {
        $this->conCuentas();
        config(['submissions.enabled' => false]);

        /*
         * Si se comprobara antes la cuenta, alguien llegaría a un portal con los
         * envíos cerrados, acabaría en la pantalla de acceso, se registraría,
         * confirmaría su correo… y solo entonces descubriría que la revista no
         * está recibiendo trabajos.
         */
        $this->post(route('revista.envios.store'), $this->manuscrito())->assertStatus(503);
    }

    public function test_with_a_session_the_author_fields_are_gone_and_there_are_three_steps(): void
    {
        $this->conCuentas();

        $html = $this->actingAs($this->autor(), 'autor')->get(route('revista.envios'))->assertOk()->getContent();

        $this->assertSame(3, preg_match_all('/data-paso(?![\w-])/', $html),
            'El asistente debería tener tres pasos: los datos del autor ya están en su cuenta.');

        // Ni editables ni ocultos: un campo de solo lectura se sigue pudiendo
        // enviar desde las herramientas del navegador.
        foreach (['nombres', 'documento_identidad', 'afiliacion', 'ciudad', 'pais', 'email_institucional', 'whatsapp', 'orcid'] as $campo) {
            $this->assertStringNotContainsString('name="'.$campo.'"', $html,
                "El campo «{$campo}» sigue viajando en el formulario: podría enviarse a nombre de otra persona.");
        }

        // Pero sí se le enseña lo que va a quedar escrito en su expediente.
        $this->assertStringContainsString('Envías como', $html);
        $this->assertStringContainsString('ana.ramirez@unasam.edu.pe', $html);
    }

    public function test_submitting_with_a_session_copies_the_declared_data_and_sets_the_owner(): void
    {
        $this->conCuentas();
        $autor = $this->autor();

        $this->actingAs($autor, 'autor')
            ->post(route('revista.envios.store'), $this->manuscrito())
            ->assertRedirect(route('revista.autor.envio', RevistaEnvio::query()->firstOrFail()->codigo_seguimiento));

        $envio = RevistaEnvio::query()->firstOrFail();

        $this->assertSame($autor->id, $envio->autor_id);
        $this->assertSame('Ana Ramírez', $envio->nombre_completo);
        // Copiados por separado, no reunidos en una sola columna: es lo que
        // permitirá citar «Ramírez, A.» sin tener que adivinar el corte.
        $this->assertSame('Ana', $envio->nombres);
        $this->assertSame('Ramírez', $envio->apellidos);
        $this->assertSame('ana.ramirez@unasam.edu.pe', $envio->email_institucional);
        $this->assertSame('45781236', $envio->documento_identidad);
    }

    public function test_the_declared_data_is_frozen_and_a_later_profile_edit_does_not_rewrite_it(): void
    {
        $this->conCuentas();
        $autor = $this->autor();

        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        $autor->update(['afiliacion' => 'Otra universidad', 'nombres' => 'Ana', 'apellidos' => 'Ramírez Vega']);

        /*
         * Esto es lo que convierte el envío en evidencia. Si los datos se
         * leyeran por la relación, corregir hoy la afiliación cambiaría lo que
         * dice un envío del año pasado —y con él, aquello a lo que se consintió
         * el día que se marcó «consentimiento_at»—.
         */
        $this->assertSame('UNASAM', $envio->refresh()->afiliacion);
        $this->assertSame('Ana Ramírez', $envio->nombre_completo);
    }

    public function test_author_data_posted_by_hand_is_ignored(): void
    {
        $this->conCuentas();
        $autor = $this->autor();

        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), [
            ...$this->manuscrito(),
            // Lo que escribiría alguien añadiendo campos desde el navegador.
            'nombres' => 'Otra', 'apellidos' => 'Persona',
            'email_institucional' => 'otra.persona@unasam.edu.pe',
            'documento_identidad' => '99999999',
            'autor_id' => 99999,
        ]);

        $envio = RevistaEnvio::query()->firstOrFail();

        $this->assertSame('Ana Ramírez', $envio->nombre_completo);
        $this->assertSame('ana.ramirez@unasam.edu.pe', $envio->email_institucional);
        $this->assertSame($autor->id, $envio->autor_id);
    }

    public function test_an_unverified_author_is_sent_to_confirm_before_submitting(): void
    {
        $this->conCuentas();
        $autor = $this->autor(['email_verified_at' => null]);
        $autor->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($autor, 'autor')
            ->post(route('revista.envios.store'), $this->manuscrito())
            ->assertRedirect(route('revista.autor.reenviar'));

        $this->assertSame(0, RevistaEnvio::query()->count());
    }

    public function test_the_author_sees_the_history_of_their_own_submission(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        app(BitacoraDeEnvios::class)->aplicar($envio, 'verificacion_iniciada',
            notaPublica: 'Estamos revisando que la documentación esté completa.',
            notaInterna: 'Le falta la constancia firmada; se lo decimos si no llega el lunes.');

        $html = $this->actingAs($autor, 'autor')
            ->get(route('revista.autor.envio', $envio->codigo_seguimiento))->assertOk()->getContent();

        $this->assertStringContainsString('Manuscrito recibido', $html);
        $this->assertStringContainsString('Estamos revisando que la documentación esté completa.', $html);

        // La nota interna vive en la misma fila que la pública. Si el filtro
        // fallara, el equipo editorial le estaría enseñando al autor lo que
        // escribió para sus compañeros.
        $this->assertStringNotContainsString('Le falta la constancia firmada', $html);
        $this->assertStringNotContainsString('se lo decimos si no llega el lunes', $html);
    }

    public function test_one_author_cannot_reach_another_authors_file(): void
    {
        $this->conCuentas();
        $ana = $this->autor();
        $this->actingAs($ana, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        $intruso = $this->autor(['email' => 'otro.autor@unasam.edu.pe']);

        // 404 y no 403: un 403 confirmaría que ese código existe, y bastaría con
        // ir probando para averiguar qué manuscritos hay en la revista.
        $this->actingAs($intruso, 'autor')
            ->get(route('revista.autor.envio', $envio->codigo_seguimiento))->assertNotFound();

        $this->actingAs($intruso, 'autor')
            ->get(route('revista.autor.envio.archivo', [$envio->codigo_seguimiento, 'manuscrito']))->assertNotFound();

        $this->actingAs($intruso, 'autor')
            ->get(route('revista.autor.mis-envios'))->assertOk()
            ->assertDontSee($envio->codigo_seguimiento);
    }

    public function test_the_author_can_download_their_own_files(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        $this->actingAs($autor, 'autor')
            ->get(route('revista.autor.envio.archivo', [$envio->codigo_seguimiento, 'manuscrito']))
            ->assertOk()->assertDownload();
    }

    public function test_the_author_corrects_from_their_file_without_any_code(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta la declaración firmada.');

        $this->actingAs($autor, 'autor')
            ->post(route('revista.autor.envio.correccion', $envio->codigo_seguimiento), [
                'manuscrito_corregido' => UploadedFile::fake()->create('v2.docx'),
                'nota_autor' => 'Adjunto la declaración.',
            ])->assertRedirect(route('revista.autor.envio', $envio->codigo_seguimiento));

        $this->assertSame('correccion_recibida', $envio->refresh()->estado);
        $this->assertSame(1, $envio->versiones()->count());
    }

    public function test_the_author_can_download_their_own_corrected_versions(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();
        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Ajusta la metodología.');
        $this->actingAs($autor, 'autor')->post(route('revista.autor.envio.correccion', $envio->codigo_seguimiento), [
            'manuscrito_corregido' => UploadedFile::fake()->create('v2.docx'),
        ]);

        $url = route('revista.autor.envio.version', [$envio->codigo_seguimiento, 1]);

        $this->actingAs($autor, 'autor')->get(route('revista.autor.envio', $envio->codigo_seguimiento))
            ->assertOk()->assertSee($url, false)->assertSee('Versión corregida 1');

        $this->actingAs($autor, 'autor')->get($url)
            ->assertOk()->assertDownload($envio->codigo_seguimiento.'-version-1.docx');

        $this->actingAs($autor, 'autor')
            ->get(route('revista.autor.envio.version', [$envio->codigo_seguimiento, 2]))->assertNotFound();

        // A fresh session: «auth.session» would otherwise log the intruder out
        // (302) for carrying the first author's password hash, hiding the 404.
        $this->flushSession();
        $intruso = $this->autor(['email' => 'otro.autor@unasam.edu.pe']);
        $this->actingAs($intruso, 'autor')->get($url)->assertNotFound();
    }

    public function test_the_author_sees_the_editorial_team_not_the_editors_name(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();

        $editor = User::factory()->create(['name' => 'Fernando Ríos', 'role' => User::ROLE_EDITOR]);
        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Ajusta la metodología.', actor: $editor);

        $this->actingAs($autor, 'autor')->get(route('revista.autor.envio', $envio->codigo_seguimiento))
            ->assertOk()
            ->assertDontSee('Fernando Ríos')
            ->assertSee('Registrado por el equipo editorial');
    }

    public function test_a_correction_cannot_be_smuggled_into_someone_elses_submission(): void
    {
        $this->conCuentas();
        $ana = $this->autor();
        $this->actingAs($ana, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();
        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta algo.');

        $intruso = $this->autor(['email' => 'otro.autor@unasam.edu.pe']);

        $this->actingAs($intruso, 'autor')
            ->post(route('revista.autor.envio.correccion', $envio->codigo_seguimiento), [
                'manuscrito_corregido' => UploadedFile::fake()->create('mio.docx'),
            ])->assertNotFound();

        $this->assertSame(0, $envio->refresh()->versiones()->count());
    }

    /**
     * Con cuentas, el código sirve para consultar, no para escribir.
     *
     * El formulario anónimo de corrección estaba oculto, pero la ruta seguía
     * aceptándolo: bastaba con saber el código y el correo —dos datos que
     * viajan en texto plano por correo y salen en los avisos automáticos— para
     * subir una versión sobre el manuscrito de otra persona sin identificarse.
     */
    public function test_the_anonymous_correction_cannot_touch_a_submission_that_has_an_owner(): void
    {
        $this->conCuentas();
        $autor = $this->autor();
        $this->actingAs($autor, 'autor')->post(route('revista.envios.store'), $this->manuscrito());
        $envio = RevistaEnvio::query()->firstOrFail();
        app(BitacoraDeEnvios::class)->aplicar($envio, 'observado', notaPublica: 'Falta algo.');

        $this->post(route('revista.envios.correction'), [
            'codigo_seguimiento' => $envio->codigo_seguimiento,
            'email_institucional_correccion' => $envio->email_institucional,
            'manuscrito_corregido' => UploadedFile::fake()->create('v2.docx'),
        ])->assertSessionHasErrors();

        $this->assertSame(0, $envio->refresh()->versiones()->count());
        $this->assertSame('observado', $envio->estado);
    }

    /**
     * Con la recepción cerrada, la página no puede invitar a enviar.
     *
     * La cabecera decía «Presenta tu manuscrito…» y dos palmos más abajo
     * «Recepción en línea cerrada»: la misma página contradiciéndose.
     */
    public function test_the_page_does_not_invite_you_to_submit_when_reception_is_closed(): void
    {
        $this->conCuentas();
        config(['submissions.enabled' => false]);

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $this->assertStringContainsString('Recepción en línea cerrada', $html);
        $this->assertStringNotContainsString('Presenta tu manuscrito', $html);
    }

    /**
     * Apagar las cuentas con una sesión viva no puede dejar un formulario
     * imposible de enviar: la vista y el POST tienen que mirar lo mismo.
     */
    public function test_switching_accounts_off_with_a_live_session_does_not_strand_the_form(): void
    {
        $this->conCuentas();
        $autor = $this->autor();

        // Se apagan las cuentas con la sesión ya abierta.
        config(['autores.enabled' => false]);

        $html = $this->actingAs($autor, 'autor')->get(route('revista.envios'))->assertOk()->getContent();

        // Si la página dibujara la variante con sesión, estos campos faltarían
        // y el servidor los seguiría exigiendo: siete errores incorregibles.
        foreach (['nombres', 'documento_identidad', 'email_institucional', 'whatsapp'] as $campo) {
            $this->assertStringContainsString('name="'.$campo.'"', $html,
                "Falta «{$campo}»: el formulario quedaría imposible de enviar.");
        }
    }

    public function test_a_guest_asking_for_my_submissions_lands_on_the_author_login(): void
    {
        $this->conCuentas();

        $this->get(route('revista.autor.mis-envios'))
            ->assertRedirect(route('revista.autor.acceso'));
    }
}

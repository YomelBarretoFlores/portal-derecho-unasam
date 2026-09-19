<?php

namespace Tests\Feature;

use App\Filament\Resources\RevistaEnvios\Pages\EditRevistaEnvio;
use App\Filament\Resources\RevistaEnvios\RelationManagers\EventosRelationManager;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\User;
use App\Services\BitacoraDeEnvios;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lo que el editor ve y puede pulsar en la pantalla de un manuscrito.
 *
 * El desplegable de nueve estados dejaba hacer cualquier cosa: publicar un
 * manuscrito rechazado estaba a un clic, y nada indicaba que fuera raro. Ahora
 * la pantalla solo ofrece las decisiones que caben desde el estado actual, y
 * eso hay que comprobarlo aquí: si los botones dejaran de depender del estado,
 * el servicio seguiría frenando el disparate —pero el editor se llevaría un
 * error incomprensible después de haber escrito su nota.
 */
class PanelDeDecisionesEditorialesTest extends TestCase
{
    use RefreshDatabase;

    private function entrarComo(string $rol): User
    {
        $usuario = User::factory()->create(['role' => $rol]);
        $this->actingAs($usuario);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        return $usuario;
    }

    private function envio(string $estado): RevistaEnvio
    {
        $revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);

        return RevistaEnvio::query()->create([
            'revista_id' => $revista->id, 'codigo_seguimiento' => 'DYC-ABCDEFGHIJKL',
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => $estado, 'consentimiento_at' => now(),
        ]);
    }

    public function test_the_screen_only_offers_the_decisions_that_fit_the_current_state(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('recibido');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->assertActionVisible('verificacion_iniciada')
            ->assertActionVisible('observado')
            ->assertActionVisible('rechazado')
            // Un manuscrito recién recibido no se acepta ni se publica de un
            // salto: antes tiene que pasar por revisión. Y no es que el botón
            // esté escondido: no llega a construirse, así que no hay nada que
            // invocar ni siquiera forzando la petición.
            ->assertActionDoesNotExist('aceptado')
            ->assertActionDoesNotExist('publicado')
            ->assertActionDoesNotExist('dictamen_registrado');
    }

    public function test_an_accepted_manuscript_can_be_published_and_nothing_else(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('aceptado');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->assertActionVisible('publicado')
            ->assertActionDoesNotExist('observado')
            ->assertActionDoesNotExist('rechazado');
    }

    public function test_a_closed_file_offers_no_ordinary_decision(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('publicado');

        $pantalla = Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()]);

        foreach (array_keys(RevistaEnvio::ACCIONES_EDITORIALES) as $accion) {
            $pantalla->assertActionDoesNotExist($accion);
        }
    }

    public function test_only_the_superadmin_sees_the_emergency_exit(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('recibido');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->assertActionHidden('corregir_estado');

        $this->entrarComo(User::ROLE_SUPER_ADMIN);

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->assertActionVisible('corregir_estado');
    }

    public function test_taking_a_decision_from_the_screen_writes_the_history(): void
    {
        $editor = $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('revision_pares');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->callAction('aceptado', [
                'nota_publica' => 'Tu artículo fue aceptado tras el arbitraje.',
                'nota_interna' => 'Dos dictámenes favorables.',
            ])
            ->assertHasNoActionErrors();

        $evento = $envio->refresh()->eventos()->latest('id')->first();

        $this->assertSame('aceptado', $envio->estado);
        $this->assertSame('aceptado', $evento->tipo);
        $this->assertSame($editor->name, $evento->actor_para_mostrar);
        $this->assertSame('Tu artículo fue aceptado tras el arbitraje.', $evento->nota_publica);
    }

    /**
     * Tras decidir, la pantalla tiene que quedar coherente con el estado nuevo.
     *
     * Filament construye los botones de cabecera una sola vez al arrancar el
     * componente. Sin rehacerlos, después de «Aceptar» seguían viéndose
     * «Observar» y «Rechazar», y no aparecía «Marcar como publicado». Y lo peor
     * no era verlos: era pulsarlos. El servicio rechazaba la transición con una
     * excepción bajo una clave que no existe en el modal, así que el editor
     * pulsaba y no ocurría nada visible.
     *
     * Lo que se comprueba aquí es la ficha, que sí es observable desde una
     * prueba. Los botones y el historial no lo son —los ayudantes de Filament
     * resuelven las acciones de una forma y la vista las pinta de otra, así que
     * la aserción pasaría con arreglo y sin él—, y por eso se recogen en el
     * mismo método del que depende esto: si alguien lo deshace, esta prueba cae.
     */
    public function test_after_a_decision_the_screen_shows_the_new_state(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('revision_pares');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->callAction('aceptado', ['nota_publica' => 'Aceptado tras el arbitraje.'])
            ->assertHasNoActionErrors()
            // El rótulo, no la clave: el campo es de solo lectura y muestra la
            // etiqueta que lee el editor.
            ->assertFormSet(['estado' => 'Aceptado']);

        $this->assertSame('aceptado', $envio->refresh()->estado);
    }

    /** El método que deja la pantalla coherente hace las tres cosas, no solo una. */
    public function test_the_refresh_covers_the_form_the_buttons_and_the_history(): void
    {
        $codigo = (string) file_get_contents(
            app_path('Filament/Resources/RevistaEnvios/Pages/EditRevistaEnvio.php'),
        );
        $metodo = substr($codigo, strpos($codigo, 'private function refrescarLaPantalla'));
        $metodo = substr($metodo, 0, strpos($metodo, "\n    }") + 6);

        $this->assertStringContainsString('fillForm()', $metodo, 'La ficha no se refresca.');
        $this->assertStringContainsString('cacheInteractsWithHeaderActions', $metodo,
            'Los botones de cabecera no se reconstruyen: quedarían los del estado anterior.');
        $this->assertStringContainsString("dispatch('refrescar-historial')", $metodo,
            'No se avisa al historial: la línea recién escrita no aparecería hasta recargar.');
    }

    public function test_observing_from_the_screen_demands_the_note(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('verificacion_documental');

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->callAction('observado', ['nota_publica' => ''])
            ->assertHasActionErrors(['nota_publica']);

        $this->assertSame('verificacion_documental', $envio->refresh()->estado);
    }

    public function test_the_history_panel_lists_what_happened(): void
    {
        $this->entrarComo(User::ROLE_EDITOR);
        $envio = $this->envio('revision_pares');
        app(BitacoraDeEnvios::class)->aplicar($envio, 'aceptado', notaPublica: 'Aceptado tras arbitraje.');

        Livewire::test(EventosRelationManager::class, [
            'ownerRecord' => $envio->refresh(),
            'pageClass' => EditRevistaEnvio::class,
        ])->assertOk()->assertCanSeeTableRecords($envio->eventos);
    }
}

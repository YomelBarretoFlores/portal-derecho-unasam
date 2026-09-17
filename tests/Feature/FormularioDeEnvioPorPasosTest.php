<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use App\Models\RevistaLineaInvestigacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El formulario de envío se reparte en pasos, pero eso es mejora progresiva.
 *
 * Los pasos los dibuja el navegador: esconden y enseñan trozos de un formulario
 * que está entero en el documento desde el principio. Si alguien «optimiza» eso
 * moviendo campos a otra página, creándolos con JavaScript o dejando el botón
 * de enviar en manos del guion, el formulario deja de funcionar sin JavaScript
 * y nadie se entera hasta que un autor no puede enviar su manuscrito.
 *
 * Por eso este test mira el HTML que sirve el servidor, no lo que se ve.
 */
class FormularioDeEnvioPorPasosTest extends TestCase
{
    use RefreshDatabase;

    private function revistaConLinea(): void
    {
        $revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        RevistaLineaInvestigacion::query()->create([
            'revista_id' => $revista->id, 'nombre' => 'Antropología jurídica', 'activa' => true,
        ]);
    }

    public function test_every_field_travels_in_the_first_response(): void
    {
        $this->revistaConLinea();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $campos = [
            'nombres', 'documento_identidad', 'afiliacion', 'ciudad', 'pais',
            'email_institucional', 'whatsapp', 'orcid', 'tipo_contribucion',
            'revista_linea_investigacion_id', 'titulo', 'resumen', 'coautores[]',
            'manuscrito', 'carta', 'declaracion', 'constancia_estilo', 'consentimiento',
        ];

        foreach ($campos as $campo) {
            $this->assertStringContainsString('name="'.$campo.'"', $html,
                "El campo «{$campo}» ya no viaja en la página: el formulario dejó de funcionar sin JavaScript.");
        }
    }

    public function test_the_submit_button_is_in_the_markup_and_not_drawn_by_the_script(): void
    {
        $this->revistaConLinea();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('Enviar manuscrito', $html);

        // Los dos botones de moverse entre pasos sí nacen ocultos: sin guion no
        // hay pasos. El de enviar, no; si alguien se lo lleva por delante, aquí
        // se entera.
        $this->assertMatchesRegularExpression(
            '/data-paso-enviar(?![^>]*\bhidden\b)/',
            $html,
            'El botón de enviar nace oculto: sin JavaScript nadie podría enviar el manuscrito.',
        );
    }

    /**
     * Los botones del índice nacen desactivados.
     *
     * Son mejora progresiva: sirven para saltar de un paso a otro, y sin
     * JavaScript no hay pasos entre los que saltar. Naciendo habilitados se
     * veían y se enfocaban con el tabulador como controles de verdad, y no
     * hacían absolutamente nada: quien navega con teclado o con lector de
     * pantalla se encontraba cuatro botones muertos antes del formulario.
     *
     * pintar() los enciende en cuanto el guion arranca.
     */
    public function test_the_step_index_buttons_are_born_disabled(): void
    {
        $this->revistaConLinea();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $botones = preg_match_all('/<button[^>]*data-ir-al-paso[^>]*>/', $html, $coincidencias);

        $this->assertGreaterThan(0, $botones, 'No se dibujó el índice de pasos.');

        foreach ($coincidencias[0] as $boton) {
            $this->assertStringContainsString('disabled', $boton,
                'Un botón del índice nace habilitado: sin JavaScript se puede pulsar y no hace nada.');
        }
    }

    public function test_the_four_steps_and_their_index_are_drawn(): void
    {
        $this->revistaConLinea();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        // «data-paso» a secas: los otros atributos de la familia llevan sufijo
        // (data-paso-atras, data-paso-enviar…) y no deben contarse.
        $this->assertSame(4, preg_match_all('/data-paso(?![\w-])/', $html),
            'El número de pasos cambió; el índice de arriba ya no dice la verdad.');

        foreach (['Datos del autor', 'Manuscrito', 'Archivos', 'Revisión y envío'] as $paso) {
            $this->assertStringContainsString($paso, $html);
        }
    }
}

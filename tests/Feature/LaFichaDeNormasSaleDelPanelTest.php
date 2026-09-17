<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La ficha rápida que encabeza «Normas para autores» estaba escrita a mano en
 * la plantilla: ocho datos que el equipo editorial no podía tocar.
 *
 * Tres de ellos —arbitraje, norma de citación y periodicidad— eran ya campos
 * del panel, duplicados aquí. O sea que cambiarlos en el panel no cambiaba la
 * página que lee un autor justo antes de enviar su manuscrito, que es donde más
 * caro sale equivocarse.
 */
class LaFichaDeNormasSaleDelPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_quick_facts_come_from_the_panel(): void
    {
        $this->revista([
            'normas_ficha' => [
                'Formato' => 'A4 · Garamond 12 · interlineado 1.5',
                'Autoría' => 'Máximo cuatro autores',
            ],
        ]);

        $this->get(route('revista.normas'))->assertOk()
            ->assertSee('A4 · Garamond 12 · interlineado 1.5')
            ->assertSee('Máximo cuatro autores');
    }

    public function test_changing_the_arbitration_system_in_the_panel_changes_this_page(): void
    {
        // Este es el fallo concreto que se venía a corregir: la plantilla decía
        // «Revisión por pares doble ciego» pasara lo que pasara en el panel.
        $revista = $this->revista([
            'sistema_arbitraje' => 'Revisión por pares abierta',
            'norma_citacion' => 'Vancouver',
            'periodicidad' => 'Anual',
        ]);

        $this->get(route('revista.normas'))->assertOk()
            ->assertSee('Revisión por pares abierta')
            ->assertSee('Vancouver')
            ->assertSee('Anual')
            ->assertDontSee('Revisión por pares doble ciego');

        $revista->update(['sistema_arbitraje' => 'Revisión por pares simple ciego']);

        $this->get(route('revista.normas'))->assertOk()
            ->assertSee('Revisión por pares simple ciego')
            ->assertDontSee('Revisión por pares abierta');
    }

    public function test_the_three_derived_facts_cannot_be_typed_by_hand(): void
    {
        // Si se pudieran teclear, volverían a poder contradecir a la cabecera.
        $blade = file_get_contents(resource_path('views/revista/normas.blade.php'));

        foreach (['Garamond', 'doble ciego', 'APA,', 'Semestral'] as $fijo) {
            $this->assertStringNotContainsString($fijo, $blade,
                "«{$fijo}» vuelve a estar escrito en la plantilla de normas en vez de en el panel.");
        }
    }

    public function test_an_empty_quick_sheet_invents_nothing(): void
    {
        $this->revista(['normas_ficha' => null]);

        // Sin ficha, quedan solo los tres derivados. No se rellena con valores
        // de ejemplo: una norma inventada en nombre de la facultad es peor que
        // un cuadro más corto.
        $html = $this->get(route('revista.normas'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Garamond', $html);
        $this->assertStringContainsString('Revisión por pares doble ciego', $html);
    }

    private function revista(array $extra = []): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>', 'enfoque_alcance' => '<p>Enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.',
            'periodicidad' => 'Semestral', 'sistema_arbitraje' => 'Revisión por pares doble ciego',
            'norma_citacion' => 'APA 7.ª edición', 'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas.</p>', 'introduccion_envios' => '<p>Introducción.</p>',
            'contenido_sobre' => '<p>Sobre.</p>', 'contenido_preservacion' => '<p>Preservación.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
            ...$extra,
        ]);
    }
}

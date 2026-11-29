<?php

namespace Tests\Feature;

use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The journal home without visual noise, laid out like Llalliq: content on the
 * left (presentation, current issue, scope) and fixed blocks with a navy title
 * on the right. Every fact appears once.
 */
class LaPortadaDeLaRevistaSinRuidoTest extends TestCase
{
    use RefreshDatabase;

    private function revista(): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura, Revista Científica de Derecho y Antropología Jurídica',
            'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Texto de presentación.</p>',
            'enfoque_alcance' => '<p>Texto de enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026',
            'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Resumen largo de lo que aprueba la resolución.',
            'periodicidad' => 'Semestral: enero-junio y julio-diciembre',
            'sistema_arbitraje' => 'Revisión por pares doble ciego',
            'norma_citacion' => 'APA 7.ª edición',
            'idiomas' => ['es', 'en'],
            'contacto_email' => 'revista-dc@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas oficiales.</p>',
            'normas_ficha' => ['Formato' => 'A4'],
            'contenido_politicas' => '<p>Políticas.</p>',
            'contenido_indexacion' => '<p>Indexación.</p>',
            'contenido_privacidad' => '<p>Privacidad.</p>',
            'estado_editorial' => 'published',
        ]);
    }

    private function portada(): string
    {
        return $this->get(route('revista'))->assertOk()->getContent();
    }

    public function test_repeated_facts_and_long_summary_are_gone(): void
    {
        $this->revista();

        $html = $this->portada();

        $this->assertStringNotContainsString('Credenciales académicas', $html);
        $this->assertStringNotContainsString('Resumen largo de lo que aprueba la resolución.', $html);
        // Each fact once: peer review and frequency live in the "Acerca" block.
        $this->assertSame(1, substr_count($html, 'Revisión por pares doble ciego'));
        $this->assertSame(1, substr_count($html, 'revista-dc@unasam.edu.pe</a>'));
    }

    public function test_the_side_blocks_follow_llalliq(): void
    {
        $this->revista();

        $html = $this->portada();

        $this->assertStringContainsString('bloque-revista', $html);
        $this->assertSeeInOrderHtml($html, [
            'Revista acreditada por el Fondo Editorial de la UNASAM',
            'Normas de publicación',
            'Enviar un artículo',
            'Formatos y plantillas',
            'Acerca',
            'Revisión por pares doble ciego',
            'Semestral: enero-junio y julio-diciembre',
            'APA 7.ª edición',
            'Español · Inglés',
            'revista-dc@unasam.edu.pe',
            'Ficha institucional',
            '063-2026',
        ]);
    }

    public function test_the_left_column_reads_presentation_then_issue_then_scope(): void
    {
        $this->revista();

        $html = $this->portada();

        $this->assertSeeInOrderHtml($html, ['Texto de presentación.', 'Primera edición', 'Texto de enfoque.']);
        // No duplicate buttons under the presentation, no empty archive box.
        $this->assertStringNotContainsString('btn btn-ghost', $html);
        $this->assertStringNotContainsString('Números publicados', $html);
    }

    public function test_the_marquee_is_not_shown_inside_the_journal(): void
    {
        $this->revista();

        $this->assertStringNotContainsString('class="marquee', $this->portada());
        $this->assertStringContainsString('class="marquee', $this->get(route('home'))->getContent());
    }

    public function test_inner_pages_drop_the_repeated_next_steps_and_colour_blocks(): void
    {
        $this->revista();

        foreach (['revista.sobre', 'revista.indexacion', 'revista.privacidad', 'revista.normas', 'revista.comite-editorial'] as $ruta) {
            $html = $this->get(route($ruta))->assertOk()->getContent();

            $this->assertStringNotContainsString('Continuar en la revista', $html, $ruta);
            $this->assertStringNotContainsString('bloque-color banda-revista', $html, $ruta);
        }
    }

    public function test_text_pages_carry_the_sidebar_like_llalliq(): void
    {
        $this->revista();

        foreach (['revista.sobre', 'revista.indexacion', 'revista.privacidad'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('Normas de publicación');
        }
    }

    /** @param list<string> $fragmentos */
    private function assertSeeInOrderHtml(string $html, array $fragmentos): void
    {
        $desde = 0;
        foreach ($fragmentos as $fragmento) {
            $posicion = strpos($html, $fragmento, $desde);
            $this->assertNotFalse($posicion, "Missing or out of order: {$fragmento}");
            $desde = $posicion + strlen($fragmento);
        }
    }
}

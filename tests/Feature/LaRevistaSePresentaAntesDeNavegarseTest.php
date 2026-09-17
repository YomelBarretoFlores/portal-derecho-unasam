<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use App\Models\RevistaAviso;
use App\Models\RevistaDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La revista es una publicación dentro del sitio, y su cabecera lo tiene que
 * decir antes de ofrecer por dónde moverse.
 *
 * La barra de secciones iba ENCIMA de la cabecera, así que lo primero que veía
 * el lector era un índice de una revista que aún no le habían presentado. Y no
 * había forma de volver a la portada de la publicación desde dentro: faltaba
 * «Presentación» en la tira, y de ahí venía la confusión entre «Revista» y
 * «Actual», que son dos páginas distintas a propósito.
 */
class LaRevistaSePresentaAntesDeNavegarseTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sections_bar_comes_after_the_journal_header(): void
    {
        $this->revistaPublicada();

        $html = $this->get(route('revista'))->assertOk()->getContent();

        $cabecera = strpos($html, 'banda-revista');
        $barra = strpos($html, 'barra-secciones');

        $this->assertNotFalse($cabecera, 'No se pinta la cabecera de la revista.');
        $this->assertNotFalse($barra, 'No se pinta la barra de secciones.');
        $this->assertLessThan($barra, $cabecera,
            'La barra de secciones vuelve a ir por encima de la cabecera: primero se dice '.
            'en qué publicación se está y luego por dónde moverse.');
    }

    public function test_the_journal_front_page_is_reachable_from_inside_the_journal(): void
    {
        $this->revistaPublicada();

        // La tira no lleva una entrada «Presentación»: Llalliq, la otra revista
        // de la UNASAM, tiene Actual · Archivos · Avisos · Acerca de y nada más.
        // A la portada se vuelve por la cabecera, que hace de masthead, igual
        // que en cualquier revista montada sobre OJS.
        $html = $this->get(route('revista.actual'))->assertOk()->getContent();

        $this->assertStringContainsString(
            'aria-label="Portada de Derecho y Cultura"', $html,
            'La cabecera de la revista ya no lleva a su portada: sin eso, desde dentro '.
            'de la publicación no hay forma de volver.');

        $barra = substr($html, strpos($html, 'Navegación de la revista') ?: 0, 1200);
        $this->assertStringNotContainsString('>Presentación<', $barra,
            'Vuelve una entrada «Presentación» a la tira: la portada se alcanza por el masthead.');
    }

    public function test_the_current_issue_page_offers_what_an_author_needs_and_takes_it_from_the_panel(): void
    {
        $revista = $this->revistaPublicada();

        RevistaDocumento::query()->create([
            'revista_id' => $revista->id, 'categoria' => 'formato',
            'titulo' => 'Plantilla editorial para artículos', 'url' => '/docs/plantilla.docx',
            'visible' => true, 'estado_editorial' => EditorialStatus::Published->value,
        ]);

        RevistaAviso::query()->create([
            'revista_id' => $revista->id, 'titulo' => 'Convocatoria permanente',
            'slug' => 'convocatoria-permanente', 'resumen' => 'Recepción abierta de manuscritos.',
            'contenido' => '<p>Detalle.</p>', 'fecha_publicacion' => today(),
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        $html = $this->get(route('revista.actual'))->assertOk()->getContent();

        // Los tres bloques de la derecha, y los tres salen del panel: la
        // presentación de la ficha, los formatos del recurso Documentos y la
        // convocatoria del recurso Avisos. Ni un texto escrito en la plantilla.
        $this->assertStringContainsString('Presentación de la revista para la prueba.', $html,
            'La presentación de la columna derecha no sale de la ficha de la revista.');
        $this->assertStringContainsString('Plantilla editorial para artículos', $html,
            'Los formatos de la columna derecha no salen del recurso Documentos.');
        $this->assertStringContainsString('Convocatoria permanente', $html,
            'La convocatoria de la columna derecha no sale del recurso Avisos.');
    }

    public function test_the_editorial_policies_page_no_longer_repeats_the_menu(): void
    {
        $this->revistaPublicada();

        $html = $this->get(route('revista.politicas'))->assertOk()->getContent();

        // «Comité editorial» sigue estando en la barra de secciones —ahí es donde
        // toca—, pero ya no se repite como tarjeta al pie de la página.
        $despuesDeLaBarra = substr($html, strpos($html, 'Continuar en la revista') ?: 0);

        $this->assertStringNotContainsString('Comité editorial', $despuesDeLaBarra,
            'El cierre de la página vuelve a repetir una entrada que ya está en el menú.');
    }

    private function revistaPublicada(): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación de la revista para la prueba.</p>',
            'enfoque_alcance' => '<p>Enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.',
            'periodicidad' => 'Semestral', 'sistema_arbitraje' => 'Revisión por pares doble ciego',
            'norma_citacion' => 'APA 7.ª edición', 'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas.</p>', 'introduccion_envios' => '<p>Introducción.</p>',
            'contenido_sobre' => '<p>Sobre la revista.</p>', 'contenido_preservacion' => '<p>Preservación.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);
    }
}

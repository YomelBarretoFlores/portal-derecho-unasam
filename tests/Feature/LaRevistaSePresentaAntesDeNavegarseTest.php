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

    public function test_the_editorial_policies_page_is_now_an_index_not_a_stub(): void
    {
        $revista = $this->revistaPublicada();

        \App\Models\RevistaPolitica::query()->create([
            'revista_id' => $revista->id, 'grupo' => 'acceso',
            'titulo' => 'Política de acceso abierto', 'slug' => 'politica-de-acceso-abierto',
            'resumen' => 'Condiciones de lectura y reutilización.',
            'contenido' => '<p>Texto de la política.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        // La página era un texto de 219 caracteres que remitía a otra página.
        // Ahora es el directorio de las políticas, agrupadas, con su resumen: es
        // lo que hace Llalliq y existe porque dieciséis políticas no caben en un
        // menú.
        $html = $this->get(route('revista.politicas'))->assertOk()->getContent();

        $this->assertStringContainsString('Acceso y derechos', $html, 'No se pinta el grupo.');
        $this->assertStringContainsString('Política de acceso abierto', $html);
        $this->assertStringContainsString('Condiciones de lectura y reutilización.', $html);
        $this->assertStringContainsString(
            'href="'.route('revista.politica', 'politica-de-acceso-abierto').'"', $html);
    }

    public function test_saving_a_published_policy_does_not_destroy_its_text(): void
    {
        $revista = $this->revistaPublicada();

        // El flujo editorial pone a true/false las columnas que devuelve
        // editorialPublicationAttributes(). Devolver ahí «contenido» —un campo
        // de texto, no una bandera— hacía que cada guardado de una política
        // publicada machacara su cuerpo con un 1. La política se veía en el
        // índice, con su título y su resumen, y al abrirla no había nada.
        $politica = \App\Models\RevistaPolitica::query()->create([
            'revista_id' => $revista->id, 'grupo' => 'etica',
            'titulo' => 'Directrices éticas', 'slug' => 'directrices-eticas',
            'resumen' => 'Normas de conducta.',
            'contenido' => '<p>Texto aprobado por el comité editorial.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        $this->assertStringContainsString('Texto aprobado por el comité editorial.',
            (string) $politica->fresh()->contenido,
            'Al guardar se ha perdido el texto de la política.');

        // Y se guarda otra vez, que es cuando de verdad muerde: el comité edita
        // el título y el cuerpo desaparece.
        $politica->update(['titulo' => 'Directrices éticas de la revista']);

        $this->assertStringContainsString('Texto aprobado por el comité editorial.',
            (string) $politica->fresh()->contenido);

        $this->get(route('revista.politica', 'directrices-eticas'))->assertOk()
            ->assertSee('Texto aprobado por el comité editorial.');
    }

    public function test_a_policy_published_without_text_is_never_shown(): void
    {
        $revista = $this->revistaPublicada();

        // Cinturón además de la validación del formulario: publicada pero sin
        // cuerpo no aparece ni se puede abrir. Una sección vacía cuenta como
        // incumplida ante un evaluador de indexación.
        \App\Models\RevistaPolitica::query()->create([
            'revista_id' => $revista->id, 'grupo' => 'acceso',
            'titulo' => 'Política de acceso abierto', 'slug' => 'acceso-abierto',
            'resumen' => 'Pendiente.', 'contenido' => null,
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        $this->get(route('revista.politicas'))->assertOk()->assertDontSee('Política de acceso abierto');
    }

    public function test_an_unpublished_policy_is_neither_listed_nor_reachable(): void
    {
        $revista = $this->revistaPublicada();

        // El comando deja las dieciséis en borrador para que el comité las
        // redacte. Mientras no tengan texto no pueden asomar por el sitio: una
        // política vacía publicada cuenta como sección incumplida ante un
        // evaluador de indexación.
        \App\Models\RevistaPolitica::query()->create([
            'revista_id' => $revista->id, 'grupo' => 'etica',
            'titulo' => 'Directrices éticas', 'slug' => 'directrices-eticas',
            'resumen' => 'Pendiente de redacción.', 'contenido' => null,
            'estado_editorial' => 'draft',
        ]);

        $this->get(route('revista.politicas'))->assertOk()->assertDontSee('Directrices éticas');
        $this->get(route('revista.politica', 'directrices-eticas'))->assertNotFound();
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

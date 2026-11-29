<?php

namespace Tests\Feature;

use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The journal masthead banner requested by the journal's direction.
 *
 * "ESE FONDO", over the reference banner, plus the corrections to the header
 * cards: "Revista acreditada por el Fondo Editorial de la UNASAM" first, then
 * "Arbitraje" and "Periodicidad: Semestral", "nada mas". The banner already
 * carries all of that drawn in, so the header shows the image as is, the way
 * Llalliq (the other UNASAM journal) does on every page.
 */
class ElBannerDeLaRevistaTest extends TestCase
{
    use RefreshDatabase;

    private const BANNER = 'img/revista/banner-derecho-y-cultura.jpg';

    private function revista(): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura, Revista Científica de Derecho y Antropología Jurídica',
            'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026',
            'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.',
            'periodicidad' => 'Semestral: enero-junio y julio-diciembre',
            'sistema_arbitraje' => 'Revisión por pares doble ciego',
            'norma_citacion' => 'APA 7.ª edición',
            'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas oficiales.</p>',
            'normas_ficha' => ['Formato' => 'A4'],
            'contenido_politicas' => '<p>Políticas.</p>',
            'contenido_indexacion' => '<p>Indexación.</p>',
            'contenido_privacidad' => '<p>Privacidad.</p>',
            'estado_editorial' => 'published',
        ]);
    }

    public function test_the_banner_travels_with_the_repository(): void
    {
        $ruta = public_path(self::BANNER);

        $this->assertFileExists($ruta);
        $this->assertGreaterThan(50_000, filesize($ruta));
    }

    #[DataProvider('paginasDeLaRevista')]
    public function test_every_journal_page_shows_the_banner_with_its_text_as_alt(string $ruta): void
    {
        $this->revista();

        $respuesta = $this->get($ruta)->assertOk();

        $respuesta->assertSee(self::BANNER, false);
        // The banner text is drawn into the image: the alt text must say it,
        // in the order the direction asked for.
        $respuesta->assertSeeInOrder([
            'Revista acreditada por el Fondo Editorial de la UNASAM',
            'Arbitraje: revisión por pares doble ciego',
            'Periodicidad: semestral',
        ], false);
    }

    public function test_the_journal_home_has_no_title_band_but_keeps_a_heading(): void
    {
        $this->revista();

        $html = $this->get('/revista')->assertOk()->getContent();

        $this->assertStringNotContainsString('cabecera-ilustrada', $html);
        $this->assertMatchesRegularExpression('/<h1 class="sr-only">[^<]*Derecho y Cultura/', $html);
    }

    public function test_inner_pages_show_a_plain_title_under_the_bar(): void
    {
        // Banner, bar, title, content, as Llalliq. The granate illustrated
        // band under the banner stacked two heavy headers.
        $revista = $this->revista();

        $html = $this->get('/revista/archivos')->assertOk()->getContent();

        $this->assertStringNotContainsString('cabecera-ilustrada', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Archivos\s*<\/h1>/', $html);
        $this->assertLessThan(strpos($html, '<h1'), strpos($html, 'barra-secciones'));
        // The old logo tile and citation card stay gone: the citation style
        // appears once, in the sidebar's "Acerca" block.
        $this->assertSame(1, substr_count($html, 'APA 7.ª edición'));
        $this->assertStringNotContainsString(Revista::LOGO_MINIATURA_PUBLIC_PATH, $html);

        // A page subtitle that only repeats the journal's (already in the
        // banner) is not printed again; a page's own subtitle is.
        $sobre = $this->get('/revista/sobre-la-revista')->assertOk()->getContent();
        $this->assertSame(0, substr_count(strip_tags(substr($sobre, strpos($sobre, '<main'))), 'Revista Científica de Derecho y Antropología Jurídica'));
        $this->assertStringContainsString('Ediciones anteriores y sus artículos.', $html);
    }

    public function test_the_presentation_logo_is_the_full_size_one_shown_large(): void
    {
        // "el logo es muy pequeño": the 160 px thumbnail at 80x80 is replaced
        // by the full logo, drawn large.
        $this->revista();

        $html = $this->get('/revista')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<img src="[^"]*'.preg_quote(Revista::LOGO_PUBLIC_PATH, '/').'"[^>]*width="176"/',
            $html,
        );
        $this->assertStringNotContainsString(Revista::LOGO_MINIATURA_PUBLIC_PATH, $html);
    }

    public function test_the_sections_bar_uses_navy_buttons(): void
    {
        $this->revista();

        $html = $this->get('/revista/archivos')->assertOk()->getContent();

        $this->assertStringContainsString('boton-seccion', $html);
        $this->assertStringNotContainsString('border-transparent text-stone-600', $html);
    }

    public function test_the_mobile_menu_and_dropdowns_use_the_bar_colours_not_granate(): void
    {
        // Desktop buttons are navy with the current section in gold; the
        // phone menu and the dropdown panels inherited the journal's granate
        // accent instead. The bar now sets its own accent.
        $this->revista();

        $html = $this->get('/revista/normas-para-autores')->assertOk()->getContent();
        $barra = substr($html, strpos($html, '<nav class="barra-secciones'));
        $barra = substr($barra, 0, strpos($barra, '</nav>'));

        $this->assertStringNotContainsString('granate', $barra);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.barra-secciones\s*\{[^}]*--acento:\s*var\(--color-navy-950\)/', $css);
        $this->assertMatchesRegularExpression('/\.barra-secciones \.opcion-movil\.esta-activo[^{]*\{[^}]*--color-gold-300/', $css);
    }

    /** @return array<string, array{string}> */
    public static function paginasDeLaRevista(): array
    {
        return [
            'portada' => ['/revista'],
            'actual' => ['/revista/actual'],
            'archivos' => ['/revista/archivos'],
            'normas' => ['/revista/normas-para-autores'],
            'envíos' => ['/revista/envios'],
        ];
    }
}

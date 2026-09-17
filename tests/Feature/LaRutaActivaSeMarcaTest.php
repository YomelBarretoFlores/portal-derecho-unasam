<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El visitante tiene que saber en qué sección está.
 *
 * El estado activo existía —un filete dorado de 20 px bajo el enlace y un
 * lavado gris en el grupo—, pero era tan discreto que el cliente no lo veía. Y
 * las entradas del desplegable no tenían estado ninguno: se abría el grupo y
 * las diez se veían iguales, aunque una fuera la página que se estaba leyendo.
 *
 * Ahora el estado se dice con color —el acento de la casa— y se marca en los
 * cuatro sitios: el grupo, la entrada del panel, el enlace suelto y el menú
 * plegable de móvil. Este test lo fija, porque es exactamente el tipo de
 * detalle que un barrido de estilos aplana sin que nadie se entere.
 */
class LaRutaActivaSeMarcaTest extends TestCase
{
    use RefreshDatabase;

    public static function paginasConGrupo(): array
    {
        return [
            'historia marca La Facultad' => ['historia', 'Historia'],
            'presentación marca El Programa' => ['presentacion', 'Presentación'],
            'blog marca Actualidad' => ['blog', 'Blog'],
            'documentos marca Transparencia' => ['documentos', 'Documentos normativos'],
        ];
    }

    #[DataProvider('paginasConGrupo')]
    public function test_the_current_page_is_marked_in_its_group_and_in_its_menu_entry(string $ruta, string $entrada): void
    {
        $html = $this->get(route($ruta))->assertOk()->getContent();

        // El grupo que contiene la página.
        $this->assertMatchesRegularExpression('/class="grupo-nav esta-activo"/', $html,
            "El grupo de «{$ruta}» no queda marcado en la barra.");

        // La entrada concreta dentro del panel, con su marca dorada.
        $this->assertMatchesRegularExpression(
            '/class="opcion-menu esta-activo"[^>]*>\s*'.preg_quote($entrada, '/').'/u', $html,
            "La entrada «{$entrada}» no queda marcada dentro de su desplegable.");

        // Y el menú plegable de móvil, que antes no tenía estado ninguno.
        $this->assertStringContainsString('opcion-movil esta-activo', $html,
            "El menú de móvil no marca la página actual en «{$ruta}».");
    }

    public function test_a_section_with_many_routes_stays_marked_in_its_inner_pages(): void
    {
        // La revista son quince páginas. Comparando solo la URL exacta, el
        // enlace se apagaba en cuanto se entraba en cualquiera de sus secciones.
        Revista::query()->create([
            'nombre' => 'Derecho y Cultura',
            'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>',
            'enfoque_alcance' => '<p>Enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026',
            'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.',
            'normas_publicacion' => '<p>Normas.</p>',
            'introduccion_envios' => '<p>Introducción.</p>',
            'contenido_preservacion' => '<p>Preservación.</p>',
            'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'contenido_sobre' => '<p>Sobre la revista.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        $html = $this->get(route('revista.sobre'))->assertOk()->getContent();

        $this->assertStringContainsString('class="enlace-nav esta-activo"', $html,
            'La revista deja de marcarse al entrar en una de sus secciones.');
    }

    public function test_the_active_state_fills_the_whole_item_and_is_not_just_a_line(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // El cliente rechazó el subrayado: «que no sea una simple línea, sino que
        // se coloree o contornee todo». El activo pinta FONDO, no un filete.
        foreach (['enlace-nav', 'grupo-nav', 'opcion-menu', 'enlace-movil'] as $clase) {
            $this->assertMatchesRegularExpression(
                '/\.'.$clase.'[^{}]*\.esta-activo[^{}]*\{[^}]*background-color:\s*var\(--acento\)/s',
                $css,
                "«{$clase}» no rellena el elemento activo con var(--acento): el acento es lo ".
                'que hace que la revista se marque en granate y el resto del sitio en navy.');
        }

        // Y el hover también colorea la pieza entera, no solo la letra.
        foreach (['enlace-nav', 'grupo-nav', 'opcion-menu'] as $clase) {
            $this->assertMatchesRegularExpression(
                '/\.'.$clase.':hover[^{}]*\{[^}]*background-color:\s*var\(--acento-tenue\)/s',
                $css,
                "«{$clase}» no colorea la pieza al pasar el ratón.");
        }

        // Y no vuelve el subrayado: el estado ya no se dice con un ::after.
        $this->assertDoesNotMatchRegularExpression(
            '/\.(enlace-nav|grupo-nav)[^{}]*::after\s*\{/s', $css,
            'Vuelve el filete bajo el enlace: el activo tiene que colorear la pieza entera.');

        // En móvil el grupo se TIÑE, no se rellena: relleno el grupo y relleno la
        // entrada de dentro quedaban dos bloques sólidos apilados.
        $this->assertMatchesRegularExpression(
            '/\.grupo-movil\.esta-activo[^{}]*\{[^}]*background-color:\s*var\(--acento-tenue\)/s',
            $css, 'El grupo del menú móvil se rellena en vez de teñirse.');
    }

    public function test_the_frosted_panel_never_bets_the_contrast_on_what_is_behind(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // El panel se abre sobre lo que toque: la fotografía del patio en la
        // portada, la banda navy, la banda granate de la revista. Medido sobre
        // el hero —lo más oscuro que puede quedar detrás— el texto del panel da
        // 6,26:1 al 90 % de blanco, pero solo 3,45:1 al 65 %, que es el cristal
        // líquido de verdad. Por debajo de 0,85 se incumple la AA.
        preg_match('/\.panel-menu\s*\{[^}]*\}|\.panel-menu\s*\{[^}]*background-color:\s*rgba\([^)]*\)/s', $css, $_);
        preg_match_all('/\.panel-menu\s*\{[^}]*background-color:\s*rgba\(255,\s*255,\s*255,\s*([\d.]+)\)/s', $css, $m);

        $this->assertNotEmpty($m[1], 'El panel del desplegable ya no declara su opacidad.');

        foreach ($m[1] as $alpha) {
            $this->assertGreaterThanOrEqual(0.85, (float) $alpha,
                'El panel del menú baja del 85 % de blanco: sobre el hero el texto cae por '.
                'debajo del 4,5:1 que exige la AA. La legibilidad no puede depender del scroll.');
        }

        // Y la escarcha solo se enciende si el navegador puede desenfocar y el
        // sistema no ha pedido menos transparencia: sin esto, «escarcha» se
        // convierte en «gris sucio» donde no hay backdrop-filter.
        $this->assertStringContainsString('prefers-reduced-transparency', $css,
            'La escarcha no respeta la preferencia de transparencia reducida del sistema.');
        $this->assertMatchesRegularExpression('/@supports\s*\(\(backdrop-filter/', $css,
            'La escarcha no está condicionada a que exista backdrop-filter.');
    }

    public function test_only_one_piece_in_the_bar_is_filled_with_the_accent(): void
    {
        // La Regla de la Pastilla Única: si el CTA al portal de la universidad
        // también se rellena, rellenarse deja de significar «estás aquí».
        $nav = file_get_contents(resource_path('views/components/nav.blade.php'));

        $this->assertStringNotContainsString('btn-primary', $nav,
            'Hay un botón relleno en la cabecera: compite con la pastilla de la sección activa.');
    }

    public function test_the_markup_does_not_re_introduce_utilities_that_would_beat_the_state(): void
    {
        // La Regla de la Capa que Gana: en Tailwind v4 «utilities» se emite
        // después de «components», así que un hover:bg-… o un text-navy-800
        // suelto en la plantilla ganaría a estas reglas por orden de cascada, no
        // por especificidad, y devolvería el activo al gris de antes.
        foreach (['nav-link', 'nav-dropdown'] as $componente) {
            $blade = file_get_contents(resource_path("views/components/{$componente}.blade.php"));

            $this->assertStringNotContainsString('hover:bg-stone', $blade,
                "«{$componente}» vuelve a pintar el hover con una utilidad.");
            $this->assertStringNotContainsString('hover:text-navy', $blade,
                "«{$componente}» vuelve a pintar el hover con una utilidad.");
        }
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La piel redondeada vive solo en la portada, y a propósito.
 *
 * El encargo fue «primero la página principal; si me parece bien, replicamos».
 * Mientras esa decisión esté pendiente, las dos pieles tienen que convivir: la
 * portada con esquinas curvas y píldoras, el resto del sitio con la geometría
 * recta de siempre, para poder compararlas abriendo dos pestañas.
 *
 * Se comprueba porque el fallo sería silencioso en las dos direcciones: si la
 * clase se escapa a todo el sitio nadie ve un error, solo un sitio distinto del
 * que se aprobó; y si se cae de la portada, la portada vuelve a la piel vieja
 * sin que nada avise.
 *
 * Cuando se decida replicarla, esta prueba es lo primero que hay que borrar.
 *
 * @see DESIGN.md, «La Regla de las Dos Pieles»
 */
class PielSuaveSoloEnLaPortadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_wears_the_soft_skin(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('piel-suave', false);
    }

    /** @return array<string, array{0: string}> */
    public static function paginasDelResto(): array
    {
        return [
            'presentación' => ['presentacion'],
            'plana docente' => ['docentes'],
            'blog' => ['blog'],
            'revista' => ['revista'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('paginasDelResto')]
    public function test_the_rest_of_the_site_keeps_the_straight_skin(string $ruta): void
    {
        $this->get(route($ruta))
            ->assertOk()
            ->assertDontSee('piel-suave', false);
    }

    /**
     * Las reglas de la piel nueva están dentro de su ámbito en la hoja de
     * estilos. Basta con que una se escriba sin el prefijo para que redondee
     * todo el sitio sin pasar por el <body>.
     */
    public function test_the_stylesheet_keeps_those_rules_scoped(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $bloque = strstr($css, 'PIEL SUAVE');
        $this->assertNotFalse($bloque, 'Ya no existe el bloque de la piel suave en app.css.');

        $bloque = substr($bloque, 0, strpos($bloque, '/* ---- Greca ----'));

        // Cada selector declarado en el bloque tiene que nombrar «piel-suave»,
        // salvo las piezas que solo se usan en la portada y ya nacen con su
        // propio nombre (baldosa, bloque de color, botón circular…).
        $propias = ['.baldosa', '.bloque-color', '.boton-circular', '.foto-suave', '.pill', '.aurora', '.pildora-marquesina', '.acordeon', '.testimonio'];

        preg_match_all('/^\s{4}(\.[^\{\n]+)\{/m', $bloque, $selectores);

        foreach ($selectores[1] as $selector) {
            $selector = trim($selector);

            if (str_contains($selector, 'piel-suave')) {
                continue;
            }

            // «contiene» y no «empieza por»: hay reglas como
            // «.group:hover .boton-circular» donde la pieza propia va al final.
            $esPropia = false;
            foreach ($propias as $propia) {
                if (str_contains($selector, $propia)) {
                    $esPropia = true;
                    break;
                }
            }

            $this->assertTrue(
                $esPropia,
                'El selector «'.$selector.'» se aplicaría a todo el sitio, no solo a la portada.',
            );
        }
    }
}

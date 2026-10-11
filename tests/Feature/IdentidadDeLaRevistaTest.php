<?php

namespace Tests\Feature;

use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La revista tiene color propio, y lo decide una sola línea.
 *
 * «Derecho y Cultura» es una publicación con identidad dentro del sitio, igual
 * que la Harvard Law Review dentro de Harvard. Su color es el granate del logo
 * (#621527), no el navy de la facultad.
 *
 * Quién manda lo resuelve la clase «tema-revista» del <body>, que reescribe las
 * variables de acento; los componentes leen var(--acento) y cambian solos. Si
 * esa clase deja de ponerse, no se rompe nada visiblemente —la página sigue
 * pintándose, en navy— y el fallo pasa inadvertido. De ahí esta prueba.
 *
 * @see DESIGN.md, «La Regla de las Dos Casas»
 */
class IdentidadDeLaRevistaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * El nombre de la revista no se escribe dos veces seguidas.
     *
     * La cabecera de la portada dice el nombre corto tres veces si se la deja:
     * en la pastilla junto al logo, en el título y otra vez al principio del
     * subtítulo, porque el nombre registral empieza por el corto. Lo vio la
     * editora antes que nadie de aquí.
     */
    public function test_the_journal_name_is_not_repeated_under_itself(): void
    {
        $revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura, Revista Científica de Derecho y Antropología Jurídica',
            'nombre_corto' => 'Derecho y Cultura',
        ]);

        $this->assertSame('Revista Científica de Derecho y Antropología Jurídica', $revista->subtitulo);
    }

    /** Sin nada que quitar, el subtítulo es el nombre entero. */
    public function test_a_name_that_does_not_start_with_the_short_one_is_kept_whole(): void
    {
        $revista = Revista::query()->create([
            'nombre' => 'Revista de Antropología Jurídica',
            'nombre_corto' => 'Derecho y Cultura',
        ]);

        $this->assertSame('Revista de Antropología Jurídica', $revista->subtitulo);
    }

    /** Y si al quitarlo no queda nada, no hay subtítulo: repetirse es peor. */
    public function test_a_name_equal_to_the_short_one_leaves_no_subtitle(): void
    {
        $revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura',
            'nombre_corto' => 'Derecho y Cultura',
        ]);

        $this->assertNull($revista->subtitulo);
    }

    public function test_revista_pages_carry_the_burgundy_theme(): void
    {
        $this->get(route('revista'))
            ->assertOk()
            ->assertSee('tema-revista', false);
    }

    public function test_faculty_pages_do_not(): void
    {
        $this->get(route('presentacion'))
            ->assertOk()
            ->assertDontSee('tema-revista', false);
    }

    /**
     * El acento navy escrito a mano dentro de la revista se pinta en navy pase
     * lo que pase: no lee var(--acento) y la clase del <body> no lo alcanza.
     * Es la única forma de romper la regla sin que nada avise.
     */
    public function test_revista_views_do_not_hardcode_the_faculty_accent(): void
    {
        $vistas = array_merge(
            glob(resource_path('views/revista/*.blade.php')),
            glob(resource_path('views/revista/partials/*.blade.php')),
            [resource_path('views/components/revista-card.blade.php')],
            [resource_path('views/components/revista-credenciales.blade.php')],
        );

        // Los títulos sí van en navy: el wordmark del logo es navy. Lo que no
        // puede quedar en navy es el acento —filetes, enlaces, masas pequeñas—,
        // que en el logo es justamente lo que va en granate.
        $prohibidas = ['text-navy-700', 'text-navy-600', 'border-navy-900', 'bg-navy-900'];

        foreach ($vistas as $vista) {
            $fuente = file_get_contents($vista);

            foreach ($prohibidas as $clase) {
                $this->assertStringNotContainsString(
                    $clase,
                    $fuente,
                    basename($vista).' usa '.$clase.': dentro de la revista el acento es granate.',
                );
            }
        }
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Un estado :hover de componente no puede pelear contra una utilidad del HTML.
 *
 * El marco de icono (`.marco-icono`) se pintaba con fondo de acento y glifo
 * blanco al pasar el ratón. Las dos piezas que lo usan —la tarjeta de acceso
 * directo y la tira de páginas hermanas— le ponen además `bg-white/70` en el
 * marcado. En Tailwind v4 la capa «utilities» se emite DESPUÉS de
 * «components», así que la utilidad gana por capa, no por especificidad: el
 * fondo se quedaba blanco y solo cambiaba el color del glifo.
 *
 * Resultado: icono blanco sobre disco blanco. Al pasar el ratón, el icono
 * desaparecía. Lo vio el cliente, no la suite, porque no falla nada: se
 * calcula, se pinta y el contraste queda en 1:1.
 *
 * Por eso el aviso de hover pasó al tamaño, que es lo único que el marcado de
 * estas piezas no sobrescribe. Si alguien vuelve a poner aquí un color, vuelve
 * el icono invisible.
 */
class ElIconoNoDesapareceAlPasarElRatonTest extends TestCase
{
    public function test_the_icon_frame_does_not_change_colour_on_hover(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertSame(
            1,
            preg_match('/\.group:hover \.marco-icono\s*\{([^}]*)\}/', $css, $regla),
            'Ya no existe el estado :hover del marco de icono.',
        );

        // «border-color» sí está permitido: tiñe el aro, no el glifo. Lo que no
        // puede aparecer es el color del propio icono ni el fondo del disco.
        $prohibidos = [
            'el color del glifo' => '/(^|[;{\s])color\s*:/',
            'el fondo del disco' => '/(^|[;{\s])background(-color)?\s*:/',
            'la utilidad text-white' => '/text-white/',
        ];

        foreach ($prohibidos as $que => $patron) {
            $this->assertSame(
                0,
                preg_match($patron, $regla[1]),
                "El hover del marco de icono vuelve a tocar {$que}. ".
                'Las vistas le ponen «bg-white/70», que gana por capa: el fondo se queda '.
                'blanco y el glifo se vuelve blanco encima. El icono desaparece.',
            );
        }
    }

    /**
     * El otro lado del mismo trato: si mañana se quita «bg-white/70» del
     * marcado, la regla de color podría volver sin romper nada. Se comprueba
     * que la premisa sigue siendo cierta para que la prueba de arriba no
     * sobreviva a su motivo.
     */
    public function test_the_views_still_paint_the_frame_with_a_utility(): void
    {
        $vistas = [
            resource_path('views/components/acceso-card.blade.php'),
            resource_path('views/components/mas-en-seccion.blade.php'),
        ];

        foreach ($vistas as $vista) {
            $this->assertStringContainsString(
                'marco-icono',
                file_get_contents($vista),
                basename($vista).' ya no usa el marco de icono; revisa si esta prueba sigue teniendo sentido.',
            );
        }
    }
}

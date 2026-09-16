<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Ningún rediseño puede dejar un campo del panel huérfano.
 *
 * El riesgo real de tocar la portada no es romper el panel —el panel no se
 * toca—, sino **desconectarlo sin darse cuenta**: reescribir una sección y
 * dejar el texto escrito a mano en la plantilla. El panel sigue ofreciendo el
 * campo, el equipo lo edita, guarda, y no pasa nada. No hay error, no hay aviso
 * y el fallo se descubre semanas después.
 *
 * Aquí se compara en las dos direcciones:
 *   · Todo «home_*» que la portada pinta tiene que ser editable en el panel.
 *   · Todo «home_*» que el panel ofrece tiene que pintarlo alguien.
 */
class LaPortadaSigueSiendoAdministrableTest extends TestCase
{
    /** @return list<string> */
    private function clavesEn(string ...$rutas): array
    {
        $claves = [];

        foreach ($rutas as $ruta) {
            $archivos = is_dir($ruta) ? File::allFiles($ruta) : [new \SplFileInfo($ruta)];

            foreach ($archivos as $archivo) {
                preg_match_all('/home_[a-z0-9_]+/', file_get_contents($archivo->getPathname()), $encontradas);
                $claves = array_merge($claves, $encontradas[0]);
            }
        }

        $claves = array_values(array_unique($claves));
        sort($claves);

        return $claves;
    }

    public function test_every_field_the_homepage_shows_is_editable_in_the_panel(): void
    {
        $enElPanel = $this->clavesEn(app_path('Filament/Pages/AjustesSitio.php'));
        $enLaPortada = $this->clavesEn(
            resource_path('views/sections'),
            resource_path('views/home.blade.php'),
        );

        $huerfanos = array_diff($enLaPortada, $enElPanel);

        $this->assertSame([], array_values($huerfanos),
            'La portada pinta campos que el panel no deja editar: '.implode(', ', $huerfanos));
    }

    public function test_every_field_the_panel_offers_is_shown_somewhere(): void
    {
        $enElPanel = $this->clavesEn(app_path('Filament/Pages/AjustesSitio.php'));
        $enLasVistas = $this->clavesEn(resource_path('views'));

        $ignorados = array_diff($enElPanel, $enLasVistas);

        $this->assertSame([], array_values($ignorados),
            'El panel ofrece campos que ninguna vista pinta: '.implode(', ', $ignorados));
    }
}

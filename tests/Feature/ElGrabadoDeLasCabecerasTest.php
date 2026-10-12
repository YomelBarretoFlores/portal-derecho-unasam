<?php

namespace Tests\Feature;

use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * La ilustración de la dirección de la revista, también en las cabeceras de la
 * facultad: «en todas las cabeceras».
 *
 * Aquí no puede ir la misma técnica que en la revista. Allí la banda es
 * granate oscuro y la ilustración va multiplicada por ella, que oscurece y
 * dibuja relieve. Estas cabeceras son papel claro con titular marino, y
 * multiplicar medios tonos sobre papel no dibuja nada: baja el papel entero a
 * un gris sucio. Está probado y descartado. Lo que se pone es un GRABADO —solo
 * las líneas, en marino— sobre el papel intacto.
 *
 * Lo que vigilan estas pruebas es lo que no se ve al mirar la página: que el
 * grabado llegue a todas las cabeceras, que no cruce a la otra casa, y que el
 * velo que lo atenúa bajo el texto siga dejando contraste suficiente.
 */
class ElGrabadoDeLasCabecerasTest extends TestCase
{
    use RefreshDatabase;

    private const WEBP = 'img/cabecera-grabado.webp';

    private const PNG = 'img/cabecera-grabado.png';

    public function test_the_engraving_travels_with_the_repository(): void
    {
        // Si alguien lo borra no hay error: la cabecera se queda en papel liso
        // y nadie se entera hasta que lo dice el cliente.
        foreach ([self::WEBP, self::PNG] as $archivo) {
            $this->assertFileExists(public_path($archivo));
            $this->assertGreaterThan(10_000, filesize(public_path($archivo)), "{$archivo} parece vacío o un marcador.");
        }

        // El PNG es solo respaldo para quien no tenga WebP, pero si alguien
        // regenera y se le olvida el WebP, todo el mundo se traga el pesado.
        $this->assertLessThan(
            filesize(public_path(self::PNG)),
            filesize(public_path(self::WEBP)),
            'El WebP debería pesar menos que el PNG; si no, sobra.',
        );
    }

    #[DataProvider('cabecerasDeLaFacultad')]
    public function test_every_faculty_header_carries_the_engraving(string $ruta): void
    {
        $respuesta = $this->get($ruta);

        $respuesta->assertOk();
        $respuesta->assertSee(self::WEBP, false);
        $respuesta->assertSee(self::PNG, false);
    }

    /**
     * La Regla de las Dos Casas, aplicada a la misma ilustración.
     *
     * Es el mismo dibujo en los dos sitios, pero no el mismo archivo ni la
     * misma técnica: granate multiplicado en la revista, grabado marino en la
     * facultad. Cruzarlos sería poner la casa equivocada en la cabecera.
     */
    public function test_neither_house_wears_the_other_treatment(): void
    {
        $facultad = $this->get('/historia');
        $facultad->assertDontSee('cabecera-ilustrada', false);
        $facultad->assertDontSee(Revista::FONDO_CABECERA_PUBLIC_PATH, false);

        $revista = $this->get('/revista');
        $revista->assertDontSee(self::WEBP, false);
        $revista->assertDontSee(self::PNG, false);
    }

    /**
     * La portada no se toca.
     *
     * Se propuso llevar la ilustración también al hero de la portada y se
     * descartó: ahí hay una FOTOGRAFÍA del patio con la Cordillera al fondo, y
     * cambiar una foto real del edificio por un dibujo del edificio es
     * justo lo que prohíbe «autoridad por sustancia, no por adorno»
     * (PRODUCT.md). Si alguien lo intenta, que sea a sabiendas.
     */
    public function test_the_home_hero_keeps_its_photograph(): void
    {
        $portada = $this->get('/');

        $portada->assertOk();
        $portada->assertSee('img/campus-derecho', false);
        $portada->assertDontSee(self::WEBP, false);
    }

    /**
     * El velo que deja legible el texto.
     *
     * El grabado se pinta al 55 % de tinta, que bajo un rótulo en stone-600 se
     * lo come. Encima lleva un velo del color de la banda que lo devuelve al
     * 14 %. Esta prueba lee los dos números del propio componente y rehace la
     * cuenta: si alguien sube la tinta o afloja el velo «para que se vea más»,
     * se entera aquí y no en una auditoría de accesibilidad.
     */
    public function test_the_veil_keeps_the_text_above_the_accessible_floor(): void
    {
        $componente = file_get_contents(resource_path('views/components/page-hero.blade.php'));

        preg_match('/class="h-full w-full object-cover opacity-(\d+)"/', $componente, $tinta);
        $this->assertNotEmpty($tinta, 'No se encontró la opacidad del grabado.');

        preg_match('/xl:hidden" style="background: rgba\(242, 236, 225, ([\d.]+)\)/', $componente, $velo);
        $this->assertNotEmpty($velo, 'No se encontró el velo plano que cubre el grabado bajo el texto.');

        // Lo que queda de tinta donde se escribe: el papel que el velo no tapa.
        $restante = ((int) $tinta[1] / 100) * (1 - (float) $velo[1]);

        $fondo = $this->mezcla('#17335c', '#f2ece1', $restante);

        // El titular es navy-900 y los rótulos stone-600, que es el más débil.
        $this->assertGreaterThanOrEqual(4.5, $this->contraste('#17335c', $fondo));
        $this->assertGreaterThanOrEqual(4.5, $this->contraste('#57534e', $fondo));
    }

    /** @return array<string, array{string}> */
    public static function cabecerasDeLaFacultad(): array
    {
        return [
            'presentación' => ['/presentacion'],
            'historia' => ['/historia'],
            'misión' => ['/mision'],
            'objetivos' => ['/objetivos'],
            'organigrama' => ['/organigrama'],
            'campo laboral' => ['/campo-laboral'],
            'plan 2023' => ['/plan-2023'],
            'competencias' => ['/competencias'],
            'perfil de ingreso' => ['/perfil-ingreso'],
            'perfil de egreso' => ['/perfil-egreso'],
            'docentes' => ['/docentes'],
            'comunicados' => ['/comunicados'],
            'blog' => ['/blog'],
            'documentos' => ['/documentos'],
        ];
    }

    private function mezcla(string $frente, string $fondo, float $parte): string
    {
        [$fr, $fg, $fb] = $this->canales($frente);
        [$dr, $dg, $db] = $this->canales($fondo);

        return sprintf(
            '#%02x%02x%02x',
            (int) round($fr * $parte + $dr * (1 - $parte)),
            (int) round($fg * $parte + $dg * (1 - $parte)),
            (int) round($fb * $parte + $db * (1 - $parte)),
        );
    }

    private function contraste(string $a, string $b): float
    {
        $la = $this->luminancia($a);
        $lb = $this->luminancia($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private function luminancia(string $hex): float
    {
        $lineal = array_map(function (int $canal): float {
            $c = $canal / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $this->canales($hex));

        return 0.2126 * $lineal[0] + 0.7152 * $lineal[1] + 0.0722 * $lineal[2];
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function canales(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}

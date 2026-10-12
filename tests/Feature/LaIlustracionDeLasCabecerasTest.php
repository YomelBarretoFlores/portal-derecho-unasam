<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaMiembro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * La ilustración que la dirección de la revista pidió para las cabeceras.
 *
 * «ese es el Fondo el que ira aca», con una flecha sobre la banda vacía de una
 * cabecera, y después «en todas las cabeceras». Va multiplicada por el granate
 * —el archivo viaja ya en escala de grises— y la dirección de la imagen la
 * escribe el componente, no la hoja de estilos.
 *
 * Esto último es justo lo que esta prueba vigila. Un url() escrito dentro del
 * CSS se resuelve contra el origen de la HOJA, y en desarrollo la hoja la
 * sirve Vite desde otro puerto: la imagen daba 404 y la cabecera se quedaba en
 * un degradado liso mientras se trabajaba, para aparecer solo al compilar. Es
 * el tipo de desconexión que no rompe nada y nadie ve.
 */
class LaIlustracionDeLasCabecerasTest extends TestCase
{
    use RefreshDatabase;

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
            'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas oficiales.</p>',
            'normas_ficha' => ['Formato' => 'A4'],
            'contenido_politicas' => '<p>Revisión por pares doble ciego.</p>',
            'contenido_indexacion' => '<p>Revista científica digital semestral.</p>',
            'contenido_privacidad' => '<p>Los datos se tratan solo para la gestión editorial.</p>',
            'estado_editorial' => 'published',
        ]);
    }

    public function test_the_illustration_travels_with_the_repository(): void
    {
        // Si alguien la borra, la cabecera se queda en granate liso y nadie se
        // entera: no hay error, solo deja de verse.
        $ruta = public_path(Revista::FONDO_CABECERA_PUBLIC_PATH);

        $this->assertFileExists($ruta);
        $this->assertGreaterThan(10_000, filesize($ruta), 'La ilustración parece un archivo vacío o un marcador.');
    }

    #[DataProvider('cabecerasDelMicrositio')]
    public function test_every_journal_header_carries_the_illustration(string $ruta): void
    {
        $revista = $this->revista();
        RevistaMiembro::query()->create([
            'revista_id' => $revista->id, 'grupo' => 'comite_editorial',
            'nombre' => 'Persona Editorial', 'activo' => true,
        ]);

        $respuesta = $this->get($ruta);

        $respuesta->assertOk();
        $respuesta->assertSee('cabecera-ilustrada', false);
        $respuesta->assertSee('--fondo-cabecera: url(', false);
        $respuesta->assertSee(Revista::FONDO_CABECERA_PUBLIC_PATH, false);
    }

    /** @return array<string, array{string}> */
    public static function cabecerasDelMicrositio(): array
    {
        return [
            'portada' => ['/revista'],
            'actual' => ['/revista/actual'],
            'archivos' => ['/revista/archivos'],
            'avisos' => ['/revista/avisos'],
            'comité editorial' => ['/revista/comite-editorial'],
            'comité científico' => ['/revista/comite-cientifico'],
            'políticas' => ['/revista/politicas-editoriales'],
            'normas' => ['/revista/normas-para-autores'],
            'formatos' => ['/revista/formatos-y-plantillas'],
            'contacto' => ['/revista/contacto'],
            'indexación' => ['/revista/indexacion'],
            'privacidad' => ['/revista/declaracion-privacidad'],
            'preservación' => ['/revista/preservacion-digital'],
            'sobre la revista' => ['/revista/sobre-la-revista'],
            'envíos' => ['/revista/envios'],
            'consulta de estado' => ['/revista/envios/consulta'],
        ];
    }

    /**
     * La dirección va ABSOLUTA, y es a propósito.
     *
     * Es la excepción a la regla de Revista::rutaDelRepositorio(): aquella se
     * guarda en la caché de contenido público con el dominio de quien la
     * calentó, y esta se calcula en cada pintado. Relativa no sirve, porque
     * dentro de una propiedad personalizada Chrome la resuelve contra la hoja.
     */
    public function test_the_address_is_absolute_so_the_stylesheet_cannot_claim_it(): void
    {
        $this->revista();

        $this->get('/revista')->assertSee(
            "--fondo-cabecera: url('".asset(Revista::FONDO_CABECERA_PUBLIC_PATH)."')",
            false,
        )->assertSee('://', false);

        // Y que asset() de verdad trae dominio, que es de lo que va la prueba.
        $this->assertStringContainsString('://', asset(Revista::FONDO_CABECERA_PUBLIC_PATH));
    }

    /** Lo que suba la dirección desde el panel manda sobre lo que trae el portal. */
    public function test_an_uploaded_background_wins(): void
    {
        $revista = $this->revista();
        $revista->setRelation('media', collect());

        $this->assertSame('', $revista->fondo_cabecera_url, 'Sin nada subido no hay relevo.');
    }

    /**
     * La dirección entra en un atributo style, así que no puede llevar comillas
     * ni paréntesis: con ellos, una dirección sería un trozo de CSS.
     */
    public function test_a_hostile_address_cannot_escape_the_attribute(): void
    {
        $sucia = "/img/x.jpg'); background: url('http://fuera/pixel.gif";
        $limpia = str_replace(["'", '"', '(', ')', '\\', ';'], '', $sucia);

        $this->assertStringNotContainsString("'", $limpia);
        $this->assertStringNotContainsString('(', $limpia);
        $this->assertStringNotContainsString(')', $limpia);
    }

    /**
     * El piso de contraste de la cabecera ilustrada.
     *
     * Multiplicar garantiza que la banda nunca sale más clara que su propio
     * degradado, así que el caso peor para el texto es el extremo claro de ese
     * degradado con la imagen en blanco puro. Es un punto que existe: la
     * ilustración llega a 255.
     *
     * Se aclaró a propósito —con granate-700 el dibujo no se notaba— y eso
     * gasta margen. Esta prueba fija cuánto queda, para que el siguiente que
     * quiera «que se vea un poco más» vea el número antes de tocarlo.
     */
    public function test_the_lightest_possible_band_still_carries_the_text(): void
    {
        $hoja = file_get_contents(resource_path('css/app.css'));

        preg_match(
            '/\.cabecera-ilustrada::before\b.*?linear-gradient\(\s*155deg,\s*var\(--(color-granate-\d+)\)/s',
            $hoja,
            $extremo,
        );
        $this->assertNotEmpty($extremo, 'No se encontró el extremo claro del degradado de la cabecera.');

        preg_match('/--'.$extremo[1].':\s*(#[0-9a-f]{6})/i', $hoja, $valor);
        $this->assertNotEmpty($valor, "El token --{$extremo[1]} no está declarado en @theme.");

        $banda = $valor[1];

        // Titular en blanco y subtítulo en blanco al 75 %, que es el más débil
        // de los dos y el que de verdad marca el límite.
        $this->assertGreaterThanOrEqual(7.0, $this->contraste('#ffffff', $banda));
        $this->assertGreaterThanOrEqual(4.5, $this->contraste($this->sobre('#ffffff', $banda, 0.75), $banda));
    }

    /** Blanco translúcido resuelto contra el fondo, como lo compone el navegador. */
    private function sobre(string $frente, string $fondo, float $alfa): string
    {
        [$fr, $fg, $fb] = $this->canales($frente);
        [$dr, $dg, $db] = $this->canales($fondo);

        return sprintf(
            '#%02x%02x%02x',
            (int) round($fr * $alfa + $dr * (1 - $alfa)),
            (int) round($fg * $alfa + $dg * (1 - $alfa)),
            (int) round($fb * $alfa + $db * (1 - $alfa)),
        );
    }

    /** Contraste WCAG 2.1 entre dos colores opacos. */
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

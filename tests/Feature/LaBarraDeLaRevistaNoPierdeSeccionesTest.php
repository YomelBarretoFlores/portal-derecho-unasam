<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RutaLaravel;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * La barra de la revista se reagrupó de ocho entradas visibles a cinco: tres
 * sueltas —Actual, Archivos, Avisos— y dos grupos, «Envíos» y «Acerca de».
 *
 * Reagrupar es exactamente la operación en la que se pierde una página sin que
 * nadie lo note: baja de nivel, nadie la echa de menos y sigue publicada y
 * respondiendo 200 sin que se pueda llegar a ella. Este test enumera las rutas
 * de la revista desde el enrutador —no desde una lista escrita a mano— y exige
 * que todas estén en la barra.
 */
class LaBarraDeLaRevistaNoPierdeSeccionesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Secciones de la revista que deben ser alcanzables desde su barra.
     *
     * Se excluyen las de detalle —un número, un artículo—, a las que se llega
     * desde su índice; las descargas del panel, que no son páginas; y la
     * portada de la publicación, que se alcanza por la cabecera, que hace de
     * masthead como en cualquier revista sobre OJS.
     *
     * Las de «.autor.» quedan fuera por lo mismo que las del panel: son las
     * pantallas de cuenta —entrar, registrarse, recuperar la contraseña—, y no
     * son secciones de la revista. Algunas exigen sesión y ninguna podría
     * responder 200 a un visitante, que es lo que comprueba el test de abajo.
     * El enlace a la cuenta vive en la barra, pero como acceso, no como sección.
     *
     * @return array<int, string>
     */
    private function seccionesDeLaRevista(): array
    {
        return collect(Route::getRoutes()->getRoutesByMethod()['GET'] ?? [])
            ->filter(fn (RutaLaravel $r): bool => str_starts_with((string) $r->getName(), 'revista'))
            ->reject(fn (RutaLaravel $r): bool => str_contains($r->uri(), '{'))
            ->reject(fn (RutaLaravel $r): bool => str_contains((string) $r->getName(), '.admin.'))
            ->reject(fn (RutaLaravel $r): bool => str_contains((string) $r->getName(), '.autor.'))
            ->reject(fn (RutaLaravel $r): bool => $r->getName() === 'revista')
            ->map(fn (RutaLaravel $r): string => (string) $r->getName())
            ->unique()->values()->all();
    }

    public function test_no_section_is_lost_when_the_bar_is_regrouped(): void
    {
        $this->revistaPublicada();

        $barra = $this->barraDe($this->get(route('revista.actual'))->assertOk()->getContent());

        $ausentes = collect($this->seccionesDeLaRevista())
            ->reject(fn (string $nombre): bool => str_contains($barra, 'href="'.route($nombre).'"'))
            ->all();

        $this->assertSame([], $ausentes,
            'Secciones publicadas a las que ya no se llega desde la barra de la revista: '
            .implode(', ', $ausentes));
    }

    public function test_the_bar_shows_five_entries_and_not_eight(): void
    {
        $this->revistaPublicada();

        $barra = $this->barraDe($this->get(route('revista.actual'))->assertOk()->getContent());
        $tira = substr($barra, strpos($barra, 'hidden max-w-7xl') ?: 0);

        // Tres sueltas y dos grupos.
        foreach (['Actual', 'Archivos', 'Avisos', 'Envíos', 'Acerca de'] as $entrada) {
            $this->assertMatchesRegularExpression('/>\s*'.preg_quote($entrada, '/').'\s*</u', $tira,
                "Falta la entrada «{$entrada}» en la tira de la revista.");
        }

        // Y son CINCO, no ocho: si alguien saca una entrada de su grupo «para
        // que se vea más», la tira vuelve a crecer sin que nadie lo note.
        preg_match_all('/<(?:a|button)[^>]*class="[^"]*(?:shrink-0 rounded-full|rounded-full border px-4)[^"]*"/', $tira, $m);

        $this->assertCount(5, $m[0],
            'La tira de la revista ya no tiene cinco entradas visibles: se reagrupó de ocho a '.
            'cinco precisamente porque cuatro de ellas contestaban la misma pregunta.');
    }

    public function test_the_groups_open_on_hover_like_the_site_menu(): void
    {
        $this->revistaPublicada();

        $barra = $this->barraDe($this->get(route('revista.actual'))->assertOk()->getContent());

        $this->assertStringContainsString('@mouseenter="open = true"', $barra,
            'Los grupos de la revista ya no se abren al acercar el ratón: en el menú del '.
            'sitio sí, y dos barras pegadas una encima de otra no pueden comportarse distinto.');

        // El botón tiene que seguir abriendo por su cuenta: con clic, con toque y
        // con Enter o Espacio. El ratón es un añadido, no el único camino.
        $this->assertStringContainsString('@click="open = ! open"', $barra);

        // Y el hueco entre el botón y el panel va como relleno del contenedor,
        // no como margen: con margen es zona muerta, el ratón la cruza, dispara
        // mouseleave y el menú se cierra en la cara del que iba a pulsarlo.
        $this->assertDoesNotMatchRegularExpression(
            '/x-show="open"[^>]*class="[^"]*\bmt-\d/', $barra,
            'El panel del grupo vuelve a separarse con margen: eso deja una zona muerta '.
            'entre el botón y el menú y lo cierra al cruzarla.');
    }

    public function test_every_section_of_the_bar_answers(): void
    {
        $this->revistaPublicada();

        foreach ($this->seccionesDeLaRevista() as $nombre) {
            $this->get(route($nombre))->assertOk();
        }
    }

    private function barraDe(string $html): string
    {
        $inicio = strpos($html, 'Navegación de la revista');
        $this->assertNotFalse($inicio, 'No se pinta la barra de la revista.');

        return substr($html, $inicio, strpos($html, '</nav>', $inicio) - $inicio + 6000);
    }

    private function revistaPublicada(): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>', 'enfoque_alcance' => '<p>Enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas.</p>', 'introduccion_envios' => '<p>Introducción.</p>',
            'contenido_sobre' => '<p>Sobre la revista.</p>', 'contenido_preservacion' => '<p>Preservación.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);
    }
}

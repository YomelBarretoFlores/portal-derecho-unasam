<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Comunicado;
use App\Models\Setting;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * El hero de la portada muestra una tira con lo último publicado. Es la única
 * parte del sitio que mezcla tres fuentes —comunicados, blog y avisos de la
 * revista—, así que conviene fijar su comportamiento: qué aparece, en qué orden
 * y qué pasa cuando no hay nada que mostrar.
 */
class HeroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function comunicado(string $titulo, string $fecha): Comunicado
    {
        return Comunicado::query()->create([
            'titulo' => $titulo, 'resumen' => 'R.', 'contenido' => '<p>C.</p>',
            'publicado' => true, 'fecha_publicacion' => $fecha, 'estado_editorial' => 'published',
        ]);
    }

    public function test_the_hero_strip_lists_the_latest_published_items(): void
    {
        $this->comunicado('Convocatoria de prácticas', '2026-01-10');
        BlogPost::query()->create([
            'tipo' => 'noticia', 'titulo' => 'Nueva biblioteca jurídica', 'slug' => 'nueva-biblioteca',
            'extracto' => 'E.', 'contenido' => '<p>C.</p>', 'autor' => 'Redacción',
            'fecha' => '2026-02-20', 'publicado' => true, 'estado_editorial' => 'published',
        ]);

        $tira = Str::before(Str::after($this->get(route('home'))->assertOk()->getContent(), 'Lo último'), '</section>');

        $this->assertStringContainsString('Nueva biblioteca jurídica', $tira);
        $this->assertStringContainsString('Convocatoria de prácticas', $tira);

        // Lo más reciente primero: febrero antes que enero.
        $this->assertLessThan(
            strpos($tira, 'Convocatoria de prácticas'),
            strpos($tira, 'Nueva biblioteca jurídica'),
            'La tira no está ordenada por fecha descendente.',
        );
    }

    public function test_the_hero_presents_the_faculty(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Derecho y Ciencias Políticas', $html);
        $this->assertStringContainsString('Conoce el programa', $html);
        $this->assertStringContainsString('al servicio de Áncash y el país desde 1986', $html);

        // Las cifras ya no van aquí; viven en la sección «Cifras» de más
        // abajo, con su año y administradas. Lo cubre
        // test_the_hero_carries_no_figures_unless_the_panel_asks_for_them.
    }

    public function test_the_hero_strip_disappears_when_there_is_nothing_published(): void
    {
        // El sitio arrancó sin contenido y volverá a estar así en una instalación
        // nueva: una tira vacía con flechas que no llevan a ninguna parte sería
        // peor que no tener tira.
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Lo último', $html);
    }

    public function test_the_strip_has_no_controls_with_a_single_item(): void
    {
        $this->comunicado('Único aviso', '2026-03-01');

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Único aviso', $html);
        $this->assertStringNotContainsString('aria-label="Siguiente"', $html);
    }

    public function test_the_mascot_is_absent_until_the_faculty_provides_one(): void
    {
        // Vaciar el campo en el panel tiene que quitarla de verdad. Con un
        // valor por defecto en el código volvería a aparecer, y el texto de
        // ayuda que dice «déjelo vacío para no mostrarla» sería mentira.
        Setting::set('home_hero_mascota_url', '');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('object-bottom', $html);
    }

    public function test_the_mascot_is_shown_when_it_is_configured(): void
    {
        config()->set('seguridad.csp.img_hosts', ['cdn.unasam.edu.pe']);

        Setting::set('home_hero_mascota_url', 'https://cdn.unasam.edu.pe/mascota.webp');
        Setting::set('home_hero_mascota_alt', 'Mascota de la Facultad de Derecho');

        $this->get('/')->assertOk()
            ->assertSee('https://cdn.unasam.edu.pe/mascota.webp')
            ->assertSee('Mascota de la Facultad de Derecho');
    }

    public function test_a_mascot_without_description_is_hidden_from_screen_readers(): void
    {
        // Una ilustración sin descripción no aporta nada a quien no la ve;
        // anunciarla antes del titular estorbaría en vez de ayudar.
        Setting::set('home_hero_mascota_url', '/img/mascota.webp');
        Setting::set('home_hero_mascota_alt', '');

        $this->get('/')->assertOk()
            ->assertSee('/img/mascota.webp')
            ->assertSee('aria-hidden="true"', escape: false);
    }

    public function test_the_hero_photograph_can_be_replaced_from_the_panel(): void
    {
        config()->set('seguridad.csp.img_hosts', ['cdn.unasam.edu.pe']);
        Setting::set('home_hero_foto_url', 'https://cdn.unasam.edu.pe/patio-2027.jpg');

        $html = $this->get('/')->assertOk()->getContent();

        // Se recorta la portada antes de la banda de cierre: esa banda también
        // usa la fotografía del repositorio, y de forma legítima —tendrá su
        // propio campo en el panel—. Lo que aquí se vigila es que la cabecera
        // no siga sirviendo la foto de la aplicación cuando hay una puesta a
        // mano, no que el archivo desaparezca de la página entera.
        $cabecera = strstr($html, 'id="cierre"', before_needle: true);
        $this->assertNotFalse($cabecera, 'No se encontró la banda de cierre para acotar la búsqueda.');

        $this->assertStringContainsString('https://cdn.unasam.edu.pe/patio-2027.jpg', $cabecera);
        $this->assertStringNotContainsString('campus-derecho', $cabecera);
    }

    public function test_without_a_configured_photograph_the_optimised_one_is_served(): void
    {
        // Vacío no es un hueco: vuelve la que viaja con la aplicación, que sí
        // está servida en dos anchos y con respaldo para navegadores viejos.
        Setting::set('home_hero_foto_url', '');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('campus-derecho-800.webp', $html);
        $this->assertStringContainsString('campus-derecho.jpg', $html);
    }

    public function test_the_hero_photograph_is_described(): void
    {
        // Es la única fotografía institucional del sitio y ocupa el hero entero:
        // sin alt, quien usa lector de pantalla no recibe nada de la portada.
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('campus-derecho', $html);
        $this->assertMatchesRegularExpression('/alt="Patio de la Facultad[^"]+Cordillera Blanca[^"]*"/u', $html);
    }

    public function test_the_mascot_is_also_visible_on_a_phone(): void
    {
        // Estuvo oculta por debajo de lg, que es justo la pantalla desde la que
        // entra la mayoría: la facultad no veía su propia mascota en el móvil.
        // Ahora sale pequeña y pegada al borde inferior; el pb-40 del contenido
        // es lo que impide que las cifras se le metan debajo.
        config()->set('seguridad.csp.img_hosts', ['cdn.unasam.edu.pe']);
        Setting::set('home_hero_mascota_url', 'https://cdn.unasam.edu.pe/mascota.webp');

        $html = $this->get('/')->assertOk()->getContent();

        $bloque = Str::before(Str::after($html, 'mascota-cae'), '</div>');

        $this->assertStringNotContainsString('hidden', $bloque, 'La mascota vuelve a estar oculta en móvil.');
        $this->assertStringContainsString('pb-40', $html, 'Sin ese espacio, las cifras del hero se solapan con la mascota.');
    }

    /**
     * El hero no lleva vidrio esmerilado, y no es cuestión de gusto.
     *
     * DESIGN.md lo prohíbe con todas las letras —«Prohibido translateY en
     * hover, sombras difusas o glassmorphism decorativo»— y aun así las cifras
     * del hero vivieron dentro de dos baldosas «bg-white/10 backdrop-blur».
     * Las puse yo. Es además el gesto que más delata una portada generada: una
     * cifra enorme dentro de un cristal sobre una fotografía.
     *
     * Lo que las sostiene ahora es un filete de oro, que es como el sistema
     * separa las cosas en el resto del sitio.
     */
    public function test_the_hero_figures_stand_on_a_rule_and_not_on_frosted_glass(): void
    {
        $hero = file_get_contents(resource_path('views/sections/hero.blade.php'));

        // El bloque de las cifras, desde su reveal hasta el cierre del bucle.
        $bloque = Str::before(Str::after($hero, 'data-reveal-delay="0.34"'), '@endforeach');
        $this->assertNotSame('', $bloque, 'No se encontró el bloque de cifras del hero.');

        $this->assertStringNotContainsString('backdrop-blur', $bloque);
        $this->assertStringNotContainsString('bg-white/', $bloque);
        $this->assertStringContainsString('bg-gold-300', $bloque, 'Las cifras se quedaron sin el filete que las sostiene.');

        // Y cuando el panel las rellena, siguen saliendo de esos campos.
        Setting::set('home_hero_stat1_label', 'Años de trayectoria');
        Setting::set('home_hero_stat1_valor', '40');
        Setting::set('home_hero_stat1_sufijo', '+');

        $this->get('/')->assertOk()
            ->assertSee('data-count="40"', false)
            ->assertSee('Años de trayectoria');
    }

    /**
     * Las cifras del hero las manda el panel, no el código.
     *
     * Se ven en la portada —«40+ años» y «8 áreas»— y salen de la siembra de
     * SettingSeeder, no de los valores por defecto de HomeController. La
     * diferencia no es cosmética: textosInicio() trata el valor vacío como
     * «usa el valor por defecto», así que si alguien mueve estos textos allí,
     * vaciar el campo en el panel dejará de retirarlos y el texto de ayuda
     * pasará a ser mentira. Es la misma trampa que ya documenta la mascota.
     *
     * Esta prueba recorre el camino entero: sembrar las pone, vaciar las
     * quita.
     */
    public function test_the_panel_decides_whether_the_hero_carries_figures(): void
    {
        $this->seed(SettingSeeder::class);

        $this->get('/')->assertOk()
            ->assertSee('Años de trayectoria')
            ->assertSee('data-count="40"', false)
            ->assertSee('Áreas del Derecho');

        Setting::set('home_hero_stat1_label', '');
        Setting::set('home_hero_stat1_valor', '');
        Setting::set('home_hero_stat2_label', '');
        Setting::set('home_hero_stat2_valor', '');

        $this->get('/')->assertOk()
            ->assertDontSee('Años de trayectoria')
            ->assertDontSee('Áreas del Derecho');
    }

    /**
     * Una sola llamada en la cabecera.
     *
     * El segundo botón llevaba al plan de estudios, que es también la primera
     * tarjeta de la sección de accesos, 400 px más abajo: dos puertas al mismo
     * sitio visibles casi a la vez.
     */
    public function test_the_hero_offers_one_call_to_action(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $hero = Str::before(Str::after($html, 'hero-se-aparta'), '</section>');

        $this->assertStringContainsString('Conoce el programa', $hero);
        $this->assertSame(1, substr_count($hero, 'flecha-avanza'), 'El hero debería tener una sola llamada.');

        // Y vuelve si el panel le pone texto.
        Setting::set('home_hero_cta2', 'Plan de Estudios');
        $this->get('/')->assertOk()->assertSee('Plan de Estudios');
    }

    /**
     * Sin mascota, el hero no deja una franja vacía antes de la tira.
     *
     * El «pb-40» existe por la mascota: en móvil se apoya en el borde inferior
     * y sin ese hueco el contenido se le mete debajo. Con el hero reducido y
     * sin mascota, ese colchón no lo ocupaba nadie.
     */
    public function test_the_bottom_cushion_only_exists_when_the_mascot_does(): void
    {
        // Ojo con la premisa: en pruebas SÍ hay mascota de salida, porque la
        // migración 000015 la escribe en «settings» y RefreshDatabase la
        // ejecuta. Hay que vaciarla a mano, que es lo que hace el panel.
        $this->get('/')->assertOk()->assertSee('pb-40', false);

        Setting::set('home_hero_mascota_url', '');

        $this->get('/')->assertOk()->assertDontSee('pb-40', false);
    }

    /**
     * El antetítulo del hero va con filete, no en píldora.
     *
     * El «.chip» existe porque un eyebrow suelto se perdía sobre las bandas de
     * color, pero sobre una FOTOGRAFÍA la cápsula es justo lo que hace que la
     * portada parezca una plantilla. La variante clara resuelve el contraste
     * por color —blanco y oro— en vez de por caja.
     */
    public function test_the_hero_eyebrow_is_a_rule_and_not_a_pill(): void
    {
        $this->get('/')->assertOk()->assertSee('eyebrow eyebrow-claro', false);

        // Acotado al hero a propósito: el chip sigue siendo correcto en las
        // secciones que van sobre una BANDA de color —stats, cierre, el bloque
        // de la revista—, que es para lo que se inventó. Lo que no cabe es
        // encima de una fotografía.
        $hero = file_get_contents(resource_path('views/sections/hero.blade.php'));
        $this->assertStringNotContainsString('chip-claro', $hero, 'Volvió la píldora sobre la fotografía.');

        // La variante tiene que existir en la hoja: sin ella el antetítulo se
        // queda en navy sobre una foto oscura, que es ilegible.
        $hoja = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.eyebrow-claro', $hoja);
    }

    /**
     * El encuadre de la fotografía del portal aparta el escudo del titular.
     *
     * La imagen del repositorio lleva el escudo de la UNASAM pegado encima, en
     * el centro del archivo. Centrada, caía detrás de «Políticas». Esto fija
     * el recorte para que nadie lo devuelva al 50 % sin saber por qué estaba.
     */
    public function test_the_repository_photo_is_framed_away_from_the_headline(): void
    {
        $hero = file_get_contents(resource_path('views/sections/hero.blade.php'));

        $foto = Str::before(Str::after($hero, "asset('img/campus-derecho.jpg')"), '>');
        preg_match('/object-position:\s*(\d+)%/', $foto, $recorte);

        $this->assertNotEmpty($recorte, 'La fotografía del repositorio perdió su encuadre.');
        $this->assertLessThanOrEqual(25, (int) $recorte[1], 'Centrada, el escudo del archivo cae detrás del titular.');
    }
}

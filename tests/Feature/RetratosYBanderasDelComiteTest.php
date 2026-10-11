<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaMiembro;
use App\Support\Banderas;
use Database\Seeders\ContenidoInstitucionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los retratos del comité y la bandera de su país.
 *
 * La dirección de la revista mandó dos documentos de Word con las fotografías
 * —«incluso en los word están las banderas de los países, sería bueno agregar
 * las banderas también»— y hasta ahora cada persona salía con sus iniciales en
 * un círculo.
 *
 * Lo que vigila esta prueba no es que se vea una foto, sino las tres cosas que
 * se rompen solas: que el retrato del repositorio siga conectado con su ficha
 * aunque alguien cambie el nombre en el panel, que una persona sin foto no
 * enseñe una imagen rota, y que la bandera salga del país ya normalizado y no
 * de lo que ponga en un Word.
 */
class RetratosYBanderasDelComiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Banderas::olvida();
    }

    private function miembro(array $extra = []): RevistaMiembro
    {
        $revista = Revista::query()->firstOrCreate(
            ['nombre_corto' => 'Derecho y Cultura'],
            ['nombre' => 'Derecho y Cultura, Revista Científica de Derecho y Antropología Jurídica'],
        );

        return RevistaMiembro::query()->create($extra + [
            'revista_id' => $revista->id,
            'grupo' => 'comite_editorial',
            'nombre' => 'Persona Editorial',
            'activo' => true,
        ]);
    }

    public function test_the_portraits_travel_with_the_repository(): void
    {
        $carpeta = public_path('img/revista/comite');

        // Veintisiete, que son los que mandó la dirección. El número solo
        // puede crecer, y la comprobación tiene motivo: una primera versión de
        // las pruebas del importador escribía en esta misma carpeta y borraba
        // después, y se llevó por delante dos retratos de verdad.
        $this->assertDirectoryExists($carpeta);
        $this->assertGreaterThanOrEqual(
            27,
            count(glob($carpeta.'/*.jpg') ?: []),
            'Faltan retratos del comité en el repositorio.',
        );
    }

    public function test_a_member_without_a_portrait_shows_no_broken_image(): void
    {
        // Cadena vacía, no una ruta inventada: la ficha pública decide con esto
        // si pinta la foto o las iniciales, y una ruta rota sería peor que nada.
        $this->assertSame('', $this->miembro()->foto_url);
    }

    public function test_the_stored_path_survives_a_rename_in_the_panel(): void
    {
        // Es el motivo de que la ruta esté en una columna y no se deduzca del
        // nombre: al corregir cinco tildes se crearon cinco filas duplicadas,
        // y un retrato deducido del nombre se habría perdido en cada corrección.
        $miembro = $this->miembro([
            'nombre' => 'Victor William Rojas Lujan',
            'foto_path' => 'img/revista/comite/victor-william-rojas-lujan.jpg',
        ]);

        $miembro->update(['nombre' => 'Víctor William Rojas Luján']);

        $this->assertSame('/img/revista/comite/victor-william-rojas-lujan.jpg', $miembro->fresh()->foto_url);
    }

    public function test_the_portrait_address_is_relative(): void
    {
        // Acaba dentro de la caché de contenido público: con dominio, se
        // guardaría el de quien calentó la caché.
        $miembro = $this->miembro(['foto_path' => 'img/revista/comite/x.jpg']);

        $this->assertStringStartsWith('/', $miembro->foto_url);
        $this->assertStringNotContainsString('://', $miembro->foto_url);
    }

    public function test_the_flag_comes_from_the_normalised_country(): void
    {
        $miembro = $this->miembro(['pais' => 'Peru']);

        // El mutador lo endereza al guardar, y la bandera sale de ahí.
        $this->assertSame('Perú', $miembro->pais);
        $this->assertSame('/'.Banderas::CARPETA.'/peru.png', $miembro->bandera_url);
    }

    public function test_a_country_without_a_flag_file_simply_has_none(): void
    {
        $miembro = $this->miembro(['pais' => 'Mongolia']);

        $this->assertNull($miembro->bandera_url, 'Sin archivo no hay bandera, y la ficha enseña solo el nombre.');
    }

    public function test_the_six_countries_of_the_committee_have_a_flag(): void
    {
        foreach (['Perú', 'España', 'Estados Unidos', 'Reino Unido', 'Guatemala', 'Ecuador'] as $pais) {
            $this->assertTrue(Banderas::existe($pais), "Falta la bandera de {$pais}.");
        }
    }

    /**
     * La del Reino Unido se dibujó aquí, y por un motivo que conviene no
     * olvidar: el Word repetía la de Estados Unidos junto a una investigadora
     * de Newcastle University.
     */
    public function test_the_united_kingdom_flag_is_not_the_american_one(): void
    {
        $reinoUnido = public_path(Banderas::CARPETA.'/reino-unido.svg');
        $estadosUnidos = public_path(Banderas::CARPETA.'/estados-unidos.png');

        $this->assertFileExists($reinoUnido);
        $this->assertNotSame(sha1_file($reinoUnido), sha1_file($estadosUnidos));
    }

    public function test_the_committee_page_shows_portraits_and_flags(): void
    {
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);

        $respuesta = $this->get('/revista/comite-editorial');

        $respuesta->assertOk();
        $respuesta->assertSee('/img/revista/comite/katherine-monica-castro-menacho.jpg', false);
        $respuesta->assertSee('/'.Banderas::CARPETA.'/peru.png', false);
    }

    public function test_the_seeder_connects_each_portrait_with_its_person(): void
    {
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);

        $conRetrato = RevistaMiembro::query()->whereNotNull('foto_path')->get();

        $this->assertGreaterThanOrEqual(25, $conRetrato->count());

        foreach ($conRetrato as $miembro) {
            $this->assertFileExists(
                public_path($miembro->foto_path),
                "{$miembro->nombre} apunta a un retrato que no existe.",
            );
        }
    }

    /** Las imágenes son decorativas: el nombre y el país van escritos al lado. */
    public function test_the_images_are_decorative_for_a_screen_reader(): void
    {
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);

        $html = $this->get('/revista/comite-editorial')->getContent();

        preg_match_all('/<img[^>]*img\/revista\/(comite|banderas)[^>]*>/', $html, $imagenes);

        $this->assertNotEmpty($imagenes[0]);

        foreach ($imagenes[0] as $etiqueta) {
            $this->assertStringContainsString('alt=""', $etiqueta, "Esta imagen no es decorativa: {$etiqueta}");
        }
    }
}

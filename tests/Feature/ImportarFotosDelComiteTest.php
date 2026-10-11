<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaMiembro;
use App\Support\Banderas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/**
 * El comando que saca del Word los retratos del comité.
 *
 * La dirección de la revista trabaja en Word y manda las fotos ahí: el
 * retrato, debajo el grado y el nombre, debajo la afiliación y, en el del
 * comité científico, una banderita. No tiene sentido pedirle otro formato;
 * tiene sentido que el camino entre ese documento y el sitio sea corto y no
 * haya que repetirlo a mano la próxima vez.
 *
 * Aquí se arma un .docx mínimo —es un zip con un XML dentro— y se comprueban
 * las cuatro cosas que de verdad pueden salir mal.
 */
class ImportarFotosDelComiteTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->carpeta = sys_get_temp_dir().'/comite-'.bin2hex(random_bytes(6));
        mkdir($this->carpeta);
        Banderas::olvida();
    }

    protected function tearDown(): void
    {
        // Solo dentro de la carpeta temporal de esta prueba. Nunca public/:
        // ahí viven los retratos de verdad, y una versión anterior de estas
        // pruebas borró dos que se llamaban igual que los de sus casos.
        $this->borra($this->carpeta);

        parent::tearDown();
    }

    private function borra(string $ruta): void
    {
        foreach (glob($ruta.'/*') ?: [] as $hijo) {
            is_dir($hijo) ? $this->borra($hijo) : unlink($hijo);
        }

        @rmdir($ruta);
    }

    private function miembro(string $nombre, string $grupo = 'consejo_cientifico', ?string $pais = 'Perú'): RevistaMiembro
    {
        $revista = Revista::query()->firstOrCreate(
            ['nombre_corto' => 'Derecho y Cultura'],
            ['nombre' => 'Derecho y Cultura'],
        );

        return RevistaMiembro::query()->create([
            'revista_id' => $revista->id, 'grupo' => $grupo,
            'nombre' => $nombre, 'pais' => $pais, 'activo' => true,
        ]);
    }

    /** Una imagen grande es un retrato; una pequeña, una bandera. */
    private function imagen(int $lado, bool $ruidosa): string
    {
        $img = imagecreatetruecolor($lado, $lado);

        for ($y = 0; $y < $lado; $y++) {
            for ($x = 0; $x < $lado; $x++) {
                $c = $ruidosa ? random_int(0, 0xFFFFFF) : 0x336699;
                imagesetpixel($img, $x, $y, $c);
            }
        }

        ob_start();
        imagepng($img, null, 0);

        return (string) ob_get_clean();
    }

    /**
     * @param  list<array{texto: string, imagenes: list<string>}>  $parrafos
     */
    private function documento(array $parrafos): string
    {
        $ruta = $this->carpeta.'/comite-'.bin2hex(random_bytes(4)).'.docx';
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::CREATE);

        $xml = '<?xml version="1.0"?><w:document xmlns:w="w" xmlns:a="a" xmlns:r="r"><w:body>';
        $relaciones = '<?xml version="1.0"?><Relationships>';
        $n = 0;

        foreach ($parrafos as $parrafo) {
            foreach ($parrafo['imagenes'] as $datos) {
                $n++;
                $zip->addFromString("word/media/imagen{$n}.png", $datos);
                $relaciones .= '<Relationship Id="rId'.$n.'" Target="media/imagen'.$n.'.png"/>';
                $xml .= '<w:p><w:r><a:blip r:embed="rId'.$n.'"/></w:r></w:p>';
            }

            if ($parrafo['texto'] !== '') {
                $xml .= '<w:p><w:r><w:t>'.htmlspecialchars($parrafo['texto'], ENT_XML1).'</w:t></w:r></w:p>';
            }
        }

        $zip->addFromString('word/document.xml', $xml.'</w:body></w:document>');
        $zip->addFromString('word/_rels/document.xml.rels', $relaciones.'</Relationships>');
        $zip->close();

        return $ruta;
    }

    public function test_it_matches_people_whose_name_lost_its_accents_in_the_word(): void
    {
        // El Word se escribió antes de corregir las grafías, y trae «Lujan»
        // donde la ficha dice «Luján». Compararlos sin tildes los empareja.
        $miembro = $this->miembro('Víctor William Rojas Luján');

        $this->artisan('revista:importar-fotos-del-comite', [
            'documentos' => [$this->documento([
                ['texto' => 'Dr. Victor William Rojas Lujan', 'imagenes' => [$this->imagen(420, true)]],
                ['texto' => 'Universidad Nacional de Tumbes, Perú', 'imagenes' => []],
            ])],
            '--escribir' => true,
            '--lado' => 120,
            '--destino' => $this->carpeta,
        ])->assertSuccessful();

        $this->assertSame(
            'img/revista/comite/victor-william-rojas-lujan.jpg',
            $miembro->fresh()->foto_path,
        );
        $this->assertFileExists($this->carpeta.'/'.$miembro->fresh()->foto_path);
    }

    public function test_one_person_in_two_groups_gets_the_portrait_in_both(): void
    {
        // El director fundador está además en el consejo científico, y las dos
        // fichas se pintan. Tocar solo la primera dejaba una con retrato y la
        // otra con sus iniciales.
        $fundador = $this->miembro('Félix Claudio Julca Guerrero', 'director_fundador');
        $cientifico = $this->miembro('Félix Claudio Julca Guerrero', 'consejo_cientifico');

        $this->artisan('revista:importar-fotos-del-comite', [
            'documentos' => [$this->documento([
                ['texto' => 'PhD. Félix Claudio Julca Guerrero', 'imagenes' => [$this->imagen(420, true)]],
                ['texto' => 'Universidad Nacional Santiago Antúnez de Mayolo, Perú', 'imagenes' => []],
            ])],
            '--escribir' => true,
            '--lado' => 120,
            '--destino' => $this->carpeta,
        ])->assertSuccessful();

        $this->assertNotNull($fundador->fresh()->foto_path);
        $this->assertSame($fundador->fresh()->foto_path, $cientifico->fresh()->foto_path);
    }

    public function test_it_refuses_to_publish_one_image_as_two_countries(): void
    {
        /*
         * El documento del comité científico lleva la bandera de Estados
         * Unidos junto a Patricia Oliart, que investiga en Newcastle
         * University, Reino Unido. Publicarla diría que una investigadora
         * británica es estadounidense: peor que no enseñar bandera.
         */
        $this->miembro('Carlos Pinacho Candelaria', 'consejo_cientifico', 'Estados Unidos');
        $this->miembro('Patricia Oliart Sotomayor', 'consejo_cientifico', 'Reino Unido');

        $misma = $this->imagen(40, false);

        $salida = $this->artisan('revista:importar-fotos-del-comite', [
            'documentos' => [$this->documento([
                ['texto' => 'Dr. Carlos Pinacho Candelaria', 'imagenes' => [$this->imagen(420, true)]],
                ['texto' => 'Organización de las Naciones Unidas, USA.', 'imagenes' => []],
                ['texto' => 'PhD. Patricia Oliart Sotomayor', 'imagenes' => [$misma, $this->imagen(420, true)]],
                ['texto' => 'Newcastle University, United Kingdom', 'imagenes' => [$misma]],
            ])],
            '--escribir' => true,
            '--lado' => 120,
            '--destino' => $this->carpeta,
        ]);

        $salida->expectsOutputToContain('Reino Unido lleva la misma bandera que Estados Unidos');
        $salida->assertSuccessful();

    }

    public function test_without_escribir_it_touches_nothing(): void
    {
        // Un nombre que no existe en el repositorio, para que la prueba
        // compruebe lo que dice y no tropiece con un retrato ya importado.
        $miembro = $this->miembro('Prueba Sin Retrato Previo', 'consejo_revisores');

        $this->artisan('revista:importar-fotos-del-comite', [
            'documentos' => [$this->documento([
                ['texto' => 'Mag. Prueba Sin Retrato Previo', 'imagenes' => [$this->imagen(420, true)]],
                ['texto' => 'Universidad Nacional Santiago Antúnez de Mayolo, Perú', 'imagenes' => []],
            ])],
        ])->assertSuccessful();

        $this->assertNull($miembro->fresh()->foto_path);
        $this->assertFileDoesNotExist($this->carpeta.'/img/revista/comite/prueba-sin-retrato-previo.jpg');
    }

    public function test_a_name_that_is_not_in_the_committee_is_reported_not_invented(): void
    {
        $salida = $this->artisan('revista:importar-fotos-del-comite', [
            'documentos' => [$this->documento([
                ['texto' => 'Dr. Alguien Que No Está', 'imagenes' => [$this->imagen(420, true)]],
                ['texto' => 'Universidad de Ninguna Parte, Perú', 'imagenes' => []],
            ])],
            '--escribir' => true,
            '--destino' => $this->carpeta,
        ]);

        $salida->expectsOutputToContain('Alguien Que No Está');
        $salida->assertSuccessful();

        $this->assertSame(0, RevistaMiembro::query()->count(), 'El comando no puede inventar personas.');
    }
}

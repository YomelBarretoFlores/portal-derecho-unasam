<?php

namespace App\Console\Commands;

use App\Models\RevistaMiembro;
use App\Support\Banderas;
use App\Support\Paises;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Saca de un Word las fotos del comité y las deja listas para el portal.
 *
 * La dirección de la revista manda las fotografías en documentos de Word, una
 * persona por bloque: el retrato, debajo el grado y el nombre, debajo la
 * afiliación y, en el de comité científico, una banderita del país. Es el
 * formato en que trabaja la editora y no tiene sentido pedirle otro; lo que
 * hace falta es un camino corto entre ese documento y el sitio.
 *
 * Esto es ese camino. Recorre el documento en orden, empareja cada imagen con
 * el nombre que viene justo después, recorta el retrato en cuadrado y lo
 * escribe en el repositorio con el nombre de la persona. Las imágenes
 * pequeñas —las banderas— van aparte, a su carpeta, con el nombre del país
 * del bloque anterior, que es a quien pertenecen.
 *
 * No inventa personas: solo toca a quien ya esté en la tabla del comité. Lo
 * que no case se dice en voz alta al terminar, con el nombre tal y como viene
 * en el Word, para poder arreglarlo a mano. Sin «--escribir» no toca nada.
 */
class ImportarFotosDelComite extends Command
{
    protected $signature = 'revista:importar-fotos-del-comite
        {documentos* : Rutas de los .docx que mandó la dirección}
        {--escribir : Guarda de verdad; sin esto solo se informa}
        {--lado=160 : Lado en píxeles del recorte cuadrado}
        {--destino= : Carpeta donde escribir, si no la del repositorio}';

    protected $description = 'Extrae de un .docx los retratos del comité y los conecta con cada miembro';

    /** Por debajo de esto una imagen es una bandera, no un retrato. */
    private const BYTES_DE_BANDERA = 120_000;

    public function handle(): int
    {
        $escribe = (bool) $this->option('escribir');
        $lado = max(120, (int) $this->option('lado'));

        /*
         * «--destino» existe para las pruebas, y por un motivo que costó una
         * lección: la primera versión escribía siempre en public/ y las
         * pruebas borraban después lo que habían creado… incluidos dos
         * retratos de verdad que ya estaban en el repositorio y se llamaban
         * igual. Una prueba no puede tener permiso para borrar contenido.
         */
        $destino = (string) ($this->option('destino') ?: public_path());
        $carpetaRetratos = rtrim($destino, '/').'/img/revista/comite';
        $carpetaBanderas = rtrim($destino, '/').'/'.Banderas::CARPETA;

        if ($escribe) {
            foreach ([$carpetaRetratos, $carpetaBanderas] as $carpeta) {
                is_dir($carpeta) || mkdir($carpeta, 0o755, true);
            }
        }

        $sinPareja = [];
        $repetidas = [];
        $huellas = [];
        $vistas = [];
        $retratos = 0;
        $banderas = 0;

        foreach ((array) $this->argument('documentos') as $documento) {
            if (! is_file($documento)) {
                $this->error("No existe: {$documento}");

                return self::FAILURE;
            }

            $this->line("<info>·</info> {$documento}");

            foreach ($this->bloques($documento) as $bloque) {
                ['nombre' => $nombre, 'retrato' => $retrato, 'bandera' => $bandera] = $bloque;

                $fichas = $this->miembros($nombre);

                if ($fichas->isEmpty()) {
                    $sinPareja[] = $nombre;

                    continue;
                }

                $miembro = $fichas->first();
                $archivo = Str::slug($miembro->nombre).'.jpg';

                if ($retrato !== null) {
                    if ($escribe) {
                        $this->retratoCuadrado($retrato, $carpetaRetratos.'/'.$archivo, $lado);

                        foreach ($fichas as $ficha) {
                            $ficha->forceFill(['foto_path' => 'img/revista/comite/'.$archivo])->save();
                        }
                    }

                    $retratos++;
                }

                // El país se lee de la ficha, no del texto del Word: ahí viene
                // escrito de cualquier manera —«USA.», «United Kingdom»— y en
                // la tabla ya está normalizado.
                $pais = $miembro->pais;

                /*
                 * Una misma imagen no puede salir como dos países.
                 *
                 * El documento del comité científico repite la bandera de
                 * Estados Unidos junto a Patricia Oliart, que está en Newcastle
                 * University, Reino Unido. Es un error del Word, y publicarlo
                 * sería peor que no enseñar bandera: diría que una investigadora
                 * británica es estadounidense. Se salta y se avisa.
                 */
                $huella = $bandera !== null ? sha1($bandera) : '';

                if ($bandera !== null && $pais !== null && isset($huellas[$huella]) && $huellas[$huella] !== $pais) {
                    $repetidas[] = sprintf('%s lleva la misma bandera que %s', $pais, $huellas[$huella]);
                    $bandera = null;
                }

                if ($bandera !== null && $pais !== null && ! isset($vistas[Banderas::clave($pais)])) {
                    $vistas[Banderas::clave($pais)] = true;
                    $huellas[$huella] = $pais;

                    if ($escribe) {
                        $this->banderaPequena($bandera, $carpetaBanderas.'/'.Banderas::clave($pais).'.png');
                        Banderas::olvida();
                    }

                    $banderas++;
                }

                $this->line(sprintf('  %-46s → %s%s', Str::limit($miembro->nombre, 44), $archivo,
                    $fichas->count() > 1 ? sprintf('  (%d fichas)', $fichas->count()) : ''));
            }
        }

        $this->newLine();
        $this->info(sprintf('%d retratos y %d banderas%s.', $retratos, $banderas, $escribe ? '' : ' (en seco)'));

        if ($repetidas !== []) {
            $this->newLine();
            $this->warn('Banderas repetidas en el documento, no se han guardado:');
            foreach (array_unique($repetidas) as $aviso) {
                $this->line('  · '.$aviso);
            }
        }

        if ($sinPareja !== []) {
            $this->newLine();
            $this->warn('Estos nombres del documento no están en el comité, y hay que mirarlos a mano:');
            foreach ($sinPareja as $nombre) {
                $this->line('  · '.$nombre);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Busca a la persona por su nombre, tolerando tildes y grados.
     *
     * El Word trae grafías viejas —«Rojas Lujan», «Ajb'ee»— porque se escribió
     * antes de corregirlas. Comparar sin tildes y sin puntuación las empareja
     * igual, que es justo lo que hace falta aquí.
     */
    /** @return Collection<int, RevistaMiembro> */
    private function miembros(string $nombre): Collection
    {
        // En plural porque una misma persona puede ocupar dos filas: el
        // director fundador está además en el consejo científico, y las dos
        // fichas se pintan. Si solo se tocara la primera, una saldría con
        // retrato y la otra con sus iniciales.
        $buscado = $this->clave($nombre);

        return RevistaMiembro::query()->get()
            ->filter(fn (RevistaMiembro $m): bool => $this->clave($m->nombre) === $buscado)
            ->values();
    }

    private function clave(string $valor): string
    {
        return Str::lower(preg_replace('/[^a-z0-9]/i', '', Str::ascii($valor)) ?? '');
    }

    /**
     * Recorre el documento y devuelve un bloque por persona.
     *
     * @return list<array{nombre: string, retrato: ?string, bandera: ?string, pais: ?string}>
     */
    private function bloques(string $documento): array
    {
        $zip = new \ZipArchive;
        $zip->open($documento);

        $relaciones = [];
        preg_match_all(
            '/Id="([^"]+)"[^>]*Target="([^"]+)"/',
            (string) $zip->getFromName('word/_rels/document.xml.rels'),
            $pares,
            PREG_SET_ORDER,
        );
        foreach ($pares as [, $id, $destino]) {
            $relaciones[$id] = $destino;
        }

        $xml = (string) $zip->getFromName('word/document.xml');

        /*
         * Párrafo a párrafo, y dentro de cada uno sus imágenes y su texto.
         *
         * No vale buscar imágenes y párrafos a la vez en la misma pasada: las
         * imágenes viven DENTRO de un párrafo, así que la expresión del
         * párrafo se las traga y no aparece ni una. Costó un rato verlo.
         */
        preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $parrafos);

        $bloques = [];
        $pendientes = [];

        foreach ($parrafos[0] as $parrafo) {
            preg_match_all('/<a:blip[^>]*r:(?:embed|link)="([^"]+)"/', $parrafo, $imagenes);

            foreach ($imagenes[1] as $id) {
                $destino = $relaciones[$id] ?? null;
                $datos = $destino !== null
                    ? $zip->getFromName('word/'.ltrim(str_replace('../', '', $destino), '/'))
                    : false;

                if ($datos !== false) {
                    $pendientes[] = $datos;
                }
            }

            $texto = $this->texto($parrafo);

            if ($texto === '' || $this->esEncabezado($texto)) {
                continue;
            }

            // El primer texto tras las imágenes es el nombre; el segundo, la
            // afiliación, de donde sale el país cuando lo lleva al final.
            if ($pendientes !== [] || $bloques === []) {
                if ($pendientes === []) {
                    continue;
                }

                [$retrato, $bandera] = $this->reparte($pendientes);
                $pendientes = [];

                $bloques[] = [
                    'nombre' => $this->sinGrado($texto),
                    'retrato' => $retrato,
                    'bandera' => $bandera,
                    'pais' => null,
                ];

                continue;
            }

            $ultimo = array_key_last($bloques);

            if ($ultimo !== null && $bloques[$ultimo]['pais'] === null) {
                $bloques[$ultimo]['pais'] = $this->paisDe($texto);
            }
        }

        $zip->close();

        return $this->asignaBanderasAtrasadas($bloques);
    }

    /**
     * Separa el retrato de la bandera por tamaño.
     *
     * @param  list<string>  $imagenes
     * @return array{0: ?string, 1: ?string}
     */
    private function reparte(array $imagenes): array
    {
        $retrato = null;
        $bandera = null;

        foreach ($imagenes as $datos) {
            if (strlen($datos) < self::BYTES_DE_BANDERA) {
                $bandera ??= $datos;
            } else {
                $retrato ??= $datos;
            }
        }

        return [$retrato, $bandera];
    }

    /**
     * La bandera va DESPUÉS de la afiliación, así que al leerla en orden cae
     * en el bloque de la persona siguiente. Aquí se devuelve a su sitio.
     *
     * @param  list<array{nombre: string, retrato: ?string, bandera: ?string, pais: ?string}>  $bloques
     * @return list<array{nombre: string, retrato: ?string, bandera: ?string, pais: ?string}>
     */
    private function asignaBanderasAtrasadas(array $bloques): array
    {
        foreach ($bloques as $i => $bloque) {
            if ($bloque['bandera'] !== null && $i > 0 && $bloques[$i - 1]['bandera'] === null) {
                $bloques[$i - 1]['bandera'] = $bloque['bandera'];
                $bloques[$i]['bandera'] = null;
            }
        }

        return $bloques;
    }

    private function texto(string $parrafo): string
    {
        preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $parrafo, $trozos);

        return trim(html_entity_decode(implode('', $trozos[1] ?? []), ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }

    private function esEncabezado(string $texto): bool
    {
        return Str::upper($texto) === $texto && mb_strlen($texto) < 40;
    }

    private function sinGrado(string $texto): string
    {
        return trim(preg_replace('/^(Dr\.|Dra\.|PhD\.|Mag\.|Mg\.|Est\.|Lic\.)\s*/u', '', $texto) ?? $texto);
    }

    /** El país es lo que va tras la última coma de la afiliación, si lo hay. */
    private function paisDe(string $afiliacion): ?string
    {
        $trozos = array_map(trim(...), explode(',', $afiliacion));
        $ultimo = trim((string) end($trozos), " .\t");

        return count($trozos) > 1 && $ultimo !== '' ? Paises::normaliza($ultimo) : null;
    }

    /**
     * La bandera, a 64 px y con su transparencia.
     *
     * En el Word vienen a 370 px y pesando cuarenta kilos cada una, para
     * pintarse a dieciséis. Reducirlas aquí y no a mano después importa: si no,
     * la siguiente pasada del comando las devuelve a su tamaño original sin que
     * nadie se dé cuenta.
     */
    private function banderaPequena(string $datos, string $destino): void
    {
        $origen = imagecreatefromstring($datos);
        $pequena = imagecreatetruecolor(64, 64);

        imagealphablending($pequena, false);
        imagesavealpha($pequena, true);
        imagefill($pequena, 0, 0, imagecolorallocatealpha($pequena, 0, 0, 0, 127));
        imagecopyresampled(
            $pequena, $origen, 0, 0, 0, 0,
            64, 64, imagesx($origen), imagesy($origen),
        );

        imagepng($pequena, $destino, 9);
    }

    /**
     * Recorta en cuadrado desde arriba, que es donde está la cara.
     *
     * 160 px por omisión y no 420: la ficha pinta el retrato a 48, así que 420
     * era multiplicar por nueve el peso de cada archivo para nada. Con
     * veintisiete en la misma página eso son cuatrocientos kilos que el
     * navegador va pidiendo de uno en uno mientras se baja, y las caras
     * aparecían con retraso visible. 160 deja margen de sobra para pantallas
     * de densidad alta.
     */
    private function retratoCuadrado(string $datos, string $destino, int $lado): void
    {
        $origen = imagecreatefromstring($datos);
        [$ancho, $alto] = [imagesx($origen), imagesy($origen)];
        $corte = min($ancho, $alto);

        $recorte = imagecreatetruecolor($lado, $lado);
        imagecopyresampled(
            $recorte, $origen,
            0, 0,
            (int) (($ancho - $corte) / 2), 0,
            $lado, $lado, $corte, $corte,
        );

        imagejpeg($recorte, $destino, 78);
    }
}

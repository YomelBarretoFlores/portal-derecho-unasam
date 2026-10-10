<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cinco personas del comité aparecían dos veces en la página pública.
 *
 * El sembrador del micrositio empareja a los miembros por su nombre. Cuando se
 * corrigieron cinco grafías —«Monica» → «Mónica», «Lujan» → «Luján»— la
 * siguiente siembra no encontró a nadie con el nombre nuevo y creó otra fila.
 * Las antiguas se quedaron activas, con su país y con el orden que los editores
 * habían fijado a mano; las nuevas llegaron con el nombre bien escrito, con el
 * país dentro de la afiliación y sin el campo «pais».
 *
 * Eso se ve desde fuera. La banda de cifras del comité cuenta los miembros que
 * pinta, así que anunciaba cinco de más, y en el comité científico dos nombres
 * salían repetidos. Para un evaluador de indexación la composición del comité
 * —cuántas personas, cuántas instituciones, cuántos países— es de lo primero
 * que mira, y era justo lo que la banda estaba contando mal.
 *
 * Se conserva la fila antigua, que es la que los editores curaron, con el
 * nombre nuevo, y se borra la duplicada. Antes de borrarla se recoge lo que
 * ella tuviera y a la curada le faltara: si alguien editó la duplicada en el
 * panel —un ORCID, un correo—, ese dato no se va con ella.
 *
 * Si en una base solo existe una de las dos filas no hay nada que fusionar: se
 * renombra la antigua, o se deja la nueva como está. Contra una base recién
 * creada el bucle no encuentra nada y la migración es un no-op, que es lo que
 * debe ser en una instalación nueva: ahí el sembrador ya escribe los nombres
 * corregidos.
 */
return new class extends Migration
{
    /**
     * Grafía con la que se sembró primero => grafía correcta.
     *
     * Van escritas a mano y no salen de App\Models\RevistaMiembro ni del
     * sembrador a propósito: es una corrección de datos con fecha, y tiene que
     * seguir significando lo mismo el día que el sembrador cambie otra vez.
     */
    private const CORRECCIONES = [
        'Katherine Monica Castro Menacho' => 'Katherine Mónica Castro Menacho',
        'Víctor William Rojas Lujan' => 'Víctor William Rojas Luján',
        'Ajb’ee Jiménez' => 'Ajb’ée Jiménez',
        'Mariory Mayli Jamanca Oncoy' => 'Marjory Mayli Jamanca Oncoy',
        'Jason Jhon Ramirez Luna' => 'Jason Jhon Ramírez Luna',
    ];

    /** Lo que se hereda de la fila duplicada antes de borrarla. */
    private const HEREDABLES = ['grado', 'afiliacion', 'pais', 'orcid', 'email'];

    public function up(): void
    {
        foreach (self::CORRECCIONES as $antigua => $correcta) {
            $this->fusiona($antigua, $correcta);
        }
    }

    /**
     * Deshacer no tiene sentido aquí.
     *
     * Un duplicado que se borró a conciencia no es algo que haya que
     * resucitar, y el nombre correcto es el que el sembrador ya trae. Volver
     * atrás solo devolvería la falta de ortografía.
     */
    public function down(): void
    {
        // A propósito, nada.
    }

    private function fusiona(string $antigua, string $correcta): void
    {
        $curadas = DB::table('revista_miembros')
            ->where('nombre', $antigua)
            ->orderBy('id')
            ->get();

        foreach ($curadas as $curada) {
            $duplicada = DB::table('revista_miembros')
                ->where('revista_id', $curada->revista_id)
                ->where('grupo', $curada->grupo)
                ->where('nombre', $correcta)
                ->orderBy('id')
                ->first();

            $cambios = ['nombre' => $correcta, 'updated_at' => now()];

            if ($duplicada !== null) {
                foreach (self::HEREDABLES as $campo) {
                    if ($this->vacio($curada->{$campo}) && ! $this->vacio($duplicada->{$campo})) {
                        $cambios[$campo] = $duplicada->{$campo};
                    }
                }

                DB::table('revista_miembros')->where('id', $duplicada->id)->delete();
            }

            DB::table('revista_miembros')->where('id', $curada->id)->update($cambios);
        }
    }

    private function vacio(mixed $valor): bool
    {
        return $valor === null || trim((string) $valor) === '';
    }
};

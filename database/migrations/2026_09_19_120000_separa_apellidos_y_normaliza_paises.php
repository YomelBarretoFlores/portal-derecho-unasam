<?php

use App\Support\Paises;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El nombre se parte en dos, y el país deja de escribirse a mano.
 *
 * Las dos cosas vienen de mirar cómo pide estos datos una revista arbitrada de
 * verdad (la LLALLIQ de la propia UNASAM, sobre OJS) y de comprobar que ahí
 * tienen razón:
 *
 * NOMBRES Y APELLIDOS. Una revista cita, y citar exige saber dónde acaba el
 * nombre y dónde empiezan los apellidos: «Ramírez Cruz, A.». Con un solo campo
 * de texto nadie puede deducirlo de un nombre peruano de cuatro palabras, y el
 * día que la revista pida un DOI o entre en un índice, los metadatos van a
 * exigir los dos campos por separado. Partirlo ahora cuesta esta migración;
 * partirlo con mil envíos dentro se hace a mano, uno por uno.
 *
 * PAÍS. Era texto libre y los datos ya lo demuestran: conviven el país en
 * español y en inglés en la misma tabla del comité. La procedencia de los
 * autores es un dato que las revistas cuentan y publican, y contarlo sobre
 * texto libre no se puede.
 *
 * Sobre el relleno de «apellidos»: se parte por la convención hispana —los dos
 * últimos términos son los apellidos— y SOLO cuando hay al menos dos términos.
 * Un nombre de una sola palabra se deja sin apellidos en vez de inventárselos.
 * Por eso la columna es nullable: es el registro honesto de que esas filas se
 * escribieron cuando el dato no se pedía. Los formularios sí lo exigen, así
 * que a partir de aquí ninguna fila nueva nace incompleta.
 */
return new class extends Migration
{
    /*
     * Sobre depender de App\Support\Paises desde una migración.
     *
     * Lo habitual es congelar dentro del fichero los datos que usa, para que
     * la migración dé siempre el mismo resultado. Aquí serían casi cuatrocientas
     * entradas duplicadas, y el riesgo que evitarían es pequeño: esto es un
     * arreglo de datos de una sola vez. Contra una base recién creada no hay
     * filas, el closure nunca se ejecuta y la clase nunca se carga, así que un
     * renombrado futuro no rompe la instalación de nadie. Solo rompería volver
     * a correr toda la historia sobre una base CON datos después de ese
     * renombrado, que es un escenario raro y, sobre todo, ruidoso.
     */

    /** Las tres tablas que guardan un país escrito por una persona. */
    private const CON_PAIS = ['autores', 'revista_envios', 'revista_miembros'];

    public function up(): void
    {
        foreach (['autores', 'revista_envios'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table): void {
                // «after» solo lo entiende MySQL: PostgreSQL —que es lo que
                // corre en producción— lo ignora sin quejarse, y SQLite añade
                // siempre al final. Se deja porque no estorba y documenta
                // dónde va la columna conceptualmente, pero no esperes verla
                // ahí al mirar la tabla.
                $table->string('apellidos')->nullable()->after('nombres');
            });

            $this->parteLosNombres($tabla);
        }

        foreach (self::CON_PAIS as $tabla) {
            $this->normalizaLosPaises($tabla);
        }
    }

    public function down(): void
    {
        foreach (['autores', 'revista_envios'] as $tabla) {
            /*
             * Antes de quitar la columna, se devuelve el nombre completo a
             * «nombres»: si no, deshacer la migración borraría los apellidos.
             *
             * Y se recorta a 255, que es lo que cabe en la columna. Los
             * validadores limitan cada campo a 120 precisamente para que los
             * dos juntos quepan, pero una fila escrita desde una consola podría
             * no respetarlo, y ahí PostgreSQL abortaría el «down» entero
             * —dejando la migración imposible de deshacer— mientras que MySQL
             * sin modo estricto truncaría sin avisar. Mejor recortar aquí, a la
             * vista, que descubrirlo en medio de un rollback.
             */
            DB::table($tabla)->whereNotNull('apellidos')->orderBy('id')
                ->each(function (object $fila) use ($tabla): void {
                    DB::table($tabla)->where('id', $fila->id)->update([
                        'nombres' => mb_substr(trim($fila->nombres.' '.$fila->apellidos), 0, 255),
                    ]);
                });

            Schema::table($tabla, function (Blueprint $table): void {
                $table->dropColumn('apellidos');
            });
        }

        // Los países normalizados se quedan como están: no hay nada que
        // recuperar de haber escrito «Perú» donde antes ponía «PERU».
    }

    private function parteLosNombres(string $tabla): void
    {
        // Solo las filas sin partir. Sin este filtro, un segundo pase volvería
        // a trocear lo ya troceado —«María del Carmen» + «Ramírez Cruz» se
        // convertiría en «María» + «del Carmen»— y destruiría el nombre. Hoy
        // no puede ocurrir, porque añadir la columna fallaría antes; se pone
        // porque el coste es cero y el daño sería irreversible.
        DB::table($tabla)->whereNull('apellidos')->orderBy('id')->each(function (object $fila) use ($tabla): void {
            $partes = preg_split('/\s+/u', trim((string) $fila->nombres), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if (count($partes) < 2) {
                return;
            }

            $cuantosApellidos = count($partes) >= 3 ? 2 : 1;
            $apellidos = array_splice($partes, -$cuantosApellidos);

            DB::table($tabla)->where('id', $fila->id)->update([
                'nombres' => implode(' ', $partes),
                'apellidos' => implode(' ', $apellidos),
            ]);
        });
    }

    private function normalizaLosPaises(string $tabla): void
    {
        DB::table($tabla)->whereNotNull('pais')->orderBy('id')
            ->each(function (object $fila) use ($tabla): void {
                $canonico = Paises::normaliza((string) $fila->pais);

                if ($canonico !== null && $canonico !== $fila->pais) {
                    DB::table($tabla)->where('id', $fila->id)->update(['pais' => $canonico]);
                }
            });
    }
};

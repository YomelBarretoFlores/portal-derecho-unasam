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
    /** Las tres tablas que guardan un país escrito por una persona. */
    private const CON_PAIS = ['autores', 'revista_envios', 'revista_miembros'];

    public function up(): void
    {
        foreach (['autores', 'revista_envios'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table): void {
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
            // Antes de quitar la columna, se devuelve el nombre completo a
            // «nombres»: si no, deshacer la migración borraría los apellidos.
            DB::table($tabla)->whereNotNull('apellidos')->orderBy('id')
                ->each(function (object $fila) use ($tabla): void {
                    DB::table($tabla)->where('id', $fila->id)
                        ->update(['nombres' => trim($fila->nombres.' '.$fila->apellidos)]);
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
        DB::table($tabla)->orderBy('id')->each(function (object $fila) use ($tabla): void {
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

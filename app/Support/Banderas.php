<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * La bandera de un país, si la hay.
 *
 * La pidió la dirección de la revista: los documentos que mandó con las fotos
 * del comité llevaban una banderita junto a cada persona. Aquí se resuelve a
 * partir del nombre del país que ya está guardado, que viene normalizado por
 * App\Support\Paises y por tanto siempre se escribe igual.
 *
 * No hay catálogo de códigos ISO ni tabla de 237 entradas: el archivo se llama
 * como el país, en minúsculas y sin tildes. Añadir una bandera es dejar caer
 * un archivo en la carpeta con el nombre que corresponda —«reino-unido.svg»,
 * «mexico.png»— y no hay nada más que tocar. Lo que no tenga archivo no
 * enseña bandera y enseña el nombre del país, que es lo que hacía antes.
 *
 * El listado de la carpeta se lee una vez por petición. Son treinta y dos
 * fichas en la página del comité y no vale la pena preguntarle al disco una
 * vez por cada una.
 */
class Banderas
{
    public const CARPETA = 'img/revista/banderas';

    /** @var array<string, string>|null */
    private static ?array $disponibles = null;

    /**
     * Ruta pública RELATIVA de la bandera, o null si no la hay.
     *
     * Relativa a propósito: esta dirección acaba dentro de la caché de
     * contenido público y una absoluta se guardaría con el dominio de quien
     * calentó la caché. Es el mismo motivo que en Revista::rutaDelRepositorio().
     */
    public static function ruta(?string $pais): ?string
    {
        $clave = self::clave($pais);

        if ($clave === '') {
            return null;
        }

        $archivo = self::disponibles()[$clave] ?? null;

        return $archivo !== null ? '/'.self::CARPETA.'/'.$archivo : null;
    }

    public static function existe(?string $pais): bool
    {
        return self::ruta($pais) !== null;
    }

    /** El nombre del país, en minúsculas, sin tildes y con guiones. */
    public static function clave(?string $pais): string
    {
        return Str::slug((string) $pais);
    }

    /** Vacía el listado leído. Hace falta en las pruebas, que crean archivos. */
    public static function olvida(): void
    {
        self::$disponibles = null;
    }

    /** @return array<string, string> clave del país => nombre del archivo */
    private static function disponibles(): array
    {
        if (self::$disponibles !== null) {
            return self::$disponibles;
        }

        self::$disponibles = [];
        $carpeta = public_path(self::CARPETA);

        foreach (glob($carpeta.'/*.{png,svg,jpg,webp}', GLOB_BRACE) ?: [] as $ruta) {
            self::$disponibles[pathinfo($ruta, PATHINFO_FILENAME)] = basename($ruta);
        }

        return self::$disponibles;
    }
}

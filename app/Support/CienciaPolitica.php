<?php

namespace App\Support;

/**
 * The programme's name is "Derecho y Ciencia Política", in singular. This
 * rewrites the wrong plural "Ciencias Políticas" keeping the case of each
 * word (Title, lower or UPPER) and restoring the accent when it is missing.
 */
final class CienciaPolitica
{
    private const PATRON = '/\b([Cc]IENCIAS|[Cc]iencias)(\s+)([Pp]OL[ÍI]TICAS|[Pp]ol[íi]ticas)\b/u';

    public static function singular(string $texto): string
    {
        return preg_replace_callback(self::PATRON, function (array $m): string {
            $ciencia = mb_substr($m[1], 0, -1);
            $mayusculas = mb_strtoupper($m[3]) === $m[3];
            $politica = $mayusculas ? 'POLÍTICA' : $m[3][0].'olítica';

            return $ciencia.$m[2].$politica;
        }, $texto) ?? $texto;
    }

    /** Same rewrite inside every string of a nested array (JSON columns). */
    public static function singularEn(mixed $valor): mixed
    {
        if (is_string($valor)) {
            return self::singular($valor);
        }

        if (is_array($valor)) {
            return array_map(self::singularEn(...), $valor);
        }

        return $valor;
    }
}

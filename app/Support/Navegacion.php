<?php

namespace App\Support;

/**
 * Arquitectura de información del sitio público, en un solo sitio.
 *
 * Vivía repartida: los grupos escritos a mano en la plantilla del menú, otro
 * reparto distinto en el pie, y una tercera nomenclatura en las migas de pan de
 * cada página. Al reagrupar el menú por audiencia, las migas quedaron
 * contradiciendo al menú: se llegaba por «Estudiantes» a una página que decía
 * «Académico».
 *
 * Aquí se guardan nombres de ruta, no URLs, para poder resolver el camino
 * inverso: dada la ruta actual, a qué grupo pertenece.
 *
 * ── Por qué los grupos son estos y no otros ──────────────────────────────
 *
 * El portal oficial de la UNASAM publica DOS sitios distintos para esta casa:
 * uno de la Facultad y otro del Programa de Estudios, cada uno con su propia
 * presentación, misión, visión, objetivos, organigrama y documentos. Son
 * documentos diferentes, no dos copias del mismo.
 *
 * Nuestro portal contiene hoy, casi por completo, el del Programa: la
 * presentación, el resumen, la misión y los objetivos son los del Programa,
 * aunque el menú los agrupaba bajo «La Facultad». De ahí que «La Facultad»
 * quede corta: solo tiene lo que de verdad es suyo —la historia, que son las
 * resoluciones de creación de la Facultad; el organigrama; y la plana
 * docente—. Crecerá con las autoridades, el consejo y los servicios cuando se
 * carguen. Es preferible un grupo corto y cierto a uno lleno y equivocado.
 *
 * Y se descartó agrupar como el portal oficial. Allí «Competencias»,
 * «Perfiles» y «Estadísticas» son menús de primer nivel con dos a cuatro
 * entradas cada uno: es la taxonomía del expediente de licenciamiento, no la de
 * quien visita. Un postulante no busca «el menú Perfiles»; busca qué va a
 * estudiar y en qué va a acabar trabajando.
 */
class Navegacion
{
    /** @return array<string, array<int, array{0: string, 1: string, 2?: mixed}>> */
    public static function grupos(): array
    {
        return [
            'La Facultad' => [
                ['Historia', 'historia'],
                ['Organigrama', 'organigrama'],
                ['Plana docente', 'docentes'],
            ],
            'El Programa' => [
                ['Presentación', 'presentacion'],
                ['Resumen', 'resumen'],
                ['Misión y Visión', 'mision'],
                ['Objetivos', 'objetivos'],
                ['Plan de Estudios 2023', 'plan-2023'],
                ['Plan de Estudios 2019', 'plan-2019'],
                ['Competencias', 'competencias'],
                ['Perfil de Ingreso', 'perfil-ingreso'],
                ['Perfil de Egreso', 'perfil-egreso'],
                ['Campo Laboral', 'campo-laboral'],
            ],
            'Actualidad' => [
                ['Blog', 'blog'],
                ['Comunicados', 'comunicados'],
            ],
            // «Transparencia» aquí es solo lo que el nombre promete: los papeles
            // y las cifras. El portal oficial mete además en ese cajón a la plana
            // docente y a las noticias, que es donde se pierden: los docentes son
            // el contenido más persuasivo que tiene una facultad y no son un
            // trámite.
            'Transparencia' => [
                ['Documentos normativos', 'documentos'],
                ['Estadísticas', 'estadisticas', 'matriculados'],
            ],
        ];
    }

    /** Enlaces ya resueltos a URL, como los consumen el menú y el pie.
     *
     * @return array<string, array<int, array{0: string, 1: string}>>
     */
    public static function enlaces(): array
    {
        return collect(static::grupos())
            ->map(fn (array $items): array => collect($items)
                ->map(fn (array $item): array => [$item[0], route($item[1], $item[2] ?? [])])
                ->all())
            ->all();
    }

    /**
     * Grupo al que pertenece una ruta, para que la miga de pan diga lo mismo que
     * el menú por el que se llegó.
     *
     * La revista es un caso aparte: es una publicación con sus propias quince
     * secciones y su propia barra, así que todas ellas se identifican como
     * «Revista» y no como el grupo que las contiene.
     */
    public static function grupoDe(?string $rutaActual): ?string
    {
        if ($rutaActual === null) {
            return null;
        }

        if (str_starts_with($rutaActual, 'revista')) {
            return 'Revista';
        }

        foreach (static::grupos() as $grupo => $items) {
            foreach ($items as $item) {
                if ($item[1] === $rutaActual) {
                    return $grupo;
                }
            }
        }

        return match ($rutaActual) {
            'comunicados.show' => 'Actualidad',
            'blog.show' => 'Actualidad',
            'docentes.show' => 'La Facultad',
            default => null,
        };
    }
}

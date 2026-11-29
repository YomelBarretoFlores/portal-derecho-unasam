<?php

namespace App\Services;

use App\Models\Docente;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Imports the teaching staff published on the UNASAM faculty page.
 *
 * Source: database/data/docentes-unasam.json, extracted from
 * unasam.edu.pe/facultad/docentes/... (category, regime, condition, start
 * date, degrees, institutional email). Phones and personal mailboxes were
 * left out of the file on purpose.
 *
 * Rules:
 *  - An existing profile is matched by name (accents, case and word order
 *    ignored: the source writes "SURNAMES NAMES"). Its EMPTY fields are
 *    filled; category and regime are replaced by the UNASAM value when they
 *    differ (user decision); every other curated value is kept.
 *  - A new profile is created published, with a short "reseña" written only
 *    from the official data (the model refuses to publish without one).
 *  - Running it again changes nothing.
 */
class ImportadorDocentesUnasam
{
    public const ARCHIVO = 'data/docentes-unasam.json';

    /** @return array{creados: int, completados: int, actualizados: list<string>} */
    public function importar(): array
    {
        $fuente = json_decode((string) file_get_contents(database_path(self::ARCHIVO)), true, flags: JSON_THROW_ON_ERROR);

        $existentes = Docente::query()->get()->keyBy(fn (Docente $d): string => $this->clave($d->name));
        $orden = (int) Docente::query()->max('orden');
        $resultado = ['creados' => 0, 'completados' => 0, 'actualizados' => []];

        foreach ($fuente as $fila) {
            $categoria = 'Docente '.Str::lower($fila['categoria']);
            $docente = $existentes->get($this->clave($fila['nombre_fuente']));

            if ($docente) {
                $vacios = collect([
                    'email_institucional' => $fila['email'],
                    'condicion' => $fila['condicion'],
                    'fecha_ingreso' => $fila['fecha_ingreso'],
                    'grados_academicos' => $fila['grados'],
                    'grado' => $fila['grado'],
                    'area' => $fila['area'],
                    'categoria' => $categoria,
                    'dedicacion' => $fila['dedicacion'],
                ])->filter(fn (mixed $valor, string $campo): bool => filled($valor) && blank($docente->getAttribute($campo)));

                if ($vacios->isNotEmpty()) {
                    $docente->forceFill($vacios->all())->save();
                    $resultado['completados']++;
                }

                // Category and regime follow UNASAM when they differ (user
                // decision). "Docente asociada" and "Docente asociado" are the
                // same category, so the curated wording is kept in that case.
                $raiz = fn (string $c): string => Str::of($c)->ascii()->lower()->replaceMatches('/(a|o)\b/', '')->value();
                $cambios = [];
                if (filled($docente->dedicacion) && $docente->dedicacion !== $fila['dedicacion']) {
                    $cambios['dedicacion'] = $fila['dedicacion'];
                }
                if (filled($docente->categoria) && ! str_contains($raiz($docente->categoria), $raiz(Str::lower($fila['categoria'])))) {
                    $cambios['categoria'] = $categoria;
                }
                if ($cambios !== []) {
                    foreach ($cambios as $campo => $valor) {
                        $resultado['actualizados'][] = "{$docente->name}: {$campo} «{$docente->getAttribute($campo)}» → «{$valor}»";
                    }
                    $docente->forceFill($cambios)->save();
                }

                continue;
            }

            Docente::query()->create([
                'name' => $fila['nombre'],
                'slug' => $fila['slug'],
                'area' => $fila['area'],
                'grado' => $fila['grado'],
                'grados_academicos' => $fila['grados'],
                'categoria' => $categoria,
                'dedicacion' => $fila['dedicacion'],
                'condicion' => $fila['condicion'],
                'fecha_ingreso' => $fila['fecha_ingreso'],
                'email_institucional' => $fila['email'],
                'resena' => $this->resena($fila),
                'documento_fuente' => $fila['fuente_url'],
                'orden' => ++$orden,
                'estado_editorial' => 'published',
                'activo' => true,
            ]);
            $resultado['creados']++;
        }

        return $resultado;
    }

    /** Name key that ignores accents, case and word order. */
    private function clave(?string $nombre): string
    {
        return Str::of((string) $nombre)->ascii()->lower()->replaceMatches('/[^a-z\s]/', '')
            ->explode(' ')->filter()->sort()->implode(' ');
    }

    /** A short factual summary built only from the official fields. */
    private function resena(array $fila): string
    {
        $desde = $fila['fecha_ingreso'] ? ' desde '.Carbon::parse($fila['fecha_ingreso'])->year : '';
        $datos = collect([
            'categoría '.Str::lower($fila['categoria']),
            Str::lower($fila['dedicacion']),
            filled($fila['condicion']) ? 'condición: '.Str::lower($fila['condicion']) : null,
        ])->filter()->implode(', ');

        // The degrees are not repeated here: the profile lists them right
        // above the "reseña".
        return "Docente del Departamento Académico de Derecho y Ciencia Política de la UNASAM{$desde} ({$datos}).";
    }
}

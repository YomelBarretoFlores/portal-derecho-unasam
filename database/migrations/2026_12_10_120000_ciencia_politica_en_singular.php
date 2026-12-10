<?php

use App\Models\BlogPost;
use App\Models\Comunicado;
use App\Models\Docente;
use App\Models\Hito;
use App\Models\Setting;
use App\Support\CienciaPolitica;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The programme is "Derecho y Ciencia Política", in singular. Rewrites the
 * wrong plural in content already stored. Idempotent: rows without the plural
 * are left alone (the tables are small, so they are compared in PHP). Saved through Eloquent so the public cache is refreshed.
 * The audit trail (content_audits) is history and is not rewritten.
 */
return new class extends Migration
{
    private const COLUMNAS = [
        Setting::class => ['valor'],
        Docente::class => ['area', 'grado', 'resena', 'grados_academicos'],
        Hito::class => ['titulo', 'descripcion'],
        BlogPost::class => ['titulo', 'extracto', 'contenido', 'autor'],
        Comunicado::class => ['titulo', 'contenido'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNAS as $modelo => $columnas) {
            $tabla = (new $modelo)->getTable();
            $columnas = array_values(array_filter($columnas, fn (string $c) => Schema::hasColumn($tabla, $c)));

            $modelo::query()->withoutGlobalScopes()
                ->each(function ($registro) use ($columnas) {
                    foreach ($columnas as $columna) {
                        $registro->{$columna} = CienciaPolitica::singularEn($registro->{$columna});
                    }
                    if ($registro->isDirty()) {
                        $registro->save();
                    }
                });
        }
    }

    public function down(): void
    {
        // A wording fix; there is nothing to restore.
    }
};

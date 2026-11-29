<?php

use App\Models\Docente;
use Illuminate\Database\Migrations\Migration;

/**
 * Faculty authorities as published on the UNASAM faculty page
 * (unasam.edu.pe/facultad/decano, /directores, /jefesdepartamentos and
 * /consejofacultad, Res. de Consejo Universitario-Rector N.° 746-2023-UNASAM).
 *
 * Idempotent and conservative: a post is only written where none is set, so
 * whatever the panel already says wins. Saved through Eloquent so the public
 * content cache is refreshed.
 */
return new class extends Migration
{
    private const CARGOS = [
        'felix-claudio-julca-guerrero' => ['Decano de la Facultad', 1],
        'elmer-robles-blacido' => ['Director de la Escuela Profesional de Derecho y Ciencia Política', 2],
        'fany-soledad-vera-gutierrez' => ['Jefa del Departamento Académico de Derecho y Ciencia Política', 3],
    ];

    private const CONSEJO = [
        'jose-antonio-becerra-ruiz',
        'elmer-robles-blacido',
        'felix-claudio-julca-guerrero',
        'florentino-obregon-obregon',
        'armando-coral-rodriguez',
        'pepe-zenobio-melgarejo-barreto',
    ];

    public function up(): void
    {
        foreach (self::CARGOS as $slug => [$cargo, $orden]) {
            $docente = Docente::query()->where('slug', $slug)->whereNull('cargo')->first();
            $docente?->forceFill(['cargo' => $cargo, 'orden_autoridad' => $orden])->save();
        }

        foreach (Docente::query()->whereIn('slug', self::CONSEJO)->where('consejo_facultad', false)->get() as $docente) {
            $docente->forceFill(['consejo_facultad' => true])->save();
        }
    }

    public function down(): void
    {
        // Data only: dropping the columns (previous migration) removes it.
    }
};

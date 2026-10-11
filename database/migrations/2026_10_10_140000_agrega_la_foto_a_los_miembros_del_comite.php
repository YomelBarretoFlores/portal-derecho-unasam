<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El retrato de cada miembro del comité.
 *
 * La dirección de la revista mandó dos documentos de Word con las fotografías
 * —una por persona, con su grado, su nombre y su afiliación— y hasta ahora la
 * ficha de cada miembro enseñaba sus iniciales en un círculo, porque no había
 * dónde guardar una foto.
 *
 * Se guarda la RUTA, no la imagen. Las fotos del primer lote viajan en el
 * repositorio, como el logo y las plantillas, y esta columna dice cuál le toca
 * a quién. Así un cambio de nombre en el panel —que los ha habido, y de ahí
 * salieron cinco duplicados— no desconecta a nadie de su retrato.
 *
 * Y queda por encima la colección «foto» de Media Library: lo que se suba
 * desde el panel manda sobre lo que trae el repositorio, igual que con el logo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revista_miembros', function (Blueprint $tabla): void {
            $tabla->string('foto_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('revista_miembros', function (Blueprint $tabla): void {
            $tabla->dropColumn('foto_path');
        });
    }
};

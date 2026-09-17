<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La ficha rápida de «Normas para autores» estaba escrita a mano en la
 * plantilla: formato de página, tipografía, márgenes, límites del resumen y
 * número máximo de autores. Ocho datos que el equipo editorial no podía tocar.
 *
 * Tres de esos ocho —arbitraje, norma de citación y periodicidad— ya eran
 * campos del panel y estaban duplicados en la plantilla, de modo que cambiarlos
 * en el panel no cambiaba la página que lee un autor antes de enviar. Esos tres
 * pasan a leerse de sus campos y no se guardan aquí.
 *
 * Los otros cinco no tenían sitio en ninguna parte, así que se les da uno. La
 * migración los copia tal cual estaban publicados: nadie tiene que volver a
 * teclearlos y la página no cambia el día que se aplica.
 */
return new class extends Migration
{
    /** Lo que decía la plantilla, palabra por palabra. */
    private const FICHA_PUBLICADA = [
        'Formato' => 'A4 · Garamond 12 · interlineado 1.5',
        'Títulos' => 'Garamond 13 · máximo 15 palabras',
        'Márgenes' => 'Izquierdo 3 cm · restantes 2.5 cm',
        'Resumen' => 'Máximo 200 palabras · 3 a 5 palabras clave',
        'Autoría' => 'Máximo cuatro autores',
    ];

    public function up(): void
    {
        Schema::table('revistas', function (Blueprint $table): void {
            $table->json('normas_ficha')->nullable()->after('normas_publicacion');
        });

        // Se rellenan las revistas que ya existen para que la página siga
        // diciendo exactamente lo mismo antes y después de migrar.
        DB::table('revistas')->whereNull('normas_ficha')->update([
            'normas_ficha' => json_encode(self::FICHA_PUBLICADA, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function down(): void
    {
        Schema::table('revistas', function (Blueprint $table): void {
            $table->dropColumn('normas_ficha');
        });
    }
};

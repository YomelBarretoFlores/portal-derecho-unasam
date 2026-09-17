<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La identidad del autor, separada de la del panel.
 *
 * Hasta ahora un manuscrito llegaba sin dueño: el autor rellenaba el
 * formulario, recibía un código «DYC-XXXXXXXXXXXX» y ese código —más su
 * correo— era el único asidero que tenía. Si lo perdía, no había forma de
 * recuperarlo salvo escribir al equipo editorial. Y el portal no podía
 * responder a lo que el cliente pide: cuándo envié, por qué fases pasó, si
 * hubo correcciones, quién lo aprobó y cuándo.
 *
 * Para eso hace falta una identidad a la que colgar los envíos. La pregunta
 * era dónde ponerla, y la respuesta NO es la tabla «users».
 *
 * «users» es la tabla que da acceso a /admin. Hoy tiene una sola fila: el
 * superadministrador. Si los autores vivieran ahí, lo único que separaría a un
 * desconocido del panel sería el método canAccessPanel() del modelo. Funciona
 * hoy; basta un descuido futuro —un rol por defecto, un is_admin mal puesto—
 * para que deje de funcionar, y el fallo sería catastrófico y silencioso.
 *
 * Con una tabla y un «guard» propios eso no puede ocurrir por construcción:
 * una sesión de autor no es una sesión de panel y ninguna línea de código
 * puede confundirlas. El precio es esta migración; la alternativa se paga una
 * sola vez, pero se paga entera.
 *
 * El documento y el WhatsApp van en «text» y no en «string» porque el modelo
 * los cifra: el valor cifrado no cabe en los 255 caracteres de un varchar.
 * Es el mismo criterio que ya sigue revista_envios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autores', function (Blueprint $table) {
            $table->id();
            $table->string('nombres');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // Los mismos datos que hoy se teclean en el paso 1 del formulario
            // de envío. Viven aquí para que el autor no vuelva a escribirlos en
            // cada manuscrito; se COPIAN al envío en el momento de enviarlo,
            // nunca se leen a través de la relación (ver la migración que añade
            // autor_id a revista_envios, que explica por qué).
            $table->text('documento_identidad');
            $table->string('afiliacion');
            $table->string('ciudad');
            $table->string('pais');
            $table->text('whatsapp');
            $table->string('orcid')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        /*
         * Tabla de tokens propia, y esto no es manía de simetría.
         *
         * El repositorio de tokens de Laravel busca la fila SOLO por correo
         * (DatabaseTokenRepository::exists() compara email + hash del token, y
         * no ata el token al proveedor que lo emitió). Con una tabla compartida
         * entre «users» y «autores», un editor y un autor que tuvieran el mismo
         * correo compartirían una única fila: la petición de recuperación de
         * uno invalidaría el token pendiente del otro, y un token emitido por
         * el lado del autor validaría en el formulario de restablecimiento del
         * panel.
         *
         * Es decir: reconstruiría exactamente el puente entre las dos
         * identidades que separarlas venía a impedir. Una tabla más es barata.
         */
        Schema::create('autor_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autor_password_reset_tokens');
        Schema::dropIfExists('autores');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El manuscrito pasa a tener dueño, sin dejar de guardar lo que se declaró.
 *
 * Lo primero que uno piensa al añadir cuentas es mover los datos del autor a la
 * tabla «autores» y leerlos por la relación. Sería un error, y de los que no se
 * notan hasta que es tarde:
 *
 * - El envío guarda «consentimiento_at»: la fecha en que el autor consintió el
 *   tratamiento de ESOS datos. Si los datos se leyeran por la relación, editar
 *   el perfil reescribiría retroactivamente aquello a lo que se consintió. Eso
 *   no es una molestia de interfaz, es un registro falsificado.
 * - «email_institucional» es la llave con la que hoy se consulta el estado y se
 *   mandan correcciones. Leerlo por la relación significaría que cambiar el
 *   correo del perfil cambia quién puede abrir envíos antiguos.
 * - El documento y el WhatsApp están cifrados y excluidos a propósito del
 *   historial de auditoría. Moverlos dejaría al envío sin ninguna copia de lo
 *   que se declaró, y sin nada a lo que recurrir.
 * - Los coautores ya se guardan como texto dentro del envío. Guardar al autor
 *   principal de otra manera dejaría el registro incoherente consigo mismo.
 *
 * Así que las ocho columnas se quedan donde están y se COPIAN desde la cuenta
 * en el momento de enviar. La cuenta es la identidad de hoy; el envío es la
 * declaración congelada de aquel día. Es justo lo que hace que sirva de prueba.
 *
 * «autor_id» es nullable y nullOnDelete —no cascadeOnDelete, que es la
 * convención del resto del proyecto— porque borrar una cuenta NO puede borrar
 * manuscritos: el expediente editorial sobrevive a la cuenta, sin ella detrás.
 * Es además lo que hace posible atender una solicitud de supresión de datos sin
 * destruir el archivo de la revista.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revista_envios', function (Blueprint $table) {
            $table->foreignId('autor_id')->nullable()->after('revista_id')
                ->constrained('autores')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('revista_envios', function (Blueprint $table) {
            $table->dropForeign(['autor_id']);
            $table->dropColumn('autor_id');
        });
    }
};

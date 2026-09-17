<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La bitácora de cada manuscrito: qué pasó, cuándo y quién lo decidió.
 *
 * Hasta ahora el recorrido de un envío cabía en una columna, «estado», que se
 * sobrescribe. Un manuscrito «aceptado» no sabe decir cuándo pasó por revisión
 * por pares, cuántas veces lo observaron ni quién firmó la aceptación: cada
 * cambio borra el anterior. El cliente pide exactamente lo contrario —que quede
 * constancia de la fecha de envío, de las etapas, de las correcciones, de quién
 * validó y de cuándo se aprobó—, y eso no se saca de un campo que se pisa.
 *
 * Existe «content_audits», pero no sirve para esto: guarda diferencias crudas
 * de columnas, incluidas las observaciones internas, y está pensado para que un
 * superadministrador investigue, no para enseñárselo al autor. Son dos cosas
 * distintas y conviven: la auditoría es forense, esta tabla es el expediente.
 *
 * Tres decisiones que conviene no deshacer:
 *
 * 1. **Solo se añade.** No hay «updated_at» porque una fila no se actualiza
 *    nunca, y el modelo lanza una excepción si alguien lo intenta. Un historial
 *    que se puede editar no es un historial.
 *
 * 2. **El actor se guarda por relación Y por nombre.** La relación dice quién
 *    fue mientras esa cuenta exista; el nombre copiado sobrevive a que un
 *    editor deje la facultad y se borre su usuario. Sin la copia, el día que
 *    alguien se marche el expediente diría «decidido por: nadie».
 *
 * 3. **Dos notas, no una.** «nota_publica» la lee el autor; «nota_interna» no
 *    sale del panel. Con un solo campo, la primera vez que un editor escribiera
 *    ahí algo que no era para el autor, se lo estaría enseñando.
 *
 * Y una que es una regla editorial, no técnica: aquí NO hay ninguna columna
 * para identificar a un árbitro. La revista se declara arbitrada por pares y el
 * arbitraje es ciego; si la columna existiera, tarde o temprano alguien la
 * rellenaría y acabaría delante del autor. Que los dictámenes se registren sin
 * nombre no depende de la disciplina de nadie: no hay dónde escribirlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revista_envio_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revista_envio_id')->constrained('revista_envios')->cascadeOnDelete();

            $table->string('tipo');

            // De dónde a dónde. Ambos nulos en los eventos que no mueven el
            // estado, como el registro de un dictamen recibido.
            $table->string('de_estado')->nullable();
            $table->string('a_estado')->nullable();

            // Nulos cuando el evento lo escribe el sistema (la recepción de un
            // manuscrito no la decide nadie: la provoca el propio autor).
            $table->nullableMorphs('actor');
            $table->string('actor_nombre')->nullable();

            $table->text('nota_publica')->nullable();
            $table->text('nota_interna')->nullable();
            $table->boolean('visible_para_autor')->default(true);

            // Separado de created_at a propósito: un editor puede registrar hoy
            // un dictamen que llegó por correo la semana pasada. created_at dice
            // cuándo se escribió la fila; ocurrido_en, cuándo pasó de verdad.
            $table->timestamp('ocurrido_en');
            $table->timestamp('created_at')->nullable();

            $table->index(['revista_envio_id', 'ocurrido_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revista_envio_eventos');
    }
};

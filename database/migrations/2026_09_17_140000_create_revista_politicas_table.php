<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Políticas editoriales de la revista, una por página.
 *
 * Llalliq —la otra revista de la UNASAM— publica dieciséis: acceso abierto,
 * derechos de autor, revisión por pares, ética, retractaciones, uso de
 * inteligencia artificial… Nosotros teníamos una sola página de 219 caracteres
 * que decía «de acuerdo con las normas para autores».
 *
 * No son adorno: Latindex exige explícitamente acceso abierto, aviso de
 * derechos de autor, proceso de revisión por pares y declaración de ética. Sin
 * ellas la revista no entra en el catálogo.
 *
 * Tabla propia y no campos en la ficha de la revista, porque la lista crece:
 * los índices piden políticas nuevas cada pocos años —la de IA no existía hace
 * tres— y el equipo editorial tiene que poder añadirlas sin que nadie toque
 * código.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revista_politicas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revista_id')->constrained('revistas')->cascadeOnDelete();

            // El grupo es el que ordena la página índice. Se guarda como texto y
            // no como enum de base de datos: añadir un grupo no puede exigir una
            // migración, por lo mismo que arriba.
            $table->string('grupo')->default('proceso');
            $table->string('titulo');
            $table->string('slug');
            $table->text('resumen')->nullable();
            $table->longText('contenido')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->string('estado_editorial')->default('draft');
            $table->timestamps();

            $table->unique(['revista_id', 'slug']);
            $table->index(['revista_id', 'grupo', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revista_politicas');
    }
};

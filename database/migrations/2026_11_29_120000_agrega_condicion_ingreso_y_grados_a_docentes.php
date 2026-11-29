<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fields the UNASAM faculty page publishes for every teacher and the portal
 * did not store: employment condition, start date and the list of degrees.
 * Additive and nullable: existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->string('condicion')->nullable()->after('dedicacion');
            $table->date('fecha_ingreso')->nullable()->after('condicion');
            $table->json('grados_academicos')->nullable()->after('grado');
        });
    }

    public function down(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->dropColumn(['condicion', 'fecha_ingreso', 'grados_academicos']);
        });
    }
};

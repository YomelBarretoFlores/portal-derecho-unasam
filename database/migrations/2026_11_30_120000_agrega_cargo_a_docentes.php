<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faculty posts: the post a teacher holds (dean, school director, head of
 * department), its order among the authorities, and Faculty Council
 * membership. Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->string('cargo')->nullable()->after('condicion');
            $table->unsignedSmallInteger('orden_autoridad')->nullable()->after('cargo');
            $table->boolean('consejo_facultad')->default(false)->after('orden_autoridad');
        });
    }

    public function down(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->dropColumn(['cargo', 'orden_autoridad', 'consejo_facultad']);
        });
    }
};

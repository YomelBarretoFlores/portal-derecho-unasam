<?php

use App\Services\ImportadorDocentesUnasam;
use Illuminate\Database\Migrations\Migration;

/**
 * Imports the 31 teachers listed on the UNASAM faculty page
 * (database/data/docentes-unasam.json) into production on deploy.
 *
 * It runs here and not from a developer machine because the local .env points
 * at the production database. The importer is idempotent: existing profiles
 * are matched by name and only their empty fields are filled.
 *
 * Skipped in the test suite, where every test builds its own data; the
 * importer itself is covered by PlanaDocenteUnasamTest.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        app(ImportadorDocentesUnasam::class)->importar();
    }

    public function down(): void
    {
        // Data import: rolling back the schema migration removes the new
        // columns; imported profiles are managed from the panel.
    }
};

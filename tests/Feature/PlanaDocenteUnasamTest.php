<?php

namespace Tests\Feature;

use App\Models\Docente;
use App\Services\ImportadorDocentesUnasam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teaching staff imported from the faculty page on the UNASAM portal
 * (unasam.edu.pe/facultad/docentes/...): 31 profiles with category, regime,
 * condition, start date, degrees and institutional email.
 *
 * Only the institutional @unasam.edu.pe address is published: the source also
 * lists personal mobiles and personal mailboxes, which stay out on purpose.
 */
class PlanaDocenteUnasamTest extends TestCase
{
    use RefreshDatabase;

    private function importar(): array
    {
        return app(ImportadorDocentesUnasam::class)->importar();
    }

    public function test_it_publishes_every_teacher_from_the_source(): void
    {
        $this->importar();

        $this->assertSame(31, Docente::query()->count());
        $this->assertSame(31, Docente::query()->activos()->count());

        $julca = Docente::query()->where('slug', 'felix-claudio-julca-guerrero')->firstOrFail();
        $this->assertSame('Docente principal', $julca->categoria);
        $this->assertSame('Tiempo completo', $julca->dedicacion);
        $this->assertSame('Nombrado', $julca->condicion);
        $this->assertSame('2004-04-21', $julca->fecha_ingreso->toDateString());
        $this->assertContains('Doctorado en Derecho', $julca->grados_academicos);
        $this->assertSame('fjulca@unasam.edu.pe', $julca->email_institucional);
        $this->assertStringStartsWith('https://www.unasam.edu.pe/facultad/docente/', $julca->documento_fuente);
        $this->assertNotEmpty($julca->resena);
    }

    public function test_curated_profiles_are_completed_not_overwritten(): void
    {
        $lucia = Docente::query()->create([
            'name' => 'Lucía Buleje Ayala',
            'slug' => 'lucia-buleje-ayala',
            'categoria' => 'Docente auxiliar',
            'dedicacion' => 'Tiempo completo',
            'resena' => 'Reseña curada desde el documento oficial.',
            'documento_fuente' => 'CV oficial.docx',
            'estado_editorial' => 'published',
        ]);

        $this->importar();

        $lucia->refresh();
        $this->assertSame(1, Docente::query()->where('name', 'like', '%Buleje%')->count());
        // Category and regime follow UNASAM when they differ (user decision:
        // "Sobre las diferencias, guíate de la unasam"): the source says
        // "Tiempo parcial".
        $this->assertSame('Tiempo parcial', $lucia->dedicacion);
        $this->assertSame('Docente auxiliar', $lucia->categoria);
        $this->assertSame('Reseña curada desde el documento oficial.', $lucia->resena);
        $this->assertSame('CV oficial.docx', $lucia->documento_fuente);
        // Empty fields are filled.
        $this->assertSame('lbulejea@unasam.edu.pe', $lucia->email_institucional);
        $this->assertSame('Nombrado', $lucia->condicion);
        $this->assertNotEmpty($lucia->grados_academicos);
    }

    public function test_category_follows_unasam_but_keeps_the_gendered_form_when_equal(): void
    {
        $fany = Docente::query()->create([
            'name' => 'Fany Soledad Vera Gutierrez', 'slug' => 'fany-soledad-vera-gutierrez',
            'categoria' => 'Docente asociada', 'dedicacion' => 'Tiempo completo',
            'resena' => 'Reseña curada.', 'documento_fuente' => 'CV.docx', 'estado_editorial' => 'published',
        ]);
        $katherine = Docente::query()->create([
            'name' => 'Katherine Mónica Castro Menacho', 'slug' => 'katherine-monica-castro-menacho',
            'categoria' => 'Docente ordinaria auxiliar', 'dedicacion' => 'Tiempo completo',
            'resena' => 'Reseña curada.', 'documento_fuente' => 'CV.docx', 'estado_editorial' => 'published',
        ]);

        $this->importar();

        // UNASAM: "Principal" -> updated.
        $this->assertSame('Docente principal', $fany->refresh()->categoria);
        // UNASAM: "Auxiliar" -> same category, the curated wording stays.
        $this->assertSame('Docente ordinaria auxiliar', $katherine->refresh()->categoria);
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->importar();
        $antes = Docente::query()->orderBy('id')->get()->map->only(['slug', 'orden', 'email_institucional'])->all();

        $segunda = $this->importar();

        $this->assertSame(0, $segunda['creados']);
        $this->assertSame(0, $segunda['completados']);
        $this->assertSame($antes, Docente::query()->orderBy('id')->get()->map->only(['slug', 'orden', 'email_institucional'])->all());
    }

    public function test_only_institutional_addresses_are_published(): void
    {
        $this->importar();

        $correos = Docente::query()->whereNotNull('email_institucional')->pluck('email_institucional');

        $this->assertNotEmpty($correos);
        foreach ($correos as $correo) {
            $this->assertStringEndsWith('@unasam.edu.pe', $correo);
            $this->assertNotSame('mesadepartesfdccpp@unasam.edu.pe', $correo, 'The faculty inbox is not a teacher address.');
        }

        $datos = file_get_contents(database_path('data/docentes-unasam.json'));
        $this->assertDoesNotMatchRegularExpression('/gmail|hotmail|telefono|\b9\d{2}\s?\d{3}\s?\d{3}\b/i', $datos);
    }

    public function test_the_profile_shows_condition_start_date_and_degrees(): void
    {
        $this->importar();

        $this->get(route('docentes.show', 'felix-claudio-julca-guerrero'))
            ->assertOk()
            ->assertSee('Condición')
            ->assertSee('Nombrado')
            ->assertSee('Docente desde')
            ->assertSee('21 de abril de 2004')
            ->assertSee('Grados académicos')
            ->assertSee('Doctorado en Derecho')
            ->assertSee('img/docentes/felix-claudio-julca-guerrero.webp', false);
    }

    public function test_a_teacher_without_photo_gets_the_generic_avatar(): void
    {
        $this->importar();

        $this->get(route('docentes.show', 'teodorico-claudio-cristobal-tamara'))
            ->assertOk()
            ->assertSee('avatar-docente', false)
            ->assertDontSee('team-1.jpg', false);
    }
}

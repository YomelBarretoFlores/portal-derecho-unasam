<?php

namespace Tests\Feature;

use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The journal record (with its media, contacts and members) used to be
 * loaded two or three times per page: by the controller, the header and the
 * sidebar, four queries each time. With the database far from the server,
 * every repeated query cost hundreds of milliseconds.
 */
class LaRevistaNoRepiteConsultasTest extends TestCase
{
    use RefreshDatabase;

    private function revista(array $extra = []): Revista
    {
        return Revista::query()->create(array_merge([
            'nombre' => 'Derecho y Cultura, Revista Científica de Derecho y Antropología Jurídica',
            'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026',
            'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.',
            'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas oficiales.</p>',
            'normas_ficha' => ['Formato' => 'A4'],
            'contenido_politicas' => '<p>Políticas.</p>',
            'contenido_indexacion' => '<p>Indexación.</p>',
            'contenido_privacidad' => '<p>Privacidad.</p>',
            'estado_editorial' => 'published',
        ], $extra));
    }

    #[DataProvider('paginas')]
    public function test_the_journal_record_is_loaded_once_per_page(string $ruta): void
    {
        $this->revista();
        // Warm the public content cache, as it is in production.
        $this->get($ruta)->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($ruta)->assertOk();
        $consultas = collect(DB::getQueryLog())->pluck('query');

        $this->assertLessThanOrEqual(1, $consultas->filter(fn (string $q): bool => str_starts_with($q, 'select * from "revistas"'))->count(),
            "The journal record is queried more than once on {$ruta}.");
        $this->assertLessThanOrEqual(1, $consultas->filter(fn (string $q): bool => str_starts_with($q, 'select * from "revista_contactos"'))->count());
    }

    public function test_member_portraits_load_in_one_query_not_one_per_member(): void
    {
        $revista = $this->revista();
        foreach (range(1, 6) as $i) {
            \App\Models\RevistaMiembro::query()->create([
                'revista_id' => $revista->id, 'grupo' => 'comite_editorial',
                'nombre' => "Miembro {$i}", 'activo' => true,
            ]);
        }
        $this->get('/revista/comite-editorial')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/revista/comite-editorial')->assertOk()->assertSee('Miembro 6');

        $media = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $q): bool => str_starts_with($q, 'select * from "media"'));
        // One for the journal logo, one for every member portrait together.
        $this->assertLessThanOrEqual(2, $media->count());
    }

    public function test_the_current_issue_page_does_not_query_the_sidebar_data_twice(): void
    {
        $this->revista();
        $this->get('/revista/actual')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/revista/actual')->assertOk();
        $consultas = collect(DB::getQueryLog())->pluck('query');

        $this->assertSame(1, $consultas->filter(fn (string $q): bool => str_starts_with($q, 'select * from "revista_documentos"'))->count());
        $this->assertSame(1, $consultas->filter(fn (string $q): bool => str_starts_with($q, 'select * from "revista_avisos"'))->count());
    }

    public function test_a_change_is_seen_on_the_next_request(): void
    {
        // Remembered per request, not per process: the next request sees
        // the update (the leak a process-wide memo caused in the suite).
        $revista = $this->revista();
        $this->get('/revista/normas-para-autores')->assertOk();

        $revista->update(['contacto_email' => 'nuevo-contacto@unasam.edu.pe']);

        $this->get('/revista/normas-para-autores')->assertOk()->assertSee('nuevo-contacto@unasam.edu.pe');
    }

    /** @return array<string, array{string}> */
    public static function paginas(): array
    {
        return [
            'portada' => ['/revista'],
            'normas' => ['/revista/normas-para-autores'],
            'envíos' => ['/revista/envios'],
            'actual' => ['/revista/actual'],
            'sobre' => ['/revista/sobre-la-revista'],
        ];
    }
}

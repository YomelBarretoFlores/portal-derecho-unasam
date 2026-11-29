<?php

namespace Tests\Feature;

use App\Models\Docente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pagination in Spanish, identical in dev and production.
 *
 * On Render the controls showed the raw keys "pagination.previous" /
 * "pagination.next" in the mobile layout at desktop width: the default view
 * lives in vendor/, which the Docker asset stage does not have, so Tailwind
 * never generated its responsive classes; and there was no
 * lang/es/pagination.php. The site now ships its own view under resources/.
 */
class PaginacionEnEspanolTest extends TestCase
{
    use RefreshDatabase;

    private function docentes(int $cuantos): void
    {
        foreach (range(1, $cuantos) as $i) {
            Docente::query()->create([
                'name' => "Docente Prueba {$i}",
                'slug' => "docente-prueba-{$i}",
                'categoria' => 'Docente auxiliar',
                'dedicacion' => 'Tiempo completo',
                'resena' => 'Reseña.',
                'documento_fuente' => 'Fuente.',
                'estado_editorial' => 'published',
                'orden' => $i,
            ]);
        }
    }

    public function test_the_pager_speaks_spanish_and_never_shows_raw_keys(): void
    {
        $this->docentes(13);

        $html = $this->get(route('docentes'))->assertOk()->getContent();

        $this->assertStringNotContainsString('pagination.', $html);
        $this->assertStringNotContainsString('Showing', $html);
        $this->assertStringContainsString('Mostrando 1 a 12 de 13', $html);
        $this->assertStringContainsString('Siguiente', $html);
        $this->assertStringContainsString('aria-label="Paginación"', $html);
        $this->assertStringContainsString('?page=2', $html);
    }

    public function test_the_second_page_offers_previous_and_marks_the_current_page(): void
    {
        $this->docentes(13);

        $this->get(route('docentes', ['page' => 2]))->assertOk()
            ->assertSee('Anterior')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Mostrando 13 a 13 de 13');
    }

    public function test_the_view_lives_where_the_docker_asset_stage_can_see_it(): void
    {
        // The asset stage copies resources/ only; a view (or @source) in
        // vendor/ is invisible to Tailwind there.
        $this->assertFileExists(resource_path('views/vendor/pagination/tailwind.blade.php'));
        $this->assertFileExists(lang_path('es/pagination.php'));
        $this->assertStringNotContainsString('vendor/laravel', file_get_contents(resource_path('css/app.css')));
    }
}

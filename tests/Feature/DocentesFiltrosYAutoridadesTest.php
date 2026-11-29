<?php

namespace Tests\Feature;

use App\Filament\Resources\Docentes\Pages\ListDocentes;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Teachers can be filtered by category, on the site and in the panel, and
 * the faculty authorities stand out, as the UNASAM faculty page does
 * (Decanatura, Directores de Escuela, Jefes de Departamento, Consejo).
 */
class DocentesFiltrosYAutoridadesTest extends TestCase
{
    use RefreshDatabase;

    private function docente(string $nombre, string $categoria, array $extra = []): Docente
    {
        return Docente::query()->create(array_merge([
            'name' => $nombre,
            'slug' => \Illuminate\Support\Str::slug($nombre),
            'categoria' => $categoria,
            'dedicacion' => 'Tiempo completo',
            'resena' => 'Reseña.',
            'documento_fuente' => 'Fuente.',
            'estado_editorial' => 'published',
        ], $extra));
    }

    private function plana(): void
    {
        $this->docente('Félix Decano Julca', 'Docente principal', ['cargo' => 'Decano de la Facultad', 'orden_autoridad' => 1, 'consejo_facultad' => true]);
        $this->docente('Elmer Director Robles', 'Docente principal', ['cargo' => 'Director de la Escuela Profesional', 'orden_autoridad' => 2, 'consejo_facultad' => true]);
        $this->docente('Fany Jefa Vera', 'Docente principal', ['cargo' => 'Jefa del Departamento Académico', 'orden_autoridad' => 3]);
        $this->docente('Pepe Consejero Melgarejo', 'Docente auxiliar', ['consejo_facultad' => true]);
        $this->docente('Lola Asociada Solórzano', 'Docente asociada');
        $this->docente('Katherine Ordinaria Castro', 'Docente ordinaria auxiliar');
    }

    public function test_authorities_lead_the_page_in_their_order_with_their_post(): void
    {
        $this->plana();

        $html = $this->get(route('docentes'))->assertOk()->getContent();
        $autoridades = substr($html, strpos($html, 'Autoridades de la Facultad'));

        $this->assertSeeInOrderHtml($autoridades, [
            'Decano de la Facultad', 'Félix Decano Julca',
            'Director de la Escuela Profesional', 'Elmer Director Robles',
            'Jefa del Departamento Académico', 'Fany Jefa Vera',
        ]);
        // Council members carry their label on the card.
        $this->assertStringContainsString('Consejo de Facultad', $html);
    }

    public function test_the_category_filter_lists_only_that_category_with_counts(): void
    {
        $this->plana();

        $this->get(route('docentes'))->assertOk()
            ->assertSee('Todos (6)')
            ->assertSee('Principales (3)')
            ->assertSee('Asociados (1)')
            ->assertSee('Auxiliares (2)');

        // "Docente ordinaria auxiliar" counts as auxiliar; "asociada" as asociado.
        $this->get(route('docentes', ['categoria' => 'auxiliar']))->assertOk()
            ->assertSee('Pepe Consejero Melgarejo')
            ->assertSee('Katherine Ordinaria Castro')
            ->assertDontSee('Lola Asociada Solórzano')
            ->assertSee('aria-current="page"', false);

        $this->get(route('docentes', ['categoria' => 'asociado']))->assertOk()
            ->assertSee('Lola Asociada Solórzano')
            ->assertDontSee('Katherine Ordinaria Castro');
    }

    public function test_an_unknown_category_shows_everyone(): void
    {
        $this->plana();

        $this->get(route('docentes', ['categoria' => 'inventada']))->assertOk()
            ->assertSee('Lola Asociada Solórzano')
            ->assertSee('Katherine Ordinaria Castro');
    }

    public function test_the_profile_shows_the_post_and_council_membership(): void
    {
        $this->plana();
        $decano = Docente::query()->where('name', 'Félix Decano Julca')->firstOrFail();

        $this->get(route('docentes.show', $decano->slug))->assertOk()
            ->assertSee('Decano de la Facultad')
            ->assertSee('Consejo de Facultad');
    }

    public function test_the_panel_filters_by_category_authorities_and_council(): void
    {
        $this->plana();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        \Filament\Facades\Filament::bootCurrentPanel();

        $principales = Docente::query()->where('categoria', 'like', '%principal%')->get();
        $auxiliares = Docente::query()->where('categoria', 'like', '%auxiliar%')->get();

        Livewire::test(ListDocentes::class)
            ->filterTable('categoria_clave', 'principal')
            ->assertCanSeeTableRecords($principales)
            ->assertCanNotSeeTableRecords($auxiliares);

        Livewire::test(ListDocentes::class)
            ->filterTable('autoridad', true)
            ->assertCanSeeTableRecords(Docente::query()->whereNotNull('cargo')->get())
            ->assertCanNotSeeTableRecords(Docente::query()->whereNull('cargo')->get());

        Livewire::test(ListDocentes::class)
            ->filterTable('consejo_facultad', true)
            ->assertCanSeeTableRecords(Docente::query()->where('consejo_facultad', true)->get())
            ->assertCanNotSeeTableRecords(Docente::query()->where('consejo_facultad', false)->get());
    }

    public function test_the_unasam_posts_are_loaded_on_deploy(): void
    {
        foreach (['felix-claudio-julca-guerrero', 'elmer-robles-blacido', 'fany-soledad-vera-gutierrez', 'pepe-zenobio-melgarejo-barreto'] as $slug) {
            $this->docente(str($slug)->replace('-', ' ')->title(), 'Docente auxiliar', ['slug' => $slug]);
        }

        (require database_path('migrations/2026_11_30_120100_asigna_las_autoridades_de_la_facultad.php'))->up();

        $this->assertSame('Decano de la Facultad', Docente::query()->where('slug', 'felix-claudio-julca-guerrero')->value('cargo'));
        $this->assertSame(3, (int) Docente::query()->where('slug', 'fany-soledad-vera-gutierrez')->value('orden_autoridad'));
        $this->assertTrue((bool) Docente::query()->where('slug', 'pepe-zenobio-melgarejo-barreto')->value('consejo_facultad'));
        $this->assertNull(Docente::query()->where('slug', 'pepe-zenobio-melgarejo-barreto')->value('cargo'));
    }

    /** @param list<string> $fragmentos */
    private function assertSeeInOrderHtml(string $html, array $fragmentos): void
    {
        $desde = 0;
        foreach ($fragmentos as $fragmento) {
            $posicion = strpos($html, $fragmento, $desde);
            $this->assertNotFalse($posicion, "Missing or out of order: {$fragmento}");
            $desde = $posicion + strlen($fragmento);
        }
    }
}

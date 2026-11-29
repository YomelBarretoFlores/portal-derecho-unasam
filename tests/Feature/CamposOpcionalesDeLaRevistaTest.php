<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Qué pasa cuando estos dos campos se dejan en blanco.
 *
 * Llevaban escritos desde el principio y no salían en ninguna parte; ahora se
 * publican. Pero no se comportan igual, y conviene que esté escrito:
 *
 *   · «resumen de la resolución» NO se puede vaciar mientras la revista esté
 *     publicada. Es uno de los nueve campos que el propio modelo exige para
 *     publicar, y esa regla es anterior a que se pintara en la web. O sea que
 *     se venía obligando al equipo editorial a escribir un texto que luego no
 *     se veía en ninguna parte.
 *
 *   · «tipos de contribución» sí es opcional: vaciarlo quita el bloque entero
 *     de la página de Envíos, titular incluido, sin dejar hueco ni guion.
 */
class CamposOpcionalesDeLaRevistaTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $extra */
    private function revista(array $extra = []): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación de la revista.</p>',
            'enfoque_alcance' => '<p>Enfoque.</p>',
            'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => 'N.° 063-2026-UNASAM-FDCCPP/D.',
            'resolucion_fecha' => '2026-07-06',
            'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'normas_publicacion' => '<p>Normas.</p>',
            'estado_editorial' => EditorialStatus::Published->value,
            ...$extra,
        ]);
    }

    public function test_the_resolution_summary_shows_when_written(): void
    {
        $this->revista(['resolucion_resumen' => 'Aprueba la creación de la revista y su equipo editorial.']);

        // The home page keeps only the number; the summary moved to "Sobre la
        // revista" so the home sidebar stays short.
        $this->get(route('revista'))->assertOk()->assertSee('N.° 063-2026-UNASAM-FDCCPP/D.');
        $this->get(route('revista.sobre'))->assertOk()
            ->assertSee('Aprueba la creación de la revista y su equipo editorial.');
    }

    public function test_the_resolution_summary_cannot_be_emptied_on_a_published_journal(): void
    {
        $revista = $this->revista(['resolucion_resumen' => 'Aprueba la creación de la revista.']);

        // El panel devuelve este mismo error al intentar guardar sin él.
        $this->expectExceptionMessage('El campo resumen de la resolución es obligatorio para publicar la revista.');

        $revista->update(['resolucion_resumen' => null]);
    }

    public function test_the_summary_block_disappears_with_its_separator_when_there_is_no_summary(): void
    {
        // Cinturón: si algún día se quitara esa obligación, el bloque tiene que
        // irse entero. Un separador suelto bajo la fecha es peor que no tenerlo.
        $revista = $this->revista(['resolucion_resumen' => 'Texto que se va a quitar.']);
        // Se vacía sin pasar por el guardado, que es quien exige el campo.
        Revista::query()->whereKey($revista->getKey())->update(['resolucion_resumen' => null]);

        $html = $this->get(route('revista'))->assertOk()
            ->assertSee('Resolución de creación')
            ->assertSee('N.° 063-2026-UNASAM-FDCCPP/D.')
            ->assertDontSee('Texto que se va a quitar.')
            ->getContent();

        $this->assertStringNotContainsString('pt-3 leading-relaxed text-stone-600', $html,
            'Se queda el separador del resumen aunque no haya resumen.');
    }

    public function test_the_accepted_contribution_types_show_when_chosen(): void
    {
        $this->revista([
            'resolucion_resumen' => 'Aprueba la creación de la revista.',
            'tipos_contribucion' => ['articulo_original', 'resena'],
        ]);

        $this->get(route('revista.envios'))->assertOk()
            ->assertSee('Qué se puede enviar')
            ->assertSee('Artículo de investigación original')
            ->assertSee('Reseña');
    }

    public function test_emptying_the_contribution_types_removes_the_whole_block(): void
    {
        $this->revista([
            'resolucion_resumen' => 'Aprueba la creación de la revista.',
            'tipos_contribucion' => [],
        ]);

        // El titular no puede quedarse solo: sin tipos elegidos no hay bloque.
        $this->get(route('revista.envios'))->assertOk()
            ->assertDontSee('Qué se puede enviar');
    }

    public function test_the_page_survives_the_field_never_having_been_touched(): void
    {
        // «tipos_contribucion» ni null ni []: la columna tal cual sale de la
        // migración, que es como está en cualquier revista anterior al campo.
        $this->revista(['resolucion_resumen' => 'Aprueba la creación de la revista.']);

        $this->get(route('revista'))->assertOk();
        $this->get(route('revista.envios'))->assertOk()->assertDontSee('Qué se puede enviar');
    }
}

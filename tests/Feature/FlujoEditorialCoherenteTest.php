<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioEvento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El diagrama público y los estados internos tienen que contar lo mismo.
 *
 * La tira del flujo editorial salía de una lista escrita a mano. Anunciaba
 * «Respuesta por correo», que no es una fase sino algo que ocurre entre fases,
 * y se dejaba fuera «Revisión editorial», que sí lo es: un autor en esa fase
 * consultaba su envío, leía ese nombre, y no lo encontraba en el diagrama.
 */
class FlujoEditorialCoherenteTest extends TestCase
{
    use RefreshDatabase;

    private function revistaPublicada(): void
    {
        Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>Presentación.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'normas_publicacion' => '<p>Normas oficiales.</p>',
            'contenido_politicas' => '<p>Recibe trabajos originales sometidos a revisión por pares doble ciego según las normas para autores.</p>',
            'contenido_indexacion' => '<p>Revista científica digital semestral de la Universidad Nacional Santiago Antúnez de Mayolo.</p>',
            'contenido_privacidad' => '<p>Protege la información de autores y colaboradores durante la gestión editorial de cada manuscrito recibido.</p>',
            'estado_editorial' => 'published',
        ]);
    }

    public function test_every_internal_state_belongs_to_exactly_one_public_phase(): void
    {
        $cubiertos = array_merge(...array_values(RevistaEnvio::FASES_PUBLICAS));

        $this->assertSame(
            [],
            array_diff(array_keys(RevistaEnvio::ESTADOS), $cubiertos),
            'Hay estados que el autor puede ver y que no aparecen en el diagrama público.',
        );

        $this->assertSame(
            [],
            array_diff($cubiertos, array_keys(RevistaEnvio::ESTADOS)),
            'El diagrama público anuncia fases que no corresponden a ningún estado real.',
        );

        $this->assertSame(count($cubiertos), count(array_unique($cubiertos)),
            'Un estado está repetido en dos fases: el autor no sabría en cuál está.');
    }

    /**
     * Las decisiones editoriales tienen que cuadrar con los estados reales.
     *
     * Ahora el estado se mueve con botones declarados en ACCIONES_EDITORIALES,
     * no con un desplegable libre. La ventaja es que ya no caben saltos
     * imposibles; el riesgo nuevo es el contrario: que alguien añada un estado y
     * se olvide de darle forma de llegar, y el manuscrito quede en un sitio al
     * que nadie puede llevarlo. Eso lo vigila esto.
     */
    public function test_every_editorial_action_points_at_real_states(): void
    {
        foreach (RevistaEnvio::ACCIONES_EDITORIALES as $clave => $accion) {
            if ($accion['a_estado'] !== null) {
                $this->assertArrayHasKey($accion['a_estado'], RevistaEnvio::ESTADOS,
                    "La acción «{$clave}» lleva a un estado que no existe.");
            }

            foreach ($accion['desde'] as $origen) {
                $this->assertArrayHasKey($origen, RevistaEnvio::ESTADOS,
                    "La acción «{$clave}» dice salir de un estado que no existe.");
            }

            $this->assertArrayHasKey($clave, RevistaEnvioEvento::TIPOS,
                "La acción «{$clave}» no tiene rótulo para el autor en la bitácora.");
        }
    }

    public function test_no_state_is_a_dead_end_nobody_can_reach(): void
    {
        $alcanzables = collect(RevistaEnvio::ACCIONES_EDITORIALES)
            ->pluck('a_estado')->filter()
            ->merge(RevistaEnvio::ESTADOS_DEL_SISTEMA)
            ->unique()->values()->all();

        $inalcanzables = array_values(array_diff(array_keys(RevistaEnvio::ESTADOS), $alcanzables));

        $this->assertSame([], $inalcanzables,
            'Hay estados a los que no lleva ninguna acción ni el sistema: '.implode(', ', $inalcanzables)
            .'. Un manuscrito no podría llegar ahí salvo corrigiendo el estado a mano.');
    }

    public function test_a_closed_file_is_not_reopened_by_an_ordinary_button(): void
    {
        // Publicado y rechazado cierran el expediente. Volver atrás desde ahí
        // debe costar una corrección manual —que pide motivo, la firma un
        // superadministrador y queda anotada—, no un clic como otro cualquiera.
        foreach (['publicado', 'rechazado'] as $terminal) {
            $this->assertSame([], RevistaEnvio::accionesDesde($terminal),
                "Desde «{$terminal}» hay decisiones ordinarias disponibles: un expediente cerrado se reabriría sin dejar constancia del porqué.");
        }
    }

    public function test_the_decisions_that_affect_the_author_demand_an_explanation(): void
    {
        $obligan = collect(RevistaEnvio::ACCIONES_EDITORIALES)
            ->filter(fn (array $a): bool => $a['nota_publica'] === 'obligatoria')
            ->keys()->sort()->values()->all();

        // Que te observen o te rechacen sin que nadie te diga por qué es
        // exactamente la queja que este trabajo viene a resolver.
        $this->assertSame(['observado', 'rechazado'], $obligan);
    }

    public function test_the_public_page_draws_the_real_phases(): void
    {
        $this->revistaPublicada();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        foreach (array_keys(RevistaEnvio::FASES_PUBLICAS) as $fase) {
            $this->assertStringContainsString($fase, $html, "Falta la fase «{$fase}» en el diagrama.");
        }

        $this->assertStringNotContainsString('Respuesta por correo', $html,
            'Vuelve a anunciarse como fase algo que no lo es.');
    }

    public function test_the_page_does_not_promise_automatic_notifications(): void
    {
        // El portal no manda ningún correo al autor: la única notificación que
        // existe va al panel de los editores. Prometer avisos automáticos
        // dejaría a un autor esperando un mensaje que nunca llega.
        $this->revistaPublicada();

        $html = $this->get(route('revista.envios'))->assertOk()->getContent();

        $this->assertStringContainsString('no envía avisos automáticos', $html);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Docente;
use App\Models\Setting;
use App\Support\CienciaPolitica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The programme is "Derecho y Ciencia Política" (singular). The plural
 * "Ciencias Políticas" was wrong everywhere: in the views, in the seeded
 * settings and in content already stored in production.
 */
class CienciaPoliticaEnSingularTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_plural_becomes_singular_keeping_the_case(): void
    {
        $this->assertSame('Derecho y Ciencia Política', CienciaPolitica::singular('Derecho y Ciencias Políticas'));
        $this->assertSame('FACULTAD DE DERECHO Y CIENCIA POLÍTICA', CienciaPolitica::singular('FACULTAD DE DERECHO Y CIENCIAS POLÍTICAS'));
        $this->assertSame('derecho y ciencia política', CienciaPolitica::singular('derecho y ciencias políticas'));
        $this->assertSame('Derecho y Ciencia Política', CienciaPolitica::singular('Derecho y Ciencias Politicas'));
        $this->assertSame('Derecho y Ciencia política', CienciaPolitica::singular('Derecho y Ciencias políticas'));
        $this->assertSame('Sin cambios', CienciaPolitica::singular('Sin cambios'));
    }

    public function test_the_public_pages_use_the_singular(): void
    {
        foreach (['home', 'docentes'] as $ruta) {
            $html = $this->get(route($ruta))->assertOk()->getContent();
            $this->assertStringContainsString('Derecho y Ciencia Política', $html);
            $this->assertDoesNotMatchRegularExpression('/ciencias\s+pol[ií]ticas/iu', $html, $ruta);
        }
    }

    public function test_stored_content_is_corrected_on_deploy(): void
    {
        Setting::query()->updateOrCreate(['clave' => 'footer_marca'], ['valor' => 'Derecho y Ciencias Políticas']);
        $docente = Docente::query()->create([
            'name' => 'Ana Prueba', 'slug' => 'ana-prueba', 'categoria' => 'Docente auxiliar',
            'dedicacion' => 'Tiempo completo', 'resena' => 'Docente de Derecho y Ciencias Políticas.',
            'documento_fuente' => 'Fuente.', 'estado_editorial' => 'published',
            'area' => 'DERECHO Y CIENCIAS POLÍTICAS', 'grado' => 'Doctora en Derecho y Ciencias Políticas',
            'grados_academicos' => ['Maestra en Derecho y Ciencias Políticas', 'Abogada'],
        ]);

        (require database_path('migrations/2026_12_10_120000_ciencia_politica_en_singular.php'))->up();

        $this->assertSame('Derecho y Ciencia Política', Setting::query()->where('clave', 'footer_marca')->value('valor'));
        $docente->refresh();
        $this->assertSame('DERECHO Y CIENCIA POLÍTICA', $docente->area);
        $this->assertSame('Doctora en Derecho y Ciencia Política', $docente->grado);
        $this->assertSame('Docente de Derecho y Ciencia Política.', $docente->resena);
        $this->assertSame(['Maestra en Derecho y Ciencia Política', 'Abogada'], $docente->grados_academicos);
    }
}

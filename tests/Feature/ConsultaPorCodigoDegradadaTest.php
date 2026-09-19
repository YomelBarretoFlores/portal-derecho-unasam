<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaLineaInvestigacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El código de seguimiento deja de ser la puerta principal, pero no se retira.
 *
 * Con cuentas, el expediente completo —el historial fechado, las observaciones,
 * quién decidió qué— vive en «Mis envíos», detrás de una sesión. La consulta por
 * código se queda en lo que un código suelto debe poder contestar: en qué fase
 * está y desde cuándo.
 *
 * Por qué adelgaza y no desaparece, las dos cosas:
 *
 * - **Adelgaza** porque un código se comparte por correo o por WhatsApp y acaba
 *   en manos de terceros. Quien lo tenga no tiene por qué saber sobre qué
 *   escribe su autor: el título y la línea de investigación dejan de salir ahí.
 * - **No desaparece** porque cubre al coautor que no tiene cuenta y a quien
 *   pierde el acceso a su correo institucional, que en una universidad pasa
 *   —la gente egresa y le cierran el buzón—.
 */
class ConsultaPorCodigoDegradadaTest extends TestCase
{
    use RefreshDatabase;

    private function envio(): RevistaEnvio
    {
        $revista = Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);

        $linea = RevistaLineaInvestigacion::query()->create([
            'revista_id' => $revista->id, 'nombre' => 'Antropología jurídica', 'activa' => true,
        ]);

        return RevistaEnvio::query()->create([
            'revista_id' => $revista->id, 'revista_linea_investigacion_id' => $linea->id,
            'codigo_seguimiento' => 'DYC-ABCDEFGHIJKL',
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => 'revision_pares', 'consentimiento_at' => now(),
        ]);
    }

    private function consultar(RevistaEnvio $envio): string
    {
        $this->post(route('revista.envios.consulta.buscar'), [
            'codigo_seguimiento' => $envio->codigo_seguimiento,
            'email_consulta' => $envio->email_institucional,
        ])->assertRedirect(route('revista.envios.consulta'));

        return $this->get(route('revista.envios.consulta'))->assertOk()->getContent();
    }

    public function test_without_accounts_the_lookup_still_answers_everything(): void
    {
        // Mientras el interruptor esté apagado, esta ventanilla es lo único que
        // hay: no puede adelgazar.
        $html = $this->consultar($this->envio());

        $this->assertStringContainsString('Pluralismo jurídico en Áncash', $html);
        $this->assertStringContainsString('Antropología jurídica', $html);
        $this->assertStringContainsString('Revisión por pares', $html);
    }

    public function test_with_accounts_the_code_no_longer_reveals_what_the_manuscript_is_about(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);

        $html = $this->consultar($this->envio());

        $this->assertStringNotContainsString('Pluralismo jurídico en Áncash', $html,
            'El código sigue revelando el título: quien lo reenvíe está contando sobre qué escribe su autor.');
        $this->assertStringNotContainsString('Antropología jurídica', $html);
    }

    public function test_with_accounts_the_code_still_answers_the_phase_and_the_date(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);

        $html = $this->consultar($this->envio());

        // Degradada, no retirada: el coautor sin cuenta y quien perdió su correo
        // institucional siguen pudiendo saber por dónde va el trabajo.
        $this->assertStringContainsString('Revisión por pares', $html);
        $this->assertStringContainsString('DYC-ABCDEFGHIJKL', $html);
    }

    public function test_with_accounts_the_lookup_invites_you_to_open_one(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);

        $html = $this->consultar($this->envio());

        $this->assertStringContainsString('Crear una cuenta', $html);
        $this->assertStringContainsString(route('revista.autor.registro'), $html);
    }

    public function test_the_internal_note_never_reaches_the_lookup(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);
        $envio = $this->envio();
        $envio->update(['observaciones_internas' => 'El autor insiste por teléfono todos los días.']);

        $html = $this->consultar($envio);

        $this->assertStringNotContainsString('insiste por teléfono', $html);
    }
}

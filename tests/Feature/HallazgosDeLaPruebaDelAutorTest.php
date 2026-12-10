<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\Revista;
use App\Models\RevistaContacto;
use App\Notifications\Autor\RestablecerContrasena;
use App\Notifications\Autor\VerificarCorreo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Findings from the end-to-end author test (2026-12-10).
 *
 * Each test pins one thing a real author ran into: English emails, two
 * different journal addresses, and a submissions page that described a
 * public form the author could not see once accounts were switched on.
 */
class HallazgosDeLaPruebaDelAutorTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'migrations/2026_12_10_130000_corrige_correo_e_introduccion_de_la_revista.php';

    private function autor(): Autor
    {
        return Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184',
        ]);
    }

    private function revista(array $extra = []): Revista
    {
        return Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista-dc@unasam.edu.pe', 'estado_editorial' => 'published',
            ...$extra,
        ]);
    }

    /** Renders the whole email (body, button subcopy and footer) as HTML. */
    private function correo(object $notificacion, Autor $autor): string
    {
        return (string) $notificacion->toMail($autor)->render();
    }

    public function test_the_verification_email_is_in_spanish_from_subject_to_footer(): void
    {
        $autor = $this->autor();
        $mensaje = (new VerificarCorreo)->toMail($autor);
        $html = $this->correo(new VerificarCorreo, $autor);

        $this->assertSame('Confirma tu correo en la revista', $mensaje->subject);
        $this->assertStringContainsString('Confirmar mi correo', $html);
        $this->assertStringContainsString('copia y pega esta dirección', $html);
        $this->assertStringContainsString('Todos los derechos reservados', $html);

        foreach (['Verify', 'Hello!', 'Regards', 'trouble clicking', 'All rights reserved'] as $ingles) {
            $this->assertStringNotContainsString($ingles, $html);
        }
    }

    public function test_the_password_reset_email_is_in_spanish_from_subject_to_footer(): void
    {
        $autor = $this->autor();
        $mensaje = (new RestablecerContrasena('token-de-prueba'))->toMail($autor);
        $html = $this->correo(new RestablecerContrasena('token-de-prueba'), $autor);

        $this->assertSame('Elige una contraseña nueva', $mensaje->subject);
        $this->assertStringContainsString('Elegir una contraseña nueva', $html);
        $this->assertStringContainsString('caduca en', $html);
        $this->assertStringContainsString(route('revista.autor.restablecer', ['token' => 'token-de-prueba', 'email' => $autor->email]), html_entity_decode($html));

        foreach (['Reset', 'Hello!', 'Regards', 'trouble clicking', 'All rights reserved'] as $ingles) {
            $this->assertStringNotContainsString($ingles, $html);
        }
    }

    public function test_the_migration_leaves_one_journal_address_revistadc(): void
    {
        $revista = $this->revista();
        $principal = RevistaContacto::query()->create([
            'revista_id' => $revista->id, 'nombre' => 'Revista Derecho y Cultura', 'cargo' => 'Correo editorial',
            'email' => 'revistaDC@unasam.edu.pe', 'tipo' => 'correo', 'orden' => 3, 'visible' => true,
        ]);
        $alterno = RevistaContacto::query()->create([
            'revista_id' => $revista->id, 'nombre' => 'Revista Derecho y Cultura (correo alternativo)',
            'cargo' => 'Correo editorial recibido', 'email' => 'revista-dc@unasam.edu.pe', 'tipo' => 'correo',
            'orden' => 4, 'visible' => true,
        ]);
        $persona = RevistaContacto::query()->create([
            'revista_id' => $revista->id, 'nombre' => 'Editora', 'email' => 'KCASTROM@UNASAM.EDU.PE',
            'tipo' => 'persona', 'orden' => 1, 'visible' => true,
        ]);

        (require database_path(self::MIGRACION))->up();
        (require database_path(self::MIGRACION))->up(); // idempotent

        $this->assertSame('revistadc@unasam.edu.pe', $revista->refresh()->contacto_email);
        $this->assertSame('revistadc@unasam.edu.pe', $principal->refresh()->email);
        $this->assertTrue($principal->visible);
        // The wrong address is hidden, not deleted: the panel keeps the record.
        $this->assertFalse($alterno->refresh()->visible);
        $this->assertSame('KCASTROM@UNASAM.EDU.PE', $persona->refresh()->email);
    }

    public function test_the_migration_rewrites_only_the_seeded_introduction(): void
    {
        $semilla = $this->revista([
            'introduccion_envios' => '<p>Los manuscritos se reciben mediante el formulario público. El equipo editorial verifica la documentación y responde por correo institucional.</p>',
        ]);

        (require database_path(self::MIGRACION))->up();

        $this->assertStringNotContainsString('formulario público', (string) $semilla->refresh()->introduccion_envios);
        $this->assertStringContainsString('a través de este portal', (string) $semilla->introduccion_envios);

        // A text the editorial team wrote by hand is theirs: left untouched.
        $propio = '<p>Recibimos manuscritos todo el año mediante el formulario público.</p>';
        $semilla->forceFill(['introduccion_envios' => $propio])->save();
        (require database_path(self::MIGRACION))->up();
        $this->assertSame($propio, $semilla->refresh()->introduccion_envios);
    }
}

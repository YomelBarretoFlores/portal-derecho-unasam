<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\ContentAudit;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Los tres fallos de seguridad que encontró la auditoría, fijados para siempre.
 *
 * Los tres tenían la misma forma: el código hacía algo que *parecía* lo
 * correcto —rotaba el identificador de sesión, rotaba el token de recuerdo,
 * comparaba correos— y no lo era. Ninguna prueba los cogió porque todas
 * comprobaban el resultado visible, que era el esperado.
 */
class SeguridadDeLaCuentaDeAutorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);

        config(['autores.enabled' => true, 'mail.default' => 'smtp']);
    }

    private function autor(array $extra = []): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184', ...$extra,
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    private function entrar(string $email = 'ana.ramirez@unasam.edu.pe'): void
    {
        $this->post(route('revista.autor.acceso.entrar'), [
            'email' => $email, 'password' => 'Manuscrito2026clave',
        ]);
    }

    /**
     * El fallo: `regenerate()` cambia el identificador pero NO borra el
     * registro anterior —su parámetro «destroy» vale false por defecto—. La
     * fila vieja seguía en el almacén con la sesión iniciada, así que quien
     * hubiera copiado la cookie antes de que el autor pulsara «Cerrar sesión»
     * seguía dentro hasta que caducara. En una sala de cómputo compartida eso
     * no es el caso raro: es el normal.
     *
     * Se comprueba leyendo el código y no mandando peticiones, y no es pereza:
     * el cliente de pruebas de Laravel no arrastra la sesión de una petición a
     * la siguiente —cada llamada arranca una sesión nueva—, así que la
     * secuencia «entro, salgo, vuelvo con la cookie de antes» no se puede
     * montar. Lo que sí se puede impedir es que alguien deshaga el arreglo
     * volviendo a la llamada que parecía correcta y no lo era.
     */
    public function test_logging_out_destroys_the_session_record_instead_of_only_rotating_it(): void
    {
        foreach ([
            'AccesoController' => 'destroy',
            'PerfilController' => 'contrasena',
        ] as $controlador => $metodo) {
            $cuerpo = $this->cuerpoDelMetodo($controlador, $metodo);

            $this->assertStringContainsString('migrate(true)', $cuerpo,
                "{$controlador}::{$metodo}() debe destruir el registro de sesión con migrate(true).");

            /*
             * Ojo con la excepción: en el ACCESO, regenerate() sí es lo
             * correcto —rota el identificador con el que llegó el visitante,
             * contra la fijación de sesión— y ahí no hay nada que destruir
             * porque esa sesión todavía no tenía a nadie dentro. El defecto
             * era usarlo al SALIR, que es donde sí hay una sesión iniciada que
             * se queda viva. Por eso se mira el método, no el fichero.
             */
            $this->assertStringNotContainsString('regenerate()', $cuerpo,
                "{$controlador}::{$metodo}() volvió a usar regenerate(), que deja viva la sesión "
                .'anterior: quien hubiera copiado la cookie seguiría dentro.');
        }
    }

    /**
     * El cuerpo de un método, sin comentarios, para poder afirmar cosas de él.
     *
     * Se quitan los comentarios porque el de este mismo método explica por qué
     * no se usa regenerate(): sin limpiarlos, la explicación del arreglo haría
     * fallar la comprobación del arreglo.
     */
    private function cuerpoDelMetodo(string $controlador, string $metodo): string
    {
        $codigo = (string) file_get_contents(app_path("Http/Controllers/Revista/Autor/{$controlador}.php"));
        $desde = strpos($codigo, "public function {$metodo}(");

        $this->assertNotFalse($desde, "No existe {$controlador}::{$metodo}().");

        $siguiente = strpos($codigo, "\n    public function ", $desde + 10);
        $cuerpo = substr($codigo, $desde, $siguiente === false ? null : $siguiente - $desde);

        return (string) preg_replace(['#/\*.*?\*/#s', '#//[^\n]*#'], '', $cuerpo);
    }

    /**
     * Cambiar la contraseña tiene que echar a todo el mundo, incluido a uno
     * mismo. Antes solo rotaba el identificador de la sesión en curso.
     */
    public function test_changing_the_password_closes_the_session(): void
    {
        $autor = $this->autor();

        $this->actingAs($autor, 'autor')
            ->post(route('revista.autor.perfil.contrasena'), [
                'password_actual' => 'Manuscrito2026clave',
                'password' => 'OtraClaveLarga2026',
                'password_confirmation' => 'OtraClaveLarga2026',
            ])->assertRedirect(route('revista.autor.acceso'));

        $this->assertFalse(Auth::guard('autor')->check(),
            'Tras cambiar la contraseña la sesión sigue abierta.');
    }

    /**
     * Lo que echa a las DEMÁS sesiones es el middleware «auth.session»: guarda
     * el hash de la contraseña en la sesión y lo compara en cada petición.
     *
     * Se comprueba el cableado y no dos navegadores simulados a propósito: dos
     * sesiones simultáneas no se pueden montar en una prueba HTTP de Laravel, y
     * lo que de verdad se quiere impedir es que alguien quite este middleware
     * creyendo que sobra. Sin él, la víctima de un robo de sesión restablece su
     * contraseña y el intruso se queda dentro.
     */
    public function test_the_author_routes_are_protected_by_session_authentication(): void
    {
        $middleware = collect(Route::getRoutes()->getRoutesByName())
            ->filter(fn ($r, string $nombre): bool => $nombre === 'revista.autor.mis-envios')
            ->flatMap(fn ($r): array => $r->gatherMiddleware())
            ->all();

        $this->assertContains('auth:autor', $middleware);
        $this->assertContains('auth.session', $middleware,
            'Sin «auth.session», cambiar o restablecer la contraseña no cierra las demás sesiones.');

        // Y en ese orden: «auth.session» se apoya en el guard por defecto, que
        // es «auth:autor» quien lo fija.
        $this->assertLessThan(
            array_search('auth.session', $middleware, true),
            array_search('auth:autor', $middleware, true),
            'Si «auth.session» corre antes que «auth:autor», mira al guard equivocado.',
        );
    }

    /**
     * PostgreSQL distingue mayúsculas al comparar cadenas. Sin normalizar,
     * «Ana@…» y «ana@…» eran dos cuentas: el índice único no chocaba, se creaba
     * una segunda cuenta para la misma persona, y el aviso que impide averiguar
     * quién tiene cuenta se saltaba.
     */
    public function test_two_emails_that_differ_only_in_case_are_the_same_account(): void
    {
        // El registro avisa por correo al dueño legítimo de la dirección; aquí
        // interesa la cuenta, no el mensaje.
        Notification::fake();
        $this->autor();

        $this->post(route('revista.autor.registro.crear'), [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ANA.Ramirez@UNASAM.edu.pe',
            'password' => 'Manuscrito2026clave', 'password_confirmation' => 'Manuscrito2026clave',
            'documento_identidad' => '45781236', 'afiliacion' => 'UNASAM',
            'ciudad' => 'Huaraz', 'pais' => 'Perú', 'whatsapp' => '+51950061184',
            'consentimiento' => '1',
        ])->assertRedirect(route('revista.autor.registro.hecho'));

        $this->assertSame(1, Autor::query()->count(),
            'Se creó una segunda cuenta para la misma persona por una mayúscula.');
    }

    public function test_the_email_is_stored_in_lowercase(): void
    {
        $autor = $this->autor(['email' => 'Ana.RAMIREZ@Unasam.edu.pe']);

        $this->assertSame('ana.ramirez@unasam.edu.pe', $autor->refresh()->email);
    }

    public function test_logging_in_ignores_the_case_of_the_email(): void
    {
        $this->autor();

        $this->entrar('ANA.RAMIREZ@unasam.edu.pe');

        $this->assertTrue(Auth::guard('autor')->check(),
            'Quien se registró en minúsculas no puede entrar si teclea una mayúscula.');
    }

    /**
     * La auditoría nunca puede atribuirle a un editor lo que hizo un autor.
     *
     * «content_audits.user_id» apunta con clave foránea a «users». El middleware
     * auth:autor cambia el guard por defecto, así que un auth()->id() a secas
     * devuelve el id del AUTOR: en cuanto un autor sube una corrección, el
     * INSERT intentaría meter un id de «autores» en una columna que exige
     * «users». O revienta con error de clave foránea —un 500 en una acción
     * legítima— o, si por casualidad ese id existe en «users», escribe una
     * entrada falsa a nombre de un editor real. Lo segundo es peor.
     *
     * Existe un editor con el mismo id que la autora precisamente para que la
     * atribución falsa sea posible si alguien «simplifica» auth('web') a auth().
     */
    public function test_an_author_action_is_never_attributed_to_an_editor(): void
    {
        config(['submissions.disk' => 'local']);
        Storage::fake('local');

        $autor = $this->autor();
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);

        $envio = new RevistaEnvio([
            'revista_id' => Revista::query()->first()->id,
            'codigo_seguimiento' => 'DYC-ABCDEFGHIJKL',
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'T', 'resumen' => 'R.',
            'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => 'observado', 'consentimiento_at' => now(),
        ]);
        $envio->autor_id = $autor->id;
        $envio->save();

        $this->actingAs($autor, 'autor')
            ->post(route('revista.autor.envio.correccion', $envio->codigo_seguimiento), [
                'manuscrito_corregido' => UploadedFile::fake()->create('v2.docx'),
            ])->assertRedirect();

        $auditorias = ContentAudit::query()
            ->where('auditable_type', RevistaEnvio::class)->get();

        $this->assertNotEmpty($auditorias, 'La corrección del autor no dejó ninguna entrada de auditoría.');

        foreach ($auditorias as $auditoria) {
            $this->assertNull($auditoria->user_id,
                'La auditoría atribuyó a un usuario del panel una acción que hizo el autor.');
            $this->assertNotSame($editor->id, $auditoria->user_id);
        }
    }

    public function test_changing_the_password_is_rate_limited(): void
    {
        $autor = $this->autor();

        // Cada intento hace un Hash::check y una consulta de red contra la lista
        // de contraseñas filtradas: sin tope, una sesión legítima basta para
        // tener al servidor ocupado.
        for ($intento = 0; $intento < 6; $intento++) {
            $this->actingAs($autor, 'autor')->post(route('revista.autor.perfil.contrasena'), [
                'password_actual' => 'estaNoEsLaActual'.$intento,
                'password' => 'OtraClaveLarga2026',
                'password_confirmation' => 'OtraClaveLarga2026',
            ]);
        }

        $this->actingAs($autor, 'autor')->post(route('revista.autor.perfil.contrasena'), [
            'password_actual' => 'Manuscrito2026clave',
            'password' => 'OtraClaveLarga2026',
            'password_confirmation' => 'OtraClaveLarga2026',
        ])->assertSessionHasErrors();

        $this->assertTrue(
            DB::table('autores')->where('id', $autor->id)->exists()
            && Auth::guard('autor')->attempt(['email' => $autor->email, 'password' => 'Manuscrito2026clave']),
            'El límite no frenó: la contraseña llegó a cambiarse.',
        );
    }
}

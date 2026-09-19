<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Las dos identidades del portal no se tocan. Nunca.
 *
 * El portal tiene dos poblaciones que inician sesión: el equipo editorial, que
 * entra a /admin y ve los DNI y los teléfonos de todo el mundo, y los autores,
 * que solo ven lo suyo. Podrían haber compartido la tabla «users» —es lo que
 * hace casi todo el mundo— y separarlas por un campo de rol. Se decidió que no:
 * con un rol, lo único que aparta a un desconocido del panel es un «if», y un
 * «if» se cambia sin querer. Con un guard y una tabla propios no hay nada que
 * cambiar, porque no hay nada que confundir.
 *
 * Esa decisión no se sostiene sola: sin estas pruebas es una intención, no una
 * garantía. Aquí se comprueba que sigue siendo cierta, incluida la vía menos
 * evidente —los tokens de recuperación de contraseña—, que es por donde se
 * habría colado si la tabla fuera compartida.
 */
class SeparacionDeIdentidadesTest extends TestCase
{
    use RefreshDatabase;

    private function autor(array $extra = []): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
            'documento_identidad' => '45781236',
            'afiliacion' => 'Universidad Nacional Santiago Antúnez de Mayolo',
            'ciudad' => 'Huaraz',
            'pais' => 'Perú',
            'whatsapp' => '+51950061184',
            ...$extra,
        ]);

        /*
         * La confirmación se marca aparte, no en el create().
         *
         * «email_verified_at» NO está en el $fillable del modelo, y es
         * deliberado: si lo estuviera, bastaría con añadir ese campo a la
         * petición de registro para darse por confirmado sin recibir el correo.
         * Pasarlo en el array se ignora en silencio —así que estos autores
         * nacían sin confirmar sin que se notara—; markEmailAsVerified() es el
         * camino real, el mismo que usa el enlace del correo.
         */
        if (! array_key_exists('email_verified_at', $extra)) {
            $autor->markEmailAsVerified();
        }

        return $autor;
    }

    public function test_an_author_session_cannot_reach_the_admin_panel(): void
    {
        $autor = $this->autor();

        $respuesta = $this->actingAs($autor, 'autor')->get('/admin');

        // Ni 200 ni el panel: para /admin un autor es, sencillamente, nadie.
        $this->assertNotSame(200, $respuesta->getStatusCode(),
            'Una sesión de autor ha llegado al panel administrativo.');
    }

    public function test_an_author_cannot_log_into_the_panel_guard(): void
    {
        $this->autor();

        $entra = Auth::guard('web')->attempt([
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
        ]);

        $this->assertFalse($entra, 'Las credenciales de un autor han servido en el guard del panel.');
    }

    public function test_an_editor_cannot_log_into_the_author_guard(): void
    {
        User::factory()->create([
            'email' => 'editor@unasam.edu.pe',
            'password' => 'PanelEditorial2026',
            'role' => User::ROLE_EDITOR,
        ]);

        $entra = Auth::guard('autor')->attempt([
            'email' => 'editor@unasam.edu.pe',
            'password' => 'PanelEditorial2026',
        ]);

        $this->assertFalse($entra, 'Las credenciales de un editor han servido en el guard de autores.');
    }

    /**
     * El motivo de que «autor_password_reset_tokens» sea una tabla aparte.
     *
     * El repositorio de tokens de Laravel busca la fila SOLO por correo y no la
     * ata al proveedor que la emitió. Si las dos identidades compartieran tabla
     * y una persona tuviera cuenta en ambas con la misma dirección —un docente
     * que además publica, que es el caso normal aquí—, pedir la recuperación
     * por un lado borraría el token del otro, y el token emitido para el autor
     * valdría para restablecer la contraseña del editor.
     */
    public function test_reset_tokens_of_the_two_identities_never_share_a_row(): void
    {
        $correo = 'docente.que.publica@unasam.edu.pe';

        $editor = User::factory()->create(['email' => $correo, 'role' => User::ROLE_EDITOR]);
        $autora = $this->autor(['email' => $correo]);

        // Se emiten los tokens directamente contra el repositorio de cada
        // broker. sendResetLink() no sirve aquí: el del panel construye el
        // correo con route('password.reset'), que este proyecto no define
        // porque /admin no tiene recuperación de contraseña. Lo que se está
        // comprobando es dónde ATERRIZA el token, no cómo se envía.
        Password::broker('users')->getRepository()->create($editor);
        Password::broker('autores')->getRepository()->create($autora);

        // Cada uno en su tabla, y los dos vivos a la vez.
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', $correo)->count());
        $this->assertSame(1, DB::table('autor_password_reset_tokens')->where('email', $correo)->count());

        $delPanel = DB::table('password_reset_tokens')->where('email', $correo)->value('token');
        $delAutor = DB::table('autor_password_reset_tokens')->where('email', $correo)->value('token');

        $this->assertNotSame($delPanel, $delAutor,
            'Las dos identidades comparten el mismo token de recuperación.');
    }

    public function test_a_guest_on_an_author_page_is_sent_to_the_author_login(): void
    {
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);

        $this->get(route('revista.autor.perfil'))
            ->assertRedirect(route('revista.autor.acceso'));
    }

    public function test_a_guest_on_a_panel_page_is_still_sent_to_the_panel_login(): void
    {
        // La otra mitad del desvío: arreglar el de los autores no debe llevarse
        // por delante el del panel ni el de los enlaces de previsualización.
        $this->get('/admin')->assertRedirectContains('/admin/login');
    }
}

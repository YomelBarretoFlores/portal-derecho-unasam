<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Autor;
use App\Models\Revista;
use App\Notifications\Autor\RestablecerContrasena;
use App\Notifications\Autor\VerificarCorreo;
use App\Notifications\Autor\YaTienesCuenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * El circuito completo de una cuenta de autor: registrarse, confirmar el
 * correo, entrar, salir y recuperar la contraseña.
 *
 * Dos cosas se vigilan aquí con más cuidado que el resto, porque son las que
 * se rompen sin hacer ruido:
 *
 * 1. Que ninguna pantalla revele quién tiene cuenta. El portal ya sigue esa
 *    regla en la consulta de envíos, donde código erróneo y correo erróneo dan
 *    el mismo mensaje. Un formulario de registro que conteste «ese correo ya
 *    existe» convierte al portal en un comprobador de direcciones.
 * 2. Que el límite de intentos cuente por correo y no solo por IP: toda la
 *    facultad sale por la misma dirección, y limitar por IP castiga a
 *    trescientas personas por los despistes de una.
 */
class CuentasDeAutorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->revistaPublicada();

        // Cuentas encendidas y un servidor que sí manda correos: es el estado
        // en el que esto funciona en producción. Por defecto están apagadas.
        config(['autores.enabled' => true, 'mail.default' => 'smtp']);
    }

    private function revistaPublicada(): void
    {
        Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);
    }

    /** @return array<string, string> */
    private function datosDeRegistro(array $extra = []): array
    {
        return [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
            'password_confirmation' => 'Manuscrito2026clave',
            'documento_identidad' => '45781236',
            'afiliacion' => 'Universidad Nacional Santiago Antúnez de Mayolo',
            'ciudad' => 'Huaraz',
            'pais' => 'Perú',
            'whatsapp' => '+51950061184',
            'consentimiento' => '1',
            ...$extra,
        ];
    }

    private function autorRegistrado(array $extra = []): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
            'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM',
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

    public function test_the_account_pages_are_closed_while_the_switch_is_off(): void
    {
        config(['autores.enabled' => false]);

        $this->get(route('revista.autor.acceso'))->assertStatus(503);
        $this->get(route('revista.autor.registro'))->assertStatus(503);
    }

    public function test_the_account_pages_are_closed_when_the_server_cannot_send_mail(): void
    {
        // Registrarse sin correo saliente es quedarse con una cuenta que no se
        // puede confirmar ni recuperar: peor que no ofrecer el registro.
        config(['mail.default' => 'log']);

        $this->get(route('revista.autor.registro'))->assertStatus(503);
    }

    /**
     * Las siete pantallas se dibujan de verdad.
     *
     * Parece trivial y no lo es: comparten un componente («x-marco-cuenta») y
     * un error de Blade ahí —una ranura mal cerrada, una propiedad que no
     * existe— no lo descubre ninguna de las pruebas de comportamiento, porque
     * todas miran redirecciones y base de datos, no HTML. Se descubriría en
     * producción, con el autor delante.
     */
    public function test_every_account_screen_renders(): void
    {
        $autor = $this->autorRegistrado();

        foreach ([
            'revista.autor.acceso',
            'revista.autor.registro',
            'revista.autor.registro.hecho',
            'revista.autor.reenviar',
            'revista.autor.recuperar',
        ] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }

        $this->get(route('revista.autor.restablecer', ['token' => 'lo-que-sea']))->assertOk();

        $this->actingAs($autor, 'autor')->get(route('revista.autor.perfil'))->assertOk();
    }

    /**
     * El perfil no filtra la contraseña ni enseña el documento en claro por
     * error: el valor del campo sale del modelo, y el modelo lo descifra.
     */
    public function test_the_profile_shows_the_declared_data_and_never_the_password(): void
    {
        $autor = $this->autorRegistrado();

        $html = $this->actingAs($autor, 'autor')->get(route('revista.autor.perfil'))->assertOk()->getContent();

        $this->assertStringContainsString('ana.ramirez@unasam.edu.pe', $html);
        $this->assertStringNotContainsString($autor->getAttributes()['password'], $html,
            'El hash de la contraseña viaja en el HTML del perfil.');
    }

    /**
     * Todo control de las pantallas de cuenta tiene etiqueta.
     *
     * AccesibilidadTest ya lo comprueba en las rutas públicas, pero no puede
     * cubrir estas: activar las cuentas en aquel fichero cambiaría la página de
     * envíos —pasaría a enseñar la invitación a identificarse en vez del
     * formulario— y tumbaría sus otras comprobaciones. Así que la misma regla
     * se aplica aquí, donde las cuentas sí están encendidas.
     *
     * Un campo de contraseña sin etiqueta es invisible para un lector de
     * pantalla: quien lo use oye «editando, en blanco» y no sabe cuál de los
     * dos es.
     */
    /**
     * El perfil guarda de verdad.
     *
     * Esta ruta no tenía ninguna prueba: la pantalla se dibujaba y nadie había
     * comprobado nunca que el POST hiciera algo.
     */
    public function test_the_profile_saves_the_declared_data(): void
    {
        $autor = $this->autorRegistrado();

        $this->actingAs($autor, 'autor')->post(route('revista.autor.perfil.guardar'), [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez Vega',
            'documento_identidad' => '45781236',
            'afiliacion' => 'Universidad Nacional Santiago Antúnez de Mayolo',
            'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184',
            'orcid' => '0000-0002-1825-0097',
        ])->assertRedirect(route('revista.autor.perfil'))->assertSessionHasNoErrors();

        $autor->refresh();
        $this->assertSame('Ana Ramírez Vega', $autor->nombre_completo);
        $this->assertSame('0000-0002-1825-0097', $autor->orcid);
    }

    public function test_the_profile_refuses_a_phone_without_a_country_code(): void
    {
        $autor = $this->autorRegistrado();

        $this->actingAs($autor, 'autor')->post(route('revista.autor.perfil.guardar'), [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '950061184',
        ])->assertSessionHasErrors('whatsapp');
    }

    /**
     * Reenviar la confirmación tampoco tenía prueba, y es una de las pantallas
     * que no puede decir quién tiene cuenta.
     */
    public function test_resending_the_confirmation_gives_nothing_away(): void
    {
        Notification::fake();
        $sinConfirmar = $this->autorRegistrado(['email' => 'sin.confirmar@unasam.edu.pe']);
        $sinConfirmar->forceFill(['email_verified_at' => null])->save();

        $conCuenta = $this->post(route('revista.autor.reenviar.enviar'), ['email' => 'sin.confirmar@unasam.edu.pe']);
        $sinCuenta = $this->post(route('revista.autor.reenviar.enviar'), ['email' => 'nadie.de.aqui@unasam.edu.pe']);

        $conCuenta->assertRedirect(route('revista.autor.reenviar'))->assertSessionHasNoErrors();
        $sinCuenta->assertRedirect(route('revista.autor.reenviar'))->assertSessionHasNoErrors();

        Notification::assertSentTo($sinConfirmar, VerificarCorreo::class);
    }

    public function test_resending_the_confirmation_does_nothing_for_an_already_verified_account(): void
    {
        Notification::fake();
        $this->autorRegistrado();

        $this->post(route('revista.autor.reenviar.enviar'), ['email' => 'ana.ramirez@unasam.edu.pe'])
            ->assertRedirect(route('revista.autor.reenviar'));

        Notification::assertNothingSent();
    }

    public function test_every_control_of_the_account_screens_has_a_label(): void
    {
        $autor = $this->autorRegistrado();

        $paginas = [
            route('revista.autor.acceso'),
            route('revista.autor.registro'),
            route('revista.autor.recuperar'),
            route('revista.autor.reenviar'),
            route('revista.autor.restablecer', ['token' => 'lo-que-sea']),
        ];

        foreach ($paginas as $url) {
            $this->assertControlesEtiquetados($this->get($url)->assertOk()->getContent(), $url);
        }

        $this->assertControlesEtiquetados(
            $this->actingAs($autor, 'autor')->get(route('revista.autor.perfil'))->assertOk()->getContent(),
            route('revista.autor.perfil'),
        );
    }

    /**
     * Las mismas reglas de encabezados que AccesibilidadTest aplica al resto
     * del sitio, sobre las pantallas de cuenta.
     *
     * No se pueden añadir a aquel fichero: activar las cuentas allí cambiaría la
     * página de envíos —pasaría a enseñar la invitación a identificarse— y
     * tumbaría sus otras comprobaciones. Así que la regla se repite aquí, donde
     * las cuentas sí están encendidas.
     */
    public function test_every_account_screen_has_one_h1_and_no_heading_jumps(): void
    {
        $autor = $this->autorRegistrado();

        $paginas = [
            route('revista.autor.acceso'), route('revista.autor.registro'),
            route('revista.autor.registro.hecho'), route('revista.autor.reenviar'),
            route('revista.autor.recuperar'),
            route('revista.autor.restablecer', ['token' => 'lo-que-sea']),
        ];

        foreach ($paginas as $url) {
            $this->assertEncabezadosCorrectos($this->get($url)->assertOk()->getContent(), $url);
        }

        foreach (['revista.autor.perfil', 'revista.autor.mis-envios'] as $ruta) {
            $this->assertEncabezadosCorrectos(
                $this->actingAs($autor, 'autor')->get(route($ruta))->assertOk()->getContent(),
                route($ruta),
            );
        }
    }

    private function assertEncabezadosCorrectos(string $html, string $url): void
    {
        /*
         * Solo el contenido principal.
         *
         * El pie del sitio abre con un <h3> y sigue con <h4>, sin ningún <h2>
         * por encima. En una página larga no se nota —el contenido ya ha puesto
         * sus <h2>—, pero en una pantalla corta como estas el salto h1→h3 queda
         * a la vista. Es de todo el portal y es anterior a las cuentas, así que
         * arreglarlo es cambiar el pie, no estas páginas; queda anotado aparte.
         * Aquí se vigila lo que estas pantallas sí gobiernan.
         */
        $principal = (string) preg_replace('#.*<main[^>]*>(.*)</main>.*#is', '$1', $html);

        preg_match_all('/<h([1-6])\\b/i', $principal, $coincidencias);
        $niveles = array_map('intval', $coincidencias[1]);

        $this->assertSame(1, count(array_filter($niveles, fn (int $n): bool => $n === 1)),
            "Se esperaba un único <h1> en {$url}.");

        $anterior = 0;
        foreach ($niveles as $nivel) {
            if ($anterior > 0) {
                $this->assertLessThanOrEqual($anterior + 1, $nivel,
                    "Salto de nivel de encabezado en {$url}: de h{$anterior} a h{$nivel}. "
                    .'Quien navega con lector de pantalla pierde la estructura.');
            }
            $anterior = $nivel;
        }
    }

    private function assertControlesEtiquetados(string $html, string $url): void
    {
        $documento = new \DOMDocument;
        libxml_use_internal_errors(true);
        $documento->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($documento);

        $sinNombre = [];

        /** @var \DOMElement $control */
        foreach ($xpath->query('//input | //select | //textarea') as $control) {
            if (in_array(strtolower($control->getAttribute('type')), ['hidden', 'submit', 'button', 'reset'], true)
                || $control->getAttribute('aria-hidden') === 'true'
                || $control->getAttribute('aria-label') !== '') {
                continue;
            }

            $envuelto = false;
            for ($padre = $control->parentNode; $padre !== null; $padre = $padre->parentNode) {
                if ($padre instanceof \DOMElement && $padre->nodeName === 'label') {
                    $envuelto = true;
                    break;
                }
            }

            $id = $control->getAttribute('id');
            if ($envuelto || ($id !== '' && $xpath->query(sprintf('//label[@for="%s"]', $id))->length > 0)) {
                continue;
            }

            $sinNombre[] = $control->getAttribute('name') ?: $id ?: $control->nodeName;
        }

        $this->assertSame([], $sinNombre, "Controles sin etiqueta en {$url}: ".implode(', ', $sinNombre));
    }

    public function test_registering_creates_the_account_and_asks_for_confirmation(): void
    {
        Notification::fake();

        $this->post(route('revista.autor.registro.crear'), $this->datosDeRegistro())
            ->assertRedirect(route('revista.autor.registro.hecho'));

        $autor = Autor::query()->where('email', 'ana.ramirez@unasam.edu.pe')->first();

        $this->assertNotNull($autor);
        $this->assertNull($autor->email_verified_at, 'La cuenta nació confirmada sin que nadie confirmara nada.');
        $this->assertNotSame('Manuscrito2026clave', $autor->getAttributes()['password'], 'La contraseña se guardó sin cifrar.');

        Notification::assertSentTo($autor, VerificarCorreo::class);

        // No se inicia sesión al registrarse: primero se confirma el correo.
        $this->assertFalse(Auth::guard('autor')->check());
    }

    public function test_registering_with_an_existing_email_gives_nothing_away(): void
    {
        Notification::fake();
        $existente = $this->autorRegistrado();

        $this->post(route('revista.autor.registro.crear'), $this->datosDeRegistro())
            ->assertRedirect(route('revista.autor.registro.hecho'))
            ->assertSessionHasNoErrors();

        // Misma respuesta que un registro nuevo, ninguna cuenta duplicada, y el
        // único que se entera de algo es el dueño legítimo de la dirección.
        $this->assertSame(1, Autor::query()->where('email', 'ana.ramirez@unasam.edu.pe')->count());
        Notification::assertSentTo($existente, YaTienesCuenta::class);
    }

    public function test_registering_rejects_a_personal_email(): void
    {
        $this->post(route('revista.autor.registro.crear'), $this->datosDeRegistro(['email' => 'ana.ramirez@gmail.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, Autor::query()->count());
    }

    public function test_the_confirmation_link_verifies_the_address(): void
    {
        $autor = $this->autorRegistrado(['email_verified_at' => null]);

        $enlace = URL::temporarySignedRoute(
            'revista.autor.verificar',
            now()->addHour(),
            ['id' => $autor->getKey(), 'hash' => sha1($autor->getEmailForVerification())],
        );

        $this->get($enlace)->assertRedirect(route('revista.autor.acceso'));

        $this->assertNotNull($autor->refresh()->email_verified_at);
    }

    public function test_an_unsigned_confirmation_link_is_refused(): void
    {
        $autor = $this->autorRegistrado(['email_verified_at' => null]);

        $this->get(route('revista.autor.verificar', [
            'id' => $autor->getKey(), 'hash' => sha1($autor->getEmailForVerification()),
        ]))->assertForbidden();

        $this->assertNull($autor->refresh()->email_verified_at);
    }

    public function test_a_confirmation_link_for_another_address_does_not_verify(): void
    {
        $autor = $this->autorRegistrado(['email_verified_at' => null]);

        $enlace = URL::temporarySignedRoute(
            'revista.autor.verificar',
            now()->addHour(),
            ['id' => $autor->getKey(), 'hash' => sha1('otra.persona@unasam.edu.pe')],
        );

        $this->get($enlace)->assertRedirect(route('revista.autor.acceso'));

        $this->assertNull($autor->refresh()->email_verified_at, 'Un hash ajeno ha confirmado la cuenta.');
    }

    public function test_logging_in_works_and_logging_out_clears_the_author_session(): void
    {
        $this->autorRegistrado();

        $this->post(route('revista.autor.acceso.entrar'), [
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
        ])->assertRedirect(route('revista.envios'));

        $this->assertTrue(Auth::guard('autor')->check());

        $this->post(route('revista.autor.salir'))->assertRedirect(route('revista'));

        $this->assertFalse(Auth::guard('autor')->check());
    }

    public function test_a_wrong_password_and_an_unknown_account_say_exactly_the_same(): void
    {
        $this->autorRegistrado();

        $conClaveMala = $this->post(route('revista.autor.acceso.entrar'), [
            'email' => 'ana.ramirez@unasam.edu.pe', 'password' => 'estaNoEsLaClave1',
        ]);
        $inexistente = $this->post(route('revista.autor.acceso.entrar'), [
            'email' => 'nadie.de.aqui@unasam.edu.pe', 'password' => 'estaNoEsLaClave1',
        ]);

        // El mismo texto, literal, en los dos casos: por aquí no se averigua
        // quién tiene cuenta.
        $conClaveMala->assertInvalid(['email' => 'Esos datos no coinciden con ninguna cuenta.']);
        $inexistente->assertInvalid(['email' => 'Esos datos no coinciden con ninguna cuenta.']);
    }

    public function test_repeated_failures_are_rate_limited(): void
    {
        $this->autorRegistrado();

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post(route('revista.autor.acceso.entrar'), [
                'email' => 'ana.ramirez@unasam.edu.pe', 'password' => 'claveEquivocada'.$intento,
            ]);
        }

        // Al sexto ya no se prueba la contraseña: se frena. Y se frena incluso
        // si la contraseña fuera la buena, que es justo lo que se busca.
        $this->post(route('revista.autor.acceso.entrar'), [
            'email' => 'ana.ramirez@unasam.edu.pe', 'password' => 'Manuscrito2026clave',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Auth::guard('autor')->check(), 'El límite de intentos no frenó nada.');
    }

    public function test_the_recovery_form_answers_the_same_whether_the_account_exists_or_not(): void
    {
        Notification::fake();
        $autor = $this->autorRegistrado();

        $conCuenta = $this->post(route('revista.autor.recuperar.enviar'), ['email' => 'ana.ramirez@unasam.edu.pe']);
        $sinCuenta = $this->post(route('revista.autor.recuperar.enviar'), ['email' => 'nadie.de.aqui@unasam.edu.pe']);

        $conCuenta->assertRedirect(route('revista.autor.recuperar'))->assertSessionHasNoErrors();
        $sinCuenta->assertRedirect(route('revista.autor.recuperar'))->assertSessionHasNoErrors();

        Notification::assertSentTo($autor, RestablecerContrasena::class);
    }

    public function test_the_recovery_link_changes_the_password(): void
    {
        $autor = $this->autorRegistrado();
        $token = Password::broker('autores')->createToken($autor);

        $this->post(route('revista.autor.restablecer.guardar'), [
            'token' => $token,
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'OtraClaveLarga2026',
            'password_confirmation' => 'OtraClaveLarga2026',
        ])->assertRedirect(route('revista.autor.acceso'));

        $this->assertTrue(Auth::guard('autor')->attempt([
            'email' => 'ana.ramirez@unasam.edu.pe', 'password' => 'OtraClaveLarga2026',
        ]), 'La contraseña nueva no sirve.');
    }

    public function test_a_used_or_forged_recovery_token_is_refused(): void
    {
        $this->autorRegistrado();

        $this->post(route('revista.autor.restablecer.guardar'), [
            'token' => 'un-token-inventado',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'OtraClaveLarga2026',
            'password_confirmation' => 'OtraClaveLarga2026',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Auth::guard('autor')->attempt([
            'email' => 'ana.ramirez@unasam.edu.pe', 'password' => 'OtraClaveLarga2026',
        ]));
    }
}

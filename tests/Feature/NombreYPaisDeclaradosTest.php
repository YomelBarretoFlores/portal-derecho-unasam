<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Models\Autor;
use App\Models\Revista;
use App\Support\Paises;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * El nombre va partido en dos y el país sale de una lista.
 *
 * Las dos cosas se copiaron del formulario de registro de la LLALLIQ —la
 * revista de la propia UNASAM, sobre OJS—, y no por imitarlo: ahí tienen razón
 * de fondo. Una revista cita, y citar exige saber dónde acaba el nombre y
 * dónde empiezan los apellidos. Y la procedencia de los autores es un dato que
 * las revistas cuentan y publican, lo que sobre texto libre no se puede hacer:
 * en los datos del comité ya convivían países en español y en inglés.
 *
 * Lo que se vigila aquí es sobre todo que la separación no deje agujeros: que
 * los dos campos se exijan, que se guarden separados, que se copien separados
 * al envío, y que reunirlos para dirigirse a una persona siga funcionando
 * incluso en las filas anteriores a la separación, donde no hay apellidos.
 */
class NombreYPaisDeclaradosTest extends TestCase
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
            'contacto_email' => 'revista@unasam.edu.pe',
            'estado_editorial' => EditorialStatus::Published->value,
        ]);

        config(['autores.enabled' => true, 'mail.default' => 'smtp']);
        Notification::fake();
    }

    /** @return array<string, string> */
    private function registro(array $extra = []): array
    {
        return [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez Cruz',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave',
            'password_confirmation' => 'Manuscrito2026clave',
            'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184', 'consentimiento' => '1',
            ...$extra,
        ];
    }

    private function autora(array $extra = []): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez Cruz',
            'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184', ...$extra,
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    public function test_registering_stores_the_name_and_the_surnames_apart(): void
    {
        $this->post(route('revista.autor.registro.crear'), $this->registro())
            ->assertRedirect(route('revista.autor.registro.hecho'));

        $autor = Autor::query()->firstOrFail();

        $this->assertSame('Ana', $autor->nombres);
        $this->assertSame('Ramírez Cruz', $autor->apellidos);
        $this->assertSame('Ana Ramírez Cruz', $autor->nombre_completo);
    }

    public function test_the_surnames_are_required(): void
    {
        $datos = $this->registro();
        unset($datos['apellidos']);

        $this->post(route('revista.autor.registro.crear'), $datos)
            ->assertSessionHasErrors('apellidos');

        $this->assertSame(0, Autor::query()->count());
    }

    /**
     * Las cuentas creadas antes de la separación no tienen apellidos, y a esas
     * personas hay que poder escribirles igual. Si el accesor concatenara sin
     * más, el correo empezaría «Estimado/a Ana :» con un espacio delante de los
     * dos puntos.
     */
    public function test_an_account_without_surnames_still_has_a_usable_full_name(): void
    {
        $autor = $this->autora(['apellidos' => null]);

        $this->assertSame('Ana', $autor->nombre_completo);
    }

    public function test_a_country_outside_the_list_is_rejected(): void
    {
        $this->post(route('revista.autor.registro.crear'), $this->registro(['pais' => 'Wakanda']))
            ->assertSessionHasErrors('pais');

        // Ni con el nombre bien escrito pero con mayúsculas de más: lo que
        // llega tiene que ser exactamente una de las opciones de la lista.
        $this->post(route('revista.autor.registro.crear'), $this->registro(['pais' => 'PERÚ']))
            ->assertSessionHasErrors('pais');

        $this->assertSame(0, Autor::query()->count());
    }

    /**
     * El desplegable es lo que impide que el país se escriba mal, así que la
     * pantalla tiene que dibujarlo de verdad —y con Perú a mano, porque es el
     * que va a elegir casi todo el mundo.
     */
    public function test_the_registration_form_offers_the_countries_as_a_list(): void
    {
        $html = $this->get(route('revista.autor.registro'))->assertOk()->getContent();

        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('name="pais"', $html);
        $this->assertStringContainsString('<option value="Perú"', $html);
        $this->assertStringContainsString('<option value="España"', $html);

        // Perú antes que cualquier otro país de la lista.
        $this->assertLessThan(
            strpos($html, '<option value="Afganistán"'),
            strpos($html, '<option value="Perú"'),
        );
    }

    /**
     * Un perfil guardado antes de existir la lista puede tener un país que no
     * esté en ella. Si la regla fuera «in:LISTA» a secas, esa persona no podría
     * guardar ni siquiera un cambio de teléfono: el formulario se convertiría
     * en un callejón sin salida.
     */
    public function test_a_profile_with_an_old_country_can_still_be_saved(): void
    {
        $autor = $this->autora(['pais' => 'Wakanda']);

        $this->actingAs($autor, 'autor')->post(route('revista.autor.perfil.guardar'), [
            'nombres' => 'Ana', 'apellidos' => 'Ramírez Cruz',
            'documento_identidad' => '45781236', 'afiliacion' => 'UNASAM',
            'ciudad' => 'Huaraz', 'pais' => 'Wakanda',
            'whatsapp' => '+51999000111',
        ])->assertRedirect(route('revista.autor.perfil'))->assertSessionHasNoErrors();

        $this->assertSame('+51999000111', $autor->refresh()->whatsapp);

        // Y la pantalla se lo ofrece como opción, o no podría ni volver a verlo.
        $this->assertStringContainsString(
            '<option value="Wakanda"',
            $this->actingAs($autor, 'autor')->get(route('revista.autor.perfil'))->getContent(),
        );
    }

    public function test_the_catalogue_brings_what_was_written_by_hand_to_one_spelling(): void
    {
        $this->assertSame('Perú', Paises::normaliza('PERU'));
        $this->assertSame('Perú', Paises::normaliza('  peru  '));
        $this->assertSame('España', Paises::normaliza('Spain'));
        $this->assertSame('Estados Unidos', Paises::normaliza('United States'));
        $this->assertSame('Países Bajos', Paises::normaliza('Netherlands'));

        // Lo que no reconoce lo deja como está: inventar un país porque se
        // parece a otro sería peor que no tocarlo.
        $this->assertSame('Wakanda', Paises::normaliza('Wakanda'));
        $this->assertNull(Paises::normaliza('   '));
    }
}

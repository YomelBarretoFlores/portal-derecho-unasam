<?php

namespace Tests\Feature;

use App\Filament\Resources\Autores\Pages\ListAutores;
use App\Filament\Resources\RevistaEnvios\Pages\ListRevistaEnvios;
use App\Filament\Resources\RevistaEnvioVersiones\Pages\ListRevistaEnvioVersiones;
use App\Filament\Resources\RevistaMiembros\Pages\EditRevistaMiembro;
use App\Models\Autor;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioVersion;
use App\Models\RevistaMiembro;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Buscar y ordenar por el nombre del autor en el panel.
 *
 * Toda la suite comprobaba que las columnas EXISTEN y que se ven. Ninguna
 * prueba había tecleado nunca en un buscador ni pulsado una cabecera para
 * ordenar, y eso dejó pasar el fallo más ruidoso posible: al partir el nombre
 * en dos columnas, la búsqueda de las columnas de relación se escribió con el
 * prefijo de la relación («autor.nombres»), que Filament interpreta como una
 * ruta JSON y acaba compilando contra una columna inexistente. El resultado
 * era un error 500 en cada pulsación del buscador de envíos.
 *
 * Por eso estas pruebas no miran el HTML: ejecutan la consulta. Una columna
 * mal declarada no se nota hasta que el paginador corre.
 */
class BuscarYOrdenarEnElPanelTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    private function revista(): Revista
    {
        return Revista::query()->first() ?? Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);
    }

    private function autor(string $nombres, string $apellidos, string $email): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => $nombres, 'apellidos' => $apellidos, 'email' => $email,
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184',
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    private function envio(string $nombres, ?string $apellidos, ?Autor $autor = null): RevistaEnvio
    {
        $envio = new RevistaEnvio([
            'revista_id' => $this->revista()->id,
            'codigo_seguimiento' => 'DYC-'.strtoupper(substr(md5((string) mt_rand()), 0, 12)),
            'nombres' => $nombres, 'apellidos' => $apellidos,
            'documento_identidad' => '45781236', 'afiliacion' => 'UNASAM',
            'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'quien.sea@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => 'recibido', 'consentimiento_at' => now(),
        ]);
        $envio->autor_id = $autor?->getKey();
        $envio->save();

        return $envio;
    }

    /**
     * Lo que el editor teclea de verdad: unas veces el nombre, otras el
     * apellido, y muchas veces los dos seguidos. El tercer caso es el que
     * demuestra que partir la columna no rompió la búsqueda: Filament separa
     * la consulta por palabras y exige que cada una case con alguna columna.
     */
    public function test_the_submissions_list_can_be_searched_by_name_by_surname_and_by_both(): void
    {
        $this->editor();
        $ana = $this->envio('Ana', 'Ramírez Cruz');
        $otro = $this->envio('Julio', 'Mendoza Vega');

        foreach (['Ana', 'Ramírez', 'Ana Ramírez', 'ramírez cruz'] as $busqueda) {
            Livewire::test(ListRevistaEnvios::class)
                ->searchTable($busqueda)
                ->assertCanSeeTableRecords([$ana])
                ->assertCanNotSeeTableRecords([$otro]);
        }
    }

    /**
     * La columna de la CUENTA es de relación, y es donde estaba el fallo: sus
     * columnas de búsqueda van relativas a la relación, sin prefijo. Escrito
     * con prefijo, la consulta ni siquiera llega a ejecutarse.
     */
    public function test_the_submissions_list_can_be_searched_by_the_account_behind_it(): void
    {
        $this->editor();
        $autora = $this->autor('Ana', 'Ramírez Cruz', 'ana.ramirez@unasam.edu.pe');
        $suyo = $this->envio('Ana', 'Ramírez Cruz', $autora);
        $ajeno = $this->envio('Julio', 'Mendoza Vega');

        Livewire::test(ListRevistaEnvios::class)
            ->searchTable('Ramírez')
            ->assertCanSeeTableRecords([$suyo])
            ->assertCanNotSeeTableRecords([$ajeno]);
    }

    public function test_the_submissions_list_sorts_by_surname(): void
    {
        $this->editor();
        $mendoza = $this->envio('Julio', 'Mendoza Vega');
        $ramirez = $this->envio('Ana', 'Ramírez Cruz');

        Livewire::test(ListRevistaEnvios::class)
            ->sortTable('nombre_completo')
            ->assertCanSeeTableRecords([$mendoza, $ramirez], inOrder: true)
            ->sortTable('nombre_completo', 'desc')
            ->assertCanSeeTableRecords([$ramirez, $mendoza], inOrder: true);
    }

    /**
     * Quien no tiene apellidos se ordena por su nombre de pila, no se amontona
     * en un extremo de la lista. Y no debe depender del motor: PostgreSQL pone
     * los nulos al final y SQLite al principio.
     */
    public function test_someone_with_a_single_name_sorts_where_you_would_look_for_them(): void
    {
        $this->editor();
        $anaya = $this->envio('Ana', 'Anaya Cruz');
        $bruno = $this->envio('Bruno', null);
        $cortez = $this->envio('Carla', 'Cortez Díaz');

        Livewire::test(ListRevistaEnvios::class)
            ->sortTable('nombre_completo')
            ->assertCanSeeTableRecords([$anaya, $bruno, $cortez], inOrder: true);
    }

    public function test_the_versions_list_can_be_searched_by_the_author_of_the_submission(): void
    {
        $this->editor();
        $suyo = $this->envio('Ana', 'Ramírez Cruz');
        $ajeno = $this->envio('Julio', 'Mendoza Vega');

        $version = RevistaEnvioVersion::query()->create([
            'revista_envio_id' => $suyo->id, 'numero' => 2,
            'archivo_path' => 'v2.docx', 'nota_autor' => 'Corrección.', 'recibida_at' => now(),
        ]);
        $otraVersion = RevistaEnvioVersion::query()->create([
            'revista_envio_id' => $ajeno->id, 'numero' => 2,
            'archivo_path' => 'v2b.docx', 'nota_autor' => 'Corrección.', 'recibida_at' => now(),
        ]);

        Livewire::test(ListRevistaEnvioVersiones::class)
            ->searchTable('Ramírez')
            ->assertCanSeeTableRecords([$version])
            ->assertCanNotSeeTableRecords([$otraVersion]);
    }

    /**
     * Un miembro del comité con un país anterior al catálogo tiene que poder
     * seguir editándose.
     *
     * Es el modo de fallo silencioso del desplegable: si Filament no encuentra
     * etiqueta para el valor guardado, genera una regla «in:» vacía y el
     * formulario deja de poder guardarse —aunque lo único que se quisiera
     * tocar fuera el correo—. Y en los datos reales del comité había países
     * escritos en inglés.
     */
    public function test_a_committee_member_with_a_country_from_before_the_catalogue_can_still_be_edited(): void
    {
        $this->editor();

        $miembro = RevistaMiembro::query()->create([
            'revista_id' => $this->revista()->id, 'grupo' => 'comite_editorial',
            'nombre' => 'Dra. Carmen Salas', 'afiliacion' => 'Universidad de Wakanda',
            'pais' => 'Wakanda', 'activo' => true,
        ]);

        Livewire::test(EditRevistaMiembro::class, ['record' => $miembro->getRouteKey()])
            ->assertOk()
            ->assertFormSet(['pais' => 'Wakanda'])
            ->fillForm(['email' => 'carmen.salas@unasam.edu.pe'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Wakanda', $miembro->refresh()->pais);
        $this->assertSame('carmen.salas@unasam.edu.pe', $miembro->email);
    }

    /** Y lo que se escriba mal desde fuera del panel se endereza al guardar. */
    public function test_a_country_written_by_hand_is_stored_with_the_catalogue_spelling(): void
    {
        $miembro = RevistaMiembro::query()->create([
            'revista_id' => $this->revista()->id, 'grupo' => 'consejo_cientifico',
            'nombre' => 'Dr. John Doe', 'pais' => 'United Kingdom', 'activo' => true,
        ]);

        $this->assertSame('Reino Unido', $miembro->refresh()->pais);
    }

    /** La lista de cuentas se ordena por apellido, que es como se busca a alguien. */
    public function test_the_authors_list_sorts_by_surname(): void
    {
        $this->editor();
        $mendoza = $this->autor('Julio', 'Mendoza Vega', 'julio.mendoza@unasam.edu.pe');
        $ramirez = $this->autor('Ana', 'Ramírez Cruz', 'ana.ramirez@unasam.edu.pe');

        Livewire::test(ListAutores::class)
            ->sortTable('nombre_completo')
            ->assertCanSeeTableRecords([$mendoza, $ramirez], inOrder: true);
    }
}

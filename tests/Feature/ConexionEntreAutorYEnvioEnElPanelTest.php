<?php

namespace Tests\Feature;

use App\Filament\Resources\Autores\Pages\ViewAutor;
use App\Filament\Resources\Autores\RelationManagers\EnviosRelationManager;
use App\Filament\Resources\RevistaEnvios\Pages\EditRevistaEnvio;
use App\Filament\Resources\RevistaEnvios\Pages\ListRevistaEnvios;
use App\Models\Autor;
use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * La cuenta y el manuscrito tienen que verse el uno al otro DESDE EL PANEL.
 *
 * El dato existía —«revista_envios.autor_id» se guardaba y la relación estaba
 * en los dos modelos— y no aparecía en ninguna pantalla: un editor no podía
 * responder «¿quién mandó esto?» ni «¿qué ha mandado esta persona?».
 *
 * Los tres tests que vigilan la administrabilidad no lo cogieron porque
 * comprueban que cada modelo tenga recurso y política, no que sus columnas se
 * vean. Este mira lo que de verdad importa: que el dato llegue a los ojos de
 * quien administra.
 */
class ConexionEntreAutorYEnvioEnElPanelTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $usuario = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($usuario);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        return $usuario;
    }

    private function autor(): Autor
    {
        $autor = Autor::query()->create([
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'email' => 'ana.ramirez@unasam.edu.pe',
            'password' => 'Manuscrito2026clave', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'whatsapp' => '+51950061184',
        ]);
        $autor->markEmailAsVerified();

        return $autor;
    }

    private function envio(?Autor $autor): RevistaEnvio
    {
        $revista = Revista::query()->first() ?? Revista::query()->create([
            'nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura',
            'presentacion' => '<p>P.</p>', 'unidad_responsable' => 'Unidad de Investigación',
            'resolucion_numero' => '063-2026', 'resolucion_fecha' => '2026-07-06',
            'resolucion_resumen' => 'Creación aprobada.', 'periodicidad' => 'Semestral',
            'contacto_email' => 'revista@unasam.edu.pe', 'estado_editorial' => 'published',
        ]);

        $envio = new RevistaEnvio([
            'revista_id' => $revista->id,
            'codigo_seguimiento' => 'DYC-'.strtoupper(substr(md5((string) mt_rand()), 0, 12)),
            'nombres' => 'Ana', 'apellidos' => 'Ramírez', 'documento_identidad' => '45781236',
            'afiliacion' => 'UNASAM', 'ciudad' => 'Huaraz', 'pais' => 'Perú',
            'email_institucional' => 'ana.ramirez@unasam.edu.pe', 'whatsapp' => '+51950061184',
            'tipo_contribucion' => 'ensayo', 'titulo' => 'Pluralismo jurídico en Áncash',
            'resumen' => 'Resumen.', 'manuscrito_path' => 'a.docx', 'carta_path' => 'b.docx',
            'declaracion_path' => 'c.docx', 'constancia_estilo_path' => 'd.pdf',
            'estado' => 'recibido', 'consentimiento_at' => now(),
        ]);
        $envio->autor_id = $autor?->getKey();
        $envio->save();

        return $envio;
    }

    public function test_the_submissions_list_says_which_account_sent_each_manuscript(): void
    {
        $this->editor();
        $this->envio($this->autor());

        Livewire::test(ListRevistaEnvios::class)
            ->assertOk()
            ->assertTableColumnExists('autor.nombre_completo')
            ->assertSee('Ana Ramírez');
    }

    public function test_the_submission_screen_shows_the_account_email(): void
    {
        $this->editor();
        $envio = $this->envio($this->autor());

        Livewire::test(EditRevistaEnvio::class, ['record' => $envio->getRouteKey()])
            ->assertOk()
            ->assertFormSet(['autor.email' => 'ana.ramirez@unasam.edu.pe']);
    }

    /**
     * Un envío anterior a las cuentas no puede quedarse en blanco: el editor
     * tiene que poder distinguir «no tiene cuenta» de «no se ha cargado».
     */
    public function test_a_submission_without_an_account_says_so(): void
    {
        $this->editor();
        $this->envio(null);

        Livewire::test(ListRevistaEnvios::class)
            ->assertOk()
            ->assertSee('Sin cuenta');
    }

    public function test_the_author_screen_lists_what_they_have_sent(): void
    {
        $this->editor();
        $autor = $this->autor();
        $envio = $this->envio($autor);

        Livewire::test(EnviosRelationManager::class, [
            'ownerRecord' => $autor,
            'pageClass' => ViewAutor::class,
        ])->assertOk()
            ->assertCanSeeTableRecords([$envio])
            ->assertSee($envio->codigo_seguimiento);
    }
}

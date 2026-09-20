<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El código de la migración, ejercitado de verdad.
 *
 * Una migración se prueba sola en el sentido de que corre en cada test… contra
 * una base vacía. El `up()` de esta añade dos columnas y después recorre las
 * filas para partir los nombres y enderezar los países, y ese recorrido no se
 * ejecutaba jamás: sin filas no hay nada que recorrer. Las afirmaciones sobre
 * cómo parte «María del Carmen Ramírez Cruz» estaban comprobadas a mano, y eso
 * dejó pasar dos defectos —que un segundo pase volvía a partir lo ya partido, y
 * que deshacer podía desbordar la columna—.
 *
 * Aquí se siembra al estilo antiguo, con el nombre entero en «nombres» y el
 * país escrito a mano, y se llaman los dos métodos privados por reflexión. No
 * es elegante; es que no hay otra forma de ejercitar el interior de una
 * migración, y el interior es justo lo que no estaba probado.
 */
class LaMigracionQueParteLosNombresTest extends TestCase
{
    use RefreshDatabase;

    private object $migracion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migracion = require database_path(
            'migrations/2026_09_19_120000_separa_apellidos_y_normaliza_paises.php',
        );
    }

    private function invocar(string $metodo, string $tabla): void
    {
        $m = (new \ReflectionClass($this->migracion))->getMethod($metodo);
        $m->setAccessible(true);
        $m->invoke($this->migracion, $tabla);
    }

    /** Siembra una cuenta como si la hubiera escrito el portal de antes. */
    private function cuentaAntigua(string $nombreEntero, string $pais, string $email): int
    {
        return DB::table('autores')->insertGetId([
            'nombres' => $nombreEntero, 'apellidos' => null, 'email' => $email,
            'password' => 'x', 'documento_identidad' => 'x', 'afiliacion' => 'UNASAM',
            'ciudad' => 'Huaraz', 'pais' => $pais, 'whatsapp' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @return object{nombres: string, apellidos: ?string, pais: string} */
    private function fila(int $id): object
    {
        return DB::table('autores')->where('id', $id)->select('nombres', 'apellidos', 'pais')->first();
    }

    public function test_it_splits_names_by_the_spanish_convention(): void
    {
        $cuatro = $this->cuentaAntigua('María del Carmen Ramírez Cruz', 'Perú', 'a@unasam.edu.pe');
        $tres = $this->cuentaAntigua('Ana Ramírez Cruz', 'Perú', 'b@unasam.edu.pe');
        $dos = $this->cuentaAntigua('Ana Ramírez', 'Perú', 'c@unasam.edu.pe');

        $this->invocar('parteLosNombres', 'autores');

        $this->assertSame('María del Carmen', $this->fila($cuatro)->nombres);
        $this->assertSame('Ramírez Cruz', $this->fila($cuatro)->apellidos);
        $this->assertSame('Ana', $this->fila($tres)->nombres);
        $this->assertSame('Ramírez Cruz', $this->fila($tres)->apellidos);
        $this->assertSame('Ana', $this->fila($dos)->nombres);
        $this->assertSame('Ramírez', $this->fila($dos)->apellidos);
    }

    /**
     * Un nombre de una sola palabra se queda sin apellidos, no se inventa uno.
     * Es lo que obliga a que la columna sea nullable y a que revalidar una
     * cuenta ya guardada no los exija.
     */
    public function test_a_single_word_name_is_left_alone(): void
    {
        $id = $this->cuentaAntigua('Suharto', 'Indonesia', 'd@unasam.edu.pe');

        $this->invocar('parteLosNombres', 'autores');

        $this->assertSame('Suharto', $this->fila($id)->nombres);
        $this->assertNull($this->fila($id)->apellidos);
    }

    /**
     * El defecto que importa: pasar dos veces no puede destrozar un nombre.
     *
     * Sin el filtro de «apellidos nulo», el segundo pase vería tres palabras en
     * «María del Carmen» y produciría «María» + «del Carmen». Irreversible.
     */
    public function test_running_it_twice_does_not_split_the_name_again(): void
    {
        $id = $this->cuentaAntigua('María del Carmen Ramírez Cruz', 'Perú', 'e@unasam.edu.pe');

        $this->invocar('parteLosNombres', 'autores');
        $this->invocar('parteLosNombres', 'autores');

        $this->assertSame('María del Carmen', $this->fila($id)->nombres);
        $this->assertSame('Ramírez Cruz', $this->fila($id)->apellidos);
    }

    public function test_it_straightens_the_countries_that_were_typed_by_hand(): void
    {
        $eeuu = $this->cuentaAntigua('John Doe', 'USA', 'f@unasam.edu.pe');
        $uk = $this->cuentaAntigua('Jane Roe', 'United Kingdom', 'g@unasam.edu.pe');
        $mayusculas = $this->cuentaAntigua('Ana Ramírez', 'PERU', 'h@unasam.edu.pe');
        $desconocido = $this->cuentaAntigua('Otra Persona', 'Wakanda', 'i@unasam.edu.pe');

        $this->invocar('normalizaLosPaises', 'autores');

        $this->assertSame('Estados Unidos', $this->fila($eeuu)->pais);
        $this->assertSame('Reino Unido', $this->fila($uk)->pais);
        $this->assertSame('Perú', $this->fila($mayusculas)->pais);
        // Lo que no reconoce lo deja como estaba, en vez de inventárselo.
        $this->assertSame('Wakanda', $this->fila($desconocido)->pais);
    }

    /**
     * Deshacer devuelve el nombre entero a su columna. Si no lo hiciera, un
     * rollback borraría los apellidos de todo el mundo.
     */
    public function test_rolling_back_puts_the_whole_name_together_again(): void
    {
        $id = $this->cuentaAntigua('María del Carmen Ramírez Cruz', 'Perú', 'j@unasam.edu.pe');
        $this->invocar('parteLosNombres', 'autores');

        $this->migracion->down();

        $this->assertSame(
            'María del Carmen Ramírez Cruz',
            DB::table('autores')->where('id', $id)->value('nombres'),
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Revista;
use App\Models\RevistaMiembro;
use Database\Seeders\ContenidoInstitucionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cinco personas del comité salían dos veces en la página pública.
 *
 * El sembrador empareja a los miembros por su nombre, así que corregir una
 * tilde no corrige la fila: crea otra. Nadie lo vio en la suite porque ninguna
 * prueba sembraba dos veces con una grafía distinta, y porque la banda de
 * cifras del comité —«37 Miembros»— era verdad sobre las filas y mentira sobre
 * las personas.
 *
 * Aquí se siembra la situación tal como ocurrió: una fila antigua, curada por
 * los editores, y otra recién creada con el nombre bien escrito. Y se comprueba
 * de paso que el sembrador escribe el país, que no escribía: una instalación
 * nueva anunciaba «0 Países» en esa misma banda.
 */
class ElComiteNoSaleDuplicadoTest extends TestCase
{
    use RefreshDatabase;

    private object $migracion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migracion = require database_path(
            'migrations/2026_10_10_120000_fusiona_los_miembros_duplicados_del_comite.php',
        );
    }

    /** La fila que los editores curaron: con país, con grado y con su orden. */
    private function curada(int $revistaId, array $extra = []): int
    {
        return $this->inserta($revistaId, $extra + [
            'nombre' => 'Víctor William Rojas Lujan',
            'grado' => 'Dr.',
            'afiliacion' => 'Universidad Nacional de Tumbes',
            'pais' => 'Perú',
            'orden' => 160,
        ]);
    }

    /** La que creó la segunda siembra: nombre corregido y nada más. */
    private function duplicada(int $revistaId, array $extra = []): int
    {
        return $this->inserta($revistaId, $extra + [
            'nombre' => 'Víctor William Rojas Luján',
            'grado' => 'Dr.',
            'afiliacion' => 'Universidad Nacional de Tumbes, Perú',
            'pais' => null,
            'orden' => 16,
        ]);
    }

    private function inserta(int $revistaId, array $fila): int
    {
        // El orden importa: con «+» ganan las claves de la izquierda, así
        // que lo que llega en $fila tiene que ir delante o se descarta en
        // silencio. Pasó: una prueba sembró el duplicado con el nombre ya
        // corregido y se quedó verde sin ejercitar nada.
        return DB::table('revista_miembros')->insertGetId($fila + [
            'revista_id' => $revistaId,
            'grupo' => 'consejo_cientifico',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function revista(): Revista
    {
        return Revista::query()->create(['nombre' => 'Derecho y Cultura', 'nombre_corto' => 'Derecho y Cultura']);
    }

    public function test_fusiona_la_fila_curada_con_la_duplicada(): void
    {
        $revista = $this->revista();
        $curada = $this->curada($revista->id);
        $duplicada = $this->duplicada($revista->id);

        $this->migracion->up();

        $this->assertDatabaseMissing('revista_miembros', ['id' => $duplicada]);

        $quedan = DB::table('revista_miembros')->get();
        $this->assertCount(1, $quedan, 'Debe quedar una sola fila por persona.');

        $fila = $quedan->first();
        $this->assertSame($curada, (int) $fila->id, 'Sobrevive la fila curada, no la duplicada.');
        $this->assertSame('Víctor William Rojas Luján', $fila->nombre, 'Con la grafía corregida.');
        $this->assertSame('Perú', $fila->pais, 'Y conserva el país, que la duplicada no tenía.');
        $this->assertSame('Universidad Nacional de Tumbes', $fila->afiliacion, 'Y la afiliación sin el país dentro.');
        $this->assertSame(160, (int) $fila->orden, 'Y el orden que los editores fijaron a mano.');
    }

    public function test_hereda_del_duplicado_lo_que_a_la_fila_curada_le_falta(): void
    {
        // Si alguien editó la fila duplicada en el panel —le puso el ORCID—,
        // ese dato no puede irse al borrarla.
        $revista = $this->revista();
        $curada = $this->curada($revista->id, ['orcid' => null, 'email' => null]);
        $this->duplicada($revista->id, ['orcid' => '0000-0002-1825-0097', 'email' => 'vrojas@untumbes.edu.pe']);

        $this->migracion->up();

        $fila = DB::table('revista_miembros')->find($curada);
        $this->assertSame('0000-0002-1825-0097', $fila->orcid);
        $this->assertSame('vrojas@untumbes.edu.pe', $fila->email);
    }

    public function test_renombra_cuando_no_hay_duplicado(): void
    {
        // Una base donde la segunda siembra nunca corrió: no hay nada que
        // fusionar, pero la grafía sigue mal y hay que corregirla.
        $revista = $this->revista();
        $curada = $this->curada($revista->id);

        $this->migracion->up();

        $fila = DB::table('revista_miembros')->find($curada);
        $this->assertSame('Víctor William Rojas Luján', $fila->nombre);
        $this->assertSame('Perú', $fila->pais);
    }

    public function test_no_toca_una_base_que_solo_tiene_el_nombre_corregido(): void
    {
        // Una instalación nueva: el sembrador ya escribe los nombres bien y la
        // migración no debe tener nada que hacer.
        $revista = $this->revista();
        $sola = $this->duplicada($revista->id, ['pais' => 'Perú', 'afiliacion' => 'Universidad Nacional de Tumbes']);
        $antes = DB::table('revista_miembros')->find($sola);

        $this->migracion->up();

        $this->assertEquals($antes, DB::table('revista_miembros')->find($sola));
        $this->assertSame(1, DB::table('revista_miembros')->count());
    }

    public function test_un_segundo_pase_no_cambia_nada(): void
    {
        $revista = $this->revista();
        $this->curada($revista->id);
        $this->duplicada($revista->id);

        $this->migracion->up();
        $despuesDelPrimero = DB::table('revista_miembros')->get()->toArray();

        $this->migracion->up();

        $this->assertEquals($despuesDelPrimero, DB::table('revista_miembros')->get()->toArray());
    }

    public function test_el_sembrador_escribe_el_pais_de_cada_miembro(): void
    {
        // La banda del comité cuenta los países de los miembros que pinta. Sin
        // esto anunciaba «0 Países» en cualquier instalación nueva.
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);

        $miembros = RevistaMiembro::query()->get();

        $this->assertGreaterThan(0, $miembros->count());
        $this->assertCount(0, $miembros->whereNull('pais'), 'Ningún miembro puede quedarse sin país.');
        $this->assertSame(
            ['Ecuador', 'España', 'Estados Unidos', 'Guatemala', 'Perú', 'Reino Unido'],
            $miembros->pluck('pais')->unique()->sort()->values()->all(),
        );
        $this->assertNotContains(
            true,
            $miembros->map(fn (RevistaMiembro $m): bool => str_contains((string) $m->afiliacion, ', Perú')),
            'El país no puede seguir metido dentro de la afiliación.',
        );
    }

    public function test_sembrar_dos_veces_no_duplica_a_nadie(): void
    {
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);
        $primera = RevistaMiembro::query()->count();

        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);

        $this->assertSame($primera, RevistaMiembro::query()->count());
    }

    public function test_la_pagina_del_comite_no_repite_a_nadie(): void
    {
        $this->artisan('db:seed', ['--class' => ContenidoInstitucionalSeeder::class]);
        $revista = Revista::query()->firstOrFail();

        // Se planta el duplicado tal como lo dejó la segunda siembra.
        $this->duplicada($revista->id, ['nombre' => 'Víctor William Rojas Lujan', 'pais' => 'Perú', 'orden' => 160]);
        $this->assertSame(2, RevistaMiembro::query()->where('nombre', 'like', 'Víctor William Rojas Luj%')->count());

        $this->migracion->up();

        $this->assertSame(1, RevistaMiembro::query()->where('nombre', 'like', 'Víctor William Rojas Luj%')->count());

        $respuesta = $this->get(route('revista.comite-cientifico'));
        $respuesta->assertOk();
        $this->assertSame(
            1,
            substr_count($respuesta->getContent(), 'Víctor William Rojas Luján'),
            'El nombre no puede aparecer dos veces en la página.',
        );
    }
}

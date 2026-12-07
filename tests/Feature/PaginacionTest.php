<?php

namespace Tests\Feature;

use App\Models\Mueble;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaginacionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Carga los datos de ejemplo (InventarioEjemploSeeder) antes de cada prueba.
     */
    protected bool $seed = true;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::factory()->create();
        $this->actingAs($this->usuario);
    }

    /**
     * Revisa que la ruta muestre 20 registros en la primera página y el resto en la segunda.
     */
    private function assertPaginaDeVeinte(string $ruta, string $variable, int $total): void
    {
        $this->get(route($ruta))
            ->assertOk()
            ->assertViewHas($variable, fn (LengthAwarePaginator $pagina) => $pagina->count() === 20 && $pagina->total() === $total)
            ->assertSee('Mostrando')
            ->assertSee('Siguiente');

        $this->get(route($ruta, ['page' => 2]))
            ->assertOk()
            ->assertViewHas($variable, fn (LengthAwarePaginator $pagina) => $pagina->count() === $total - 20);
    }

    public function test_los_listados_muestran_veinte_registros_por_pagina(): void
    {
        $muebles = Mueble::factory(25)->create(['Id_Area' => 1]); // Cada mueble entra solo al inventario.
        Usuario::factory(25)->create();

        foreach ($muebles as $mueble) {
            DB::table('movimientos')->insert([
                'Fech_mov' => '2026-12-01 00:00:00', 'Tipo_mov' => 'traslado', 'Estado_mov' => 'en_curso',
                'Id_Mueble' => $mueble->Id_Mueble, 'Id_Area_Origen' => 1, 'Id_Area_Destino' => 2,
            ]);
            DB::table('resguardo')->insert([
                'Fech_Resguardo' => '2026-12-01', 'Estado_Resguardo' => 'activo', 'Id_Mueble' => $mueble->Id_Mueble,
                'Id_Usuario' => 1, 'Id_Ubi' => 1, 'Id_Usuario_Registro' => $this->usuario->Id_Usuario,
            ]);
            DB::table('ingreso')->insert([
                'Fecha_Ingreso' => '2026-12-01', 'Precio' => 100, 'Cantidad_Ingreso' => 1, 'Estatus' => 'Pendiente',
                'Id_Usuario' => 1, 'Id_Mueble' => $mueble->Id_Mueble,
            ]);
            DB::table('area')->insert(['Nombre_Area' => "Salón {$mueble->Id_Mueble}", 'Estatus' => 'Activo', 'Id_Edificio' => 1]);
        }

        $this->assertPaginaDeVeinte('movimientos.index', 'movimientos', 30);  // 5 de ejemplo + 25.
        $this->assertPaginaDeVeinte('resguardos.index', 'resguardos', 25);    // Solo los que capturó este usuario.
        $this->assertPaginaDeVeinte('areas.index', 'areas', 32);              // 7 de ejemplo + 25.
        $this->assertPaginaDeVeinte('ingresos.index', 'ingresos', 25);
        $this->assertPaginaDeVeinte('inventario.index', 'registros', 31);     // 6 de ejemplo (el 7 está de baja) + 25.
        $this->assertPaginaDeVeinte('muebles.index', 'muebles', 32);          // 7 de ejemplo + 25.
        $this->assertPaginaDeVeinte('personas.index', 'personas', 30);        // 4 de ejemplo + este usuario + 25.
    }

    public function test_la_paginacion_conserva_la_busqueda(): void
    {
        Mueble::factory(25)->create(['Nombre_Mueble' => 'Banca metálica', 'Id_Area' => 1])
            ->each(fn (Mueble $mueble) => DB::table('movimientos')->insert([
                'Fech_mov' => '2026-12-01 00:00:00', 'Tipo_mov' => 'traslado', 'Estado_mov' => 'en_curso',
                'Id_Mueble' => $mueble->Id_Mueble, 'Id_Area_Origen' => 1, 'Id_Area_Destino' => 2,
            ]));

        $this->get(route('movimientos.index', ['buscar' => 'banca']))
            ->assertViewHas('movimientos', fn (LengthAwarePaginator $pagina) => $pagina->total() === 25)
            ->assertSee('buscar=banca&amp;page=2', false);
    }

    public function test_la_busqueda_por_palabras_encuentra_nombre_y_apellido(): void
    {
        // Laura Sánchez tiene a su cargo el resguardo 3 (campana de extracción).
        DB::table('resguardo')->where('Folio_Resguardo', 3)->update(['Id_Usuario_Registro' => $this->usuario->Id_Usuario]);

        $this->get(route('resguardos.index', ['buscar' => 'laura sánchez']))
            ->assertViewHas('resguardos', fn (LengthAwarePaginator $pagina) => $pagina->total() === 1);

        $this->get(route('resguardos.index', ['buscar' => 'RES-2026-0003']))
            ->assertViewHas('resguardos', fn (LengthAwarePaginator $pagina) => $pagina->total() === 1);
    }
}

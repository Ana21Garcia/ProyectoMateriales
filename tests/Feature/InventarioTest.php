<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InventarioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Carga los datos de ejemplo (InventarioEjemploSeeder) antes de cada prueba.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs(Usuario::factory()->administrador()->create());
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosMueble(array $cambios = []): array
    {
        return [
            'codigo_mueble' => 'ITS-MOB-0002', 'nombre_mueble' => 'Silla ergonómica', 'categoria' => 'Mobiliario',
            'id_area' => 2, 'id_usuario' => 4, 'estado_mueble' => 'Bueno', 'piezas' => 12,
            ...$cambios,
        ];
    }

    public function test_el_inventario_se_llena_con_los_muebles_y_sus_resguardos(): void
    {
        // Los muebles 1, 3 y 6 tienen resguardo activo; el 7 está de baja y no entra.
        $this->get(route('inventario.index'))
            ->assertOk()
            ->assertSee(Inventario::formatearFolio(1))
            ->assertSee('Escritorio ejecutivo')
            ->assertSee('RES-2026-0001')
            ->assertSee('María López Hernández')
            ->assertDontSee('Impresora multifuncional');

        $this->assertDatabaseCount('inventario', 6);
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 1, 'Estado_Inven' => 'En resguardo', 'Cantidad_Inven' => 1]);
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Estado_Inven' => 'Disponible']);

        $this->get(route('inventario.index', ['estado' => 'En resguardo']))
            ->assertSee('Escritorio ejecutivo')
            ->assertDontSee('Silla ergonómica');

        $this->get(route('inventario.index', ['buscar' => 'laboratorio']))
            ->assertSee('Campana de extracción')
            ->assertDontSee('Escritorio ejecutivo');
    }

    public function test_el_inventario_es_solo_de_consulta(): void
    {
        foreach (['inventario.personas', 'inventario.create', 'inventario.store', 'inventario.edit', 'inventario.update', 'inventario.destroy'] as $ruta) {
            $this->assertFalse(Route::has($ruta), "La ruta {$ruta} no debería existir.");
        }

        $this->post('/inventario', ['cantidad_inven' => 5])->assertMethodNotAllowed();
        $this->get(route('inventario.index'))->assertDontSee('Agregar producto')->assertDontSee('Editar');
    }

    public function test_cambiar_un_mueble_actualiza_el_inventario(): void
    {
        $this->put(route('muebles.update', 2), $this->datosMueble(['nombre_mueble' => 'Silla reforzada', 'piezas' => 12]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Cantidad_Inven' => 12, 'Estado_Inven' => 'Disponible']);
        $this->get(route('inventario.index'))->assertSee('Silla reforzada');

        $this->put(route('muebles.update', 2), $this->datosMueble(['piezas' => 0]));
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Cantidad_Inven' => 0, 'Estado_Inven' => 'Agotado']);
    }

    public function test_un_resguardo_cambia_el_estado_del_inventario(): void
    {
        $datos = ['id_mueble' => 2, 'id_usuario' => 3, 'id_ubi' => 2, 'fech_resguardo' => '2026-12-01', 'estado_resguardo' => 'activo'];

        $this->post(route('resguardos.store'), $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Estado_Inven' => 'En resguardo']);

        $this->put(route('resguardos.update', 6), [...$datos, 'estado_resguardo' => 'liberado'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Estado_Inven' => 'Disponible']);

        // Si el resguardo pasa a otro mueble, se actualizan los dos.
        $this->put(route('resguardos.update', 6), [...$datos, 'id_mueble' => 4])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 4, 'Estado_Inven' => 'En resguardo']);
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 2, 'Estado_Inven' => 'Disponible']);

        $this->delete(route('resguardos.destroy', 6));
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 4, 'Estado_Inven' => 'Disponible']);
    }

    public function test_un_ingreso_entra_al_inventario_solo_al_aprobarse(): void
    {
        $this->post(route('ingresos.store'), [
            'nombre_mueble' => 'Pizarrón blanco', 'codigo_mueble' => 'ITS-MOB-0200', 'categoria' => 'Mobiliario',
            'id_area' => 5, 'id_usuario' => 3, 'fecha_ingreso' => '2026-12-01',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('inventario', 6);
        $this->assertDatabaseMissing('inventario', ['Id_Mueble' => 8]);

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Aprobado']);

        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 8, 'Cantidad_Inven' => 1, 'Estado_Inven' => 'Disponible']);
        $this->get(route('inventario.index'))->assertSee('Pizarrón blanco');
    }

    public function test_un_ingreso_rechazado_no_entra_al_inventario(): void
    {
        $this->post(route('ingresos.store'), [
            'nombre_mueble' => 'Pizarrón blanco', 'codigo_mueble' => 'ITS-MOB-0200', 'categoria' => 'Mobiliario',
            'id_area' => 5, 'id_usuario' => 3, 'fecha_ingreso' => '2026-12-01',
        ]);
        $this->patch(route('ingresos.estado', 1), ['estado' => 'Rechazado']);

        $this->assertDatabaseMissing('inventario', ['Id_Mueble' => 8]);
    }

    public function test_el_comando_agrega_los_muebles_que_faltan(): void
    {
        Inventario::query()->delete();

        $this->artisan('inventario:sincronizar')->assertSuccessful();

        $this->assertDatabaseCount('inventario', 6);

        // Correrlo otra vez no duplica nada.
        $this->artisan('inventario:sincronizar')->assertSuccessful();
        $this->assertDatabaseCount('inventario', 6);
    }

    public function test_el_inventario_requiere_sesion(): void
    {
        auth()->logout();

        $this->get(route('inventario.index'))->assertRedirect(route('login'));
    }
}

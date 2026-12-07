<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngresoTest extends TestCase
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
        $this->actingAs(Usuario::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return [
            'nombre_mueble' => 'Pizarrón blanco',
            'codigo_mueble' => 'ITS-MOB-0200',
            'categoria' => 'Mobiliario',
            'marca_mueble' => 'Alfra',
            'id_area' => 5,
            'id_usuario' => 3,
            'fecha_ingreso' => '2026-12-01',
            'precio' => '1850.50',
            'procedencia_ingreso' => 'Compra directa',
            'factura_ingreso' => 'A-10234',
            ...$cambios,
        ];
    }

    public function test_las_vistas_de_ingresos_cargan(): void
    {
        $this->get(route('movimientos.index'))->assertSee('href="'.route('ingresos.index').'"', false);

        $this->get(route('ingresos.index'))->assertOk()->assertSee('No hay ingresos');
        $this->get(route('ingresos.create'))->assertOk()->assertSee('Aula B-12')->assertSee('Laura Sánchez');
    }

    public function test_registra_un_ingreso_pendiente_con_su_mueble(): void
    {
        $respuesta = $this->post(route('ingresos.store'), $this->datosValidos());

        $respuesta->assertSessionHasNoErrors()->assertRedirect(route('ingresos.show', 1));

        $this->assertDatabaseHas('mueble', [
            'Codigo_Mueble' => 'ITS-MOB-0200', 'Nombre_Mueble' => 'Pizarrón blanco',
            'Estado_Mueble' => 'En revisión', 'Id_Area' => 5, 'Id_Usuario' => 3,
        ]);
        $this->assertDatabaseHas('ingreso', [
            'Id_Ingreso' => 1, 'Estatus' => 'Pendiente', 'Precio' => 1850.50, 'Id_Usuario' => 3, 'Factura_Ingreso' => 'A-10234',
        ]);

        $this->get(route('ingresos.index'))->assertSee('Pizarrón blanco')->assertSee('Pendiente de aprobación');
        $this->get(route('ingresos.index', ['buscar' => 'A-10234']))->assertSee('Pizarrón blanco');
        $this->get(route('ingresos.index', ['estado' => 'Aprobado']))->assertDontSee('Pizarrón blanco');
        $this->get(route('ingresos.show', 1))->assertOk()->assertSee('ITS-MOB-0200')->assertSee('Aprobar');
    }

    public function test_valida_los_datos_del_ingreso(): void
    {
        $this->post(route('ingresos.store'), [])
            ->assertSessionHasErrors(['nombre_mueble', 'codigo_mueble', 'categoria', 'id_area', 'id_usuario', 'fecha_ingreso']);

        $this->post(route('ingresos.store'), $this->datosValidos([
            'codigo_mueble' => 'ITS-MOB-0001', // Ya existe en los datos de ejemplo.
            'id_area' => 99,
            'precio' => '-5',
            'fecha_ingreso' => now()->addDay()->toDateString(),
        ]))->assertSessionHasErrors(['codigo_mueble', 'id_area', 'precio', 'fecha_ingreso']);

        $this->assertDatabaseCount('ingreso', 0);
    }

    public function test_aprobar_un_ingreso_pasa_el_mueble_al_inventario(): void
    {
        $this->post(route('ingresos.store'), $this->datosValidos());

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Aprobado'])->assertSessionHas('status');

        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Aprobado']);
        $this->assertDatabaseMissing('ingreso', ['Id_Ingreso' => 1, 'FechaVal_Ingreso' => null]);
        $this->assertDatabaseHas('mueble', ['Codigo_Mueble' => 'ITS-MOB-0200', 'Estado_Mueble' => 'Bueno']);

        // Un ingreso revisado ya no se puede cambiar.
        $this->patch(route('ingresos.estado', 1), ['estado' => 'Rechazado'])->assertSessionHas('error');
        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Aprobado']);
        $this->get(route('ingresos.show', 1))->assertDontSee('Rechazar');
    }

    public function test_rechazar_un_ingreso_da_de_baja_el_mueble(): void
    {
        $this->post(route('ingresos.store'), $this->datosValidos());

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Pendiente'])->assertSessionHasErrors('estado');

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Rechazado'])->assertSessionHas('status');

        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Rechazado']);
        $this->assertDatabaseHas('mueble', ['Codigo_Mueble' => 'ITS-MOB-0200', 'Estado_Mueble' => 'Baja']);
    }

    public function test_el_inventario_muestra_los_muebles(): void
    {
        $this->get(route('inventario.muebles'))
            ->assertOk()
            ->assertSee('ITS-MOB-0001')
            ->assertSee('Escritorio ejecutivo')
            ->assertSee('href="'.route('ingresos.create').'"', false);
    }

    public function test_los_ingresos_requieren_sesion(): void
    {
        auth()->logout();

        $this->get(route('ingresos.index'))->assertRedirect(route('login'));
        $this->get(route('personas.index'))->assertRedirect(route('login'));
        $this->get(route('inventario.muebles'))->assertRedirect(route('login'));
    }
}

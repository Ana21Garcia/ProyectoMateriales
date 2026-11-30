<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaTest extends TestCase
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

    public function test_las_vistas_de_areas_cargan(): void
    {
        $this->get(route('movimientos.index'))->assertSee('href="'.route('areas.index').'"', false);

        $this->get(route('areas.index'))
            ->assertOk()
            ->assertSee('Aula B-12')
            ->assertSee('Planta Baja');

        $this->get(route('areas.index', ['buscar' => 'química']))
            ->assertOk()
            ->assertSee('Laboratorio de Química')
            ->assertDontSee('Aula B-12');

        $this->get(route('areas.create'))->assertOk()->assertSee('Edificio B · Planta Baja');
        $this->get(route('areas.edit', 5))->assertOk()->assertSee('Aula B-12');
    }

    public function test_agrega_un_area_y_se_puede_usar_en_un_movimiento(): void
    {
        $this->post(route('areas.store'), [
            'nombre_area' => '  Salón   B9 ',
            'descripcion_area' => 'Salón de clases',
            'id_edificio' => 2,
            'estatus' => 'Activo',
        ])->assertRedirect(route('areas.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('area', ['Id_Area' => 8, 'Nombre_Area' => 'Salón B9', 'Id_Edificio' => 2, 'Estatus' => 'Activo']);

        $this->get(route('movimientos.create'))->assertSee('Salón B9');

        $this->post(route('movimientos.store'), [
            'id_mueble' => 1, 'id_area_destino' => 8, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-30',
        ])->assertSessionHasNoErrors();
    }

    public function test_valida_los_datos_del_area(): void
    {
        $this->post(route('areas.store'), [])
            ->assertSessionHasErrors(['nombre_area', 'id_edificio', 'estatus']);

        // Aula B-12 ya existe en el Edificio B…
        $this->post(route('areas.store'), ['nombre_area' => 'Aula B-12', 'id_edificio' => 2, 'estatus' => 'Activo'])
            ->assertSessionHasErrors(['nombre_area' => 'Ya existe un área con ese nombre en el edificio seleccionado.']);

        // …pero sí puede existir otra con el mismo nombre en otro edificio.
        $this->post(route('areas.store'), ['nombre_area' => 'Aula B-12', 'id_edificio' => 3, 'estatus' => 'Activo'])
            ->assertSessionHasNoErrors();

        $this->post(route('areas.store'), ['nombre_area' => 'Salón B9', 'id_edificio' => 99, 'estatus' => 'Otro'])
            ->assertSessionHasErrors(['id_edificio', 'estatus']);
    }

    public function test_edita_un_area_conservando_su_nombre(): void
    {
        $this->put(route('areas.update', 5), [
            'nombre_area' => 'Aula B-12', 'descripcion_area' => 'Aula remodelada', 'id_edificio' => 2, 'estatus' => 'Activo',
        ])->assertSessionHasNoErrors()->assertRedirect(route('areas.index'));

        $this->assertDatabaseHas('area', ['Id_Area' => 5, 'Descripcion_Area' => 'Aula remodelada']);
    }

    public function test_un_area_inactiva_no_se_ofrece_en_movimientos(): void
    {
        $this->post(route('areas.store'), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Activo']);
        $this->get(route('movimientos.create'))->assertSee('Salón B9');

        $this->put(route('areas.update', 8), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Inactivo']);
        $this->get(route('areas.index'))->assertSee('Inactivo'); // Muestra (y consume) el aviso de "actualizada".

        $this->get(route('movimientos.create'))->assertDontSee('Salón B9');
        $this->get(route('resguardos.create'))->assertDontSee('Salón B9');

        $this->post(route('movimientos.store'), [
            'id_mueble' => 1, 'id_area_destino' => 8, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-30',
        ])->assertSessionHasErrors('id_area_destino');
    }

    public function test_solo_elimina_areas_sin_registros(): void
    {
        // El área 1 tiene muebles y resguardos.
        $this->delete(route('areas.destroy', 1))->assertSessionHas('error');
        $this->assertDatabaseHas('area', ['Id_Area' => 1]);

        $this->post(route('areas.store'), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Activo']);
        $this->delete(route('areas.destroy', 8))->assertRedirect(route('areas.index'));
        $this->assertDatabaseMissing('area', ['Id_Area' => 8]);
    }
}

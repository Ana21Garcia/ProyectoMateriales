<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Confirmación con SweetAlert antes de guardar, editar o eliminar, y aviso de éxito después.
 */
class AlertasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Usuario::factory()->administrador()->create());
    }

    public function test_los_formularios_de_alta_piden_confirmacion(): void
    {
        foreach (['areas.create', 'muebles.create', 'movimientos.create', 'resguardos.create', 'ingresos.create', 'personas.create'] as $ruta) {
            $this->get(route($ruta))
                ->assertOk()
                ->assertSee('data-confirmar="registrar"', false);
        }
    }

    public function test_los_formularios_de_edicion_piden_confirmacion(): void
    {
        $this->get(route('muebles.edit', 1))->assertOk()->assertSee('data-confirmar="guardar"', false);
        $this->get(route('areas.edit', 1))->assertOk()->assertSee('data-confirmar="guardar"', false);
        $this->get(route('ajustes.editar'))->assertOk()->assertSee('¿Deseas cambiar tu contraseña?');
        $this->get(route('personas.index'))->assertOk()->assertSee('¿Deseas cambiar el rol de');
    }

    public function test_los_botones_de_eliminar_piden_confirmacion(): void
    {
        $this->get(route('areas.index'))->assertOk()->assertSee('data-confirmar="eliminar"', false);
        $this->get(route('movimientos.index'))->assertOk()->assertSee('data-confirmar="eliminar"', false);
    }

    public function test_el_aviso_de_guardado_se_muestra_como_sweet_alert(): void
    {
        $this->withSession(['status' => 'El área se guardó correctamente.'])
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('data-alerta-exito', false)
            ->assertSee('El área se guardó correctamente.')
            ->assertDontSee('border-lima bg-lima/20', false);
    }

    public function test_sin_mensaje_no_hay_aviso(): void
    {
        $this->get(route('inicio'))->assertOk()->assertDontSee('data-alerta-exito', false);
    }
}

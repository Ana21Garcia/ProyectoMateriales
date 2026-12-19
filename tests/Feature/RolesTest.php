<?php

namespace Tests\Feature;

use App\Enums\EstadoMovimiento;
use App\Enums\RolUsuario;
use App\Models\Ingreso;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Roles: el administrador valida y cambia roles; el resguardante registra y espera su autorización.
 */
class RolesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    /**
     * Ingreso pendiente registrado por un resguardante (el registro sí le está permitido).
     */
    private function registrarIngresoPendiente(): int
    {
        $this->actingAs(Usuario::factory()->resguardante()->create());

        $this->post(route('ingresos.store'), [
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
        ])->assertSessionHasNoErrors();

        return (int) Ingreso::query()->latest('Id_Ingreso')->value('Id_Ingreso');
    }

    public function test_quien_no_tiene_rol_trabaja_como_resguardante(): void
    {
        $this->assertSame(RolUsuario::Resguardante, Usuario::factory()->create()->rol());
        $this->assertTrue(Usuario::factory()->administrador()->create()->esAdministrador());
        $this->assertFalse(Usuario::factory()->resguardante()->create()->esAdministrador());
    }

    public function test_solo_el_administrador_tiene_permiso_de_validar(): void
    {
        $this->assertTrue(RolUsuario::Administrador->puedeValidar());
        $this->assertFalse(RolUsuario::Resguardante->puedeValidar());
    }

    public function test_el_resguardante_no_valida_movimientos_ni_bajas_ni_ingresos(): void
    {
        $ingreso = $this->registrarIngresoPendiente();

        $this->get(route('movimientos.show', 2))
            ->assertOk()
            ->assertSee('Pendiente de autorización')
            ->assertDontSee('Validar movimiento');
        $this->get(route('ingresos.show', $ingreso))
            ->assertOk()
            ->assertSee('Pendiente de autorización')
            ->assertDontSee('>Aprobar<', false);

        $this->patch(route('movimientos.estado', 2), ['estado_mov' => 'completada'])->assertForbidden();
        $this->patch(route('movimientos.estado', 2), ['estado_mov' => 'baja'])->assertForbidden();
        $this->patch(route('ingresos.estado', $ingreso), ['estado' => 'Aprobado'])->assertForbidden();
        $this->patchJson(route('api.v1.movimientos.estado', 2), ['estado_mov' => 'baja'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Solo un administrador puede validar movimientos. El movimiento queda pendiente de autorización.');
        $this->patchJson(route('api.v1.ingresos.estado', $ingreso), ['estado' => 'Aprobado'])->assertForbidden();

        $this->assertDatabaseHas('movimientos', ['id_mov' => 2, 'estado_mov' => EstadoMovimiento::EnCurso->value]);
        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => $ingreso, 'Estatus' => 'Pendiente']);
    }

    public function test_el_administrador_valida_lo_que_registra_un_resguardante(): void
    {
        $ingreso = $this->registrarIngresoPendiente();
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->patch(route('movimientos.estado', 2), ['estado_mov' => 'baja'])->assertSessionHas('status');
        $this->patch(route('ingresos.estado', $ingreso), ['estado' => 'Aprobado'])->assertSessionHas('status');

        $this->assertDatabaseHas('movimientos', ['id_mov' => 2, 'estado_mov' => EstadoMovimiento::Baja->value]);
        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => $ingreso, 'Estatus' => 'Aprobado']);
    }

    public function test_al_cambiarle_el_rol_a_administrador_el_resguardante_ya_puede_validar(): void
    {
        $resguardante = Usuario::factory()->resguardante()->create();

        $this->actingAs(Usuario::factory()->administrador()->create());
        $this->patch(route('personas.rol', $resguardante->Id_Usuario), ['rol' => 'Administrador'])->assertSessionHasNoErrors();

        $this->actingAs($resguardante->fresh());
        $this->get(route('movimientos.show', 2))->assertSee('Validar movimiento');
        $this->patch(route('movimientos.estado', 2), ['estado_mov' => 'completada'])->assertSessionHas('status');
    }

    public function test_el_resguardante_puede_registrar_y_generar_reportes(): void
    {
        $this->actingAs(Usuario::factory()->resguardante()->create());

        $this->get(route('muebles.create'))->assertOk();
        $this->get(route('movimientos.create'))->assertOk();
        $this->get(route('ingresos.create'))->assertOk();
        $this->get(route('areas.create'))->assertOk();
        $this->get(route('reportes.index'))->assertOk();
        $this->get(route('movimientos.reporte', 2))->assertOk();
    }

    public function test_el_administrador_ve_las_opciones_para_validar(): void
    {
        $ingreso = $this->registrarIngresoPendiente();
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->get(route('movimientos.show', 2))->assertSee('Validar movimiento')->assertDontSee('Pendiente de autorización');
        $this->get(route('ingresos.show', $ingreso))->assertSee('>Aprobar<', false)->assertDontSee('Pendiente de autorización');
        $this->get(route('movimientos.index'))->assertSee('Administrador');
    }

    public function test_el_administrador_cambia_el_rol_de_una_persona(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());
        $persona = Usuario::factory()->resguardante()->create();

        $this->get(route('personas.index'))->assertSee(route('personas.rol', $persona->Id_Usuario), false);

        $this->patch(route('personas.rol', $persona->Id_Usuario), ['rol' => 'Administrador'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('personas.index'));

        $this->assertTrue($persona->fresh()->esAdministrador());
        $this->assertSame(['Administrador'], $persona->roles()->pluck('Nombre_Rol')->all());

        $this->patch(route('personas.rol', $persona->Id_Usuario), ['rol' => 'Director'])->assertSessionHasErrors('rol');
        $this->patchJson(route('api.v1.personas.rol', $persona->Id_Usuario), ['rol' => 'Resguardante'])
            ->assertOk()
            ->assertJsonPath('data.rol', 'Resguardante');
    }

    public function test_siempre_queda_al_menos_un_administrador(): void
    {
        $administrador = Usuario::factory()->administrador()->create();
        $this->actingAs($administrador);

        $this->patch(route('personas.rol', $administrador->Id_Usuario), ['rol' => 'Resguardante'])
            ->assertSessionHasErrors('rol');

        $this->assertTrue($administrador->fresh()->esAdministrador());
    }

    public function test_el_resguardante_no_cambia_roles(): void
    {
        $resguardante = Usuario::factory()->resguardante()->create();
        $this->actingAs($resguardante);

        $this->get(route('personas.index'))
            ->assertOk()
            ->assertDontSee(route('personas.rol', $resguardante->Id_Usuario), false)
            ->assertSee('Solo un administrador puede cambiar el rol');

        $this->patch(route('personas.rol', $resguardante->Id_Usuario), ['rol' => 'Administrador'])->assertForbidden();
        $this->patchJson(route('api.v1.personas.rol', $resguardante->Id_Usuario), ['rol' => 'Administrador'])->assertForbidden();

        $this->assertFalse($resguardante->fresh()->esAdministrador());
    }

    public function test_el_comando_deja_un_administrador_y_a_los_demas_como_resguardantes(): void
    {
        $anne = Usuario::factory()->create(['Correo_Usuario' => 'anne@example.com']);

        $this->artisan('roles:asignar-iniciales', ['correo' => ' ANNE@example.com '])->assertSuccessful();

        $this->assertTrue($anne->fresh()->esAdministrador());
        Usuario::query()->whereKeyNot($anne->Id_Usuario)->with('roles')->get()
            ->each(fn (Usuario $usuario) => $this->assertSame(['Resguardante'], $usuario->roles->pluck('Nombre_Rol')->all()));

        $this->artisan('roles:asignar-iniciales', ['correo' => 'nadie@example.com'])->assertFailed();
    }
}

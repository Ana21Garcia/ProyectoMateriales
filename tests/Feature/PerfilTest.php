<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Repositories\PerfilRepository;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo: María López (usuario 1) registró los resguardos y tiene muebles a su cargo.
     */
    protected bool $seed = true;

    private Usuario $maria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->maria = Usuario::query()->findOrFail(1);
        $this->maria->roles()->create(['Nombre_Rol' => 'Administrador', 'Estado_Rol' => 'Activo']);
        $this->actingAs($this->maria);
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'nombre_usuario' => 'María',
            'apaterno_usuario' => 'López',
            'amaterno_responsable' => 'Hernández',
            'correo_usuario' => 'maria.lopez@itssmt.edu.mx',
            ...$cambios,
        ];
    }

    public function test_el_perfil_muestra_la_informacion_pendientes_y_comentarios(): void
    {
        $this->get(route('ajustes.index'))
            ->assertOk()
            ->assertSee('María López Hernández')
            ->assertSee('maria.lopez@itssmt.edu.mx')
            ->assertSee('Recursos Materiales')
            ->assertSee('Administrador')
            // Resumen: 3 muebles a su cargo, 1 resguardo activo a su nombre, 5 registrados por ella.
            ->assertViewHas('totales', ['muebles' => 3, 'resguardos_a_cargo' => 1, 'resguardos_registrados' => 5, 'reportes' => 0])
            // Pendientes: los movimientos 2 y 3 siguen en curso.
            ->assertSee('Movimientos en curso (2)')
            ->assertSee('Proyector')
            ->assertSee('Ingresos por aprobar (0)')
            // Comentarios: observaciones de los movimientos.
            ->assertSee('Revisión de fuente de poder.')
            // Actividad: resguardos que registró.
            ->assertSee('Registraste el resguardo')
            ->assertSee('RES-2026-0005')
            ->assertSee('href="'.route('ajustes.editar').'"', false);
    }

    public function test_los_ingresos_pendientes_aparecen_en_el_perfil(): void
    {
        $this->post(route('ingresos.store'), [
            'nombre_mueble' => 'Pizarrón blanco', 'codigo_mueble' => 'ITS-MOB-0200', 'categoria' => 'Mobiliario',
            'id_area' => 5, 'id_usuario' => 3, 'fecha_ingreso' => '2026-12-01',
        ]);

        $this->get(route('ajustes.index'))->assertSee('Ingresos por aprobar (1)')->assertSee('Pizarrón blanco');
    }

    public function test_edita_el_nombre_sin_pedir_contrasena(): void
    {
        $this->put(route('ajustes.perfil'), $this->datos(['nombre_usuario' => '  María   José ', 'amaterno_responsable' => '']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ajustes.editar'));

        $this->assertDatabaseHas('usuario', ['Id_Usuario' => 1, 'Nombre_Usuario' => 'María José', 'AMaterno_Responsable' => null]);
        $this->get(route('movimientos.index'))->assertSee('María José López');
    }

    public function test_cambiar_el_correo_pide_la_contrasena_actual(): void
    {
        $nuevo = ['correo_usuario' => 'MLopez@itssmt.edu.mx'];

        $this->put(route('ajustes.perfil'), $this->datos($nuevo))
            ->assertSessionHasErrorsIn('perfil', ['contrasena_actual' => 'Para cambiar tu correo escribe tu contraseña actual.']);

        $this->put(route('ajustes.perfil'), $this->datos([...$nuevo, 'contrasena_actual' => 'incorrecta']))
            ->assertSessionHasErrorsIn('perfil', ['contrasena_actual' => 'La contraseña actual no es correcta.']);

        $this->assertDatabaseHas('usuario', ['Id_Usuario' => 1, 'Correo_Usuario' => 'maria.lopez@itssmt.edu.mx']);

        $this->put(route('ajustes.perfil'), $this->datos([...$nuevo, 'contrasena_actual' => 'materiales2026']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuario', ['Id_Usuario' => 1, 'Correo_Usuario' => 'mlopez@itssmt.edu.mx']);

        // Con el correo nuevo se inicia sesión.
        auth()->logout();
        $this->post(route('login.store'), ['correo' => 'mlopez@itssmt.edu.mx', 'contrasena' => 'materiales2026'])
            ->assertRedirect(route('movimientos.index'));
        $this->assertAuthenticatedAs($this->maria->fresh());
    }

    public function test_valida_los_datos_del_perfil(): void
    {
        $this->put(route('ajustes.perfil'), ['nombre_usuario' => '', 'apaterno_usuario' => '', 'correo_usuario' => 'no-es-correo'])
            ->assertSessionHasErrorsIn('perfil', ['nombre_usuario', 'apaterno_usuario', 'correo_usuario']);

        // Otro usuario ya usa ese correo.
        $this->put(route('ajustes.perfil'), $this->datos(['correo_usuario' => 'jorge.ramirez@itssmt.edu.mx', 'contrasena_actual' => 'materiales2026']))
            ->assertSessionHasErrorsIn('perfil', ['correo_usuario' => 'Ese correo ya lo usa otra persona.']);

        $this->assertTrue(app(PerfilRepository::class)->verificarContrasena('materiales2026'));
    }
}

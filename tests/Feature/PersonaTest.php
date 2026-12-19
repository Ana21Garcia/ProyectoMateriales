<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonaTest extends TestCase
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

    public function test_las_vistas_de_personas_cargan(): void
    {
        $this->get(route('personas.index'))->assertOk()->assertSee('María López Hernández');
        $this->get(route('personas.create'))
            ->assertOk()
            ->assertSee('name="rol"', false)
            ->assertSee('Administrador')
            ->assertSee('Resguardante')
            ->assertDontSee('Encargado de inventario');
    }

    public function test_el_administrador_registra_una_persona_con_su_rol(): void
    {
        $this->post(route('personas.store'), [
            'nombre_usuario' => 'Ana',
            'apaterno_usuario' => 'García',
            'amaterno_responsable' => 'Ruiz',
            'correo_usuario' => ' Ana.Garcia@itssmt.edu.mx ',
            'area_adscripcion' => 'Centro de Cómputo',
            'rol' => 'Administrador',
        ])->assertSessionHasNoErrors()->assertRedirect(route('personas.index'));

        $persona = Usuario::query()->where('Correo_Usuario', 'ana.garcia@itssmt.edu.mx')->firstOrFail();

        $this->assertSame('Activo', $persona->Estatus);
        $this->assertSame('Ruiz', $persona->AMaterno_Responsable);
        $this->assertSame(['Administrador'], $persona->roles()->pluck('Nombre_Rol')->all());

        $this->get(route('personas.index'))->assertSee('Ana García Ruiz');
    }

    public function test_quien_registra_un_resguardante_no_elige_el_rol(): void
    {
        $this->actingAs(Usuario::factory()->resguardante()->create());

        $this->get(route('personas.create'))
            ->assertOk()
            ->assertDontSee('name="rol"', false)
            ->assertSee('se registrará como');

        $datos = ['nombre_usuario' => 'Luis', 'apaterno_usuario' => 'Pérez', 'correo_usuario' => 'luis.perez@itssmt.edu.mx'];

        $this->post(route('personas.store'), [...$datos, 'rol' => 'Administrador'])->assertSessionHasErrors('rol');

        $this->post(route('personas.store'), $datos)->assertSessionHasNoErrors();
        $persona = Usuario::query()->where('Correo_Usuario', 'luis.perez@itssmt.edu.mx')->firstOrFail();
        $this->assertSame(['Resguardante'], $persona->roles()->pluck('Nombre_Rol')->all());
    }

    public function test_valida_los_datos_de_la_persona(): void
    {
        $this->post(route('personas.store'), [])
            ->assertSessionHasErrors(['nombre_usuario', 'apaterno_usuario', 'correo_usuario', 'rol']);

        $this->post(route('personas.store'), [
            'nombre_usuario' => 'María',
            'apaterno_usuario' => 'López',
            'correo_usuario' => 'MARIA.LOPEZ@itssmt.edu.mx', // Ya registrado.
            'rol' => 'Director',
        ])->assertSessionHasErrors(['correo_usuario', 'rol']);
    }
}

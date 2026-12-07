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
        $this->actingAs(Usuario::factory()->create());
    }

    public function test_las_vistas_de_personas_cargan(): void
    {
        $this->get(route('personas.index'))->assertOk()->assertSee('María López Hernández');
        $this->get(route('personas.create'))->assertOk()->assertSee('Encargado de inventario');
        $this->get(route('inventario.personas'))->assertOk()->assertSee('Jorge Ramírez Cruz');
    }

    public function test_registra_una_persona_con_sus_roles(): void
    {
        $this->post(route('personas.store'), [
            'nombre_usuario' => 'Ana',
            'apaterno_usuario' => 'García',
            'amaterno_responsable' => 'Ruiz',
            'correo_usuario' => ' Ana.Garcia@itssmt.edu.mx ',
            'area_adscripcion' => 'Centro de Cómputo',
            'roles' => ['Administrador', 'Resguardante'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('personas.index'));

        $persona = Usuario::query()->where('Correo_Usuario', 'ana.garcia@itssmt.edu.mx')->firstOrFail();

        $this->assertSame('Activo', $persona->Estatus);
        $this->assertSame('Ruiz', $persona->AMaterno_Responsable);
        $this->assertSame(['Administrador', 'Resguardante'], $persona->roles()->orderBy('Id_Rol')->pluck('Nombre_Rol')->all());

        $this->get(route('personas.index'))->assertSee('Ana García Ruiz')->assertSee('Resguardante');
    }

    public function test_valida_los_datos_de_la_persona(): void
    {
        $this->post(route('personas.store'), [])
            ->assertSessionHasErrors(['nombre_usuario', 'apaterno_usuario', 'correo_usuario', 'roles']);

        $this->post(route('personas.store'), [
            'nombre_usuario' => 'María',
            'apaterno_usuario' => 'López',
            'correo_usuario' => 'MARIA.LOPEZ@itssmt.edu.mx', // Ya registrado.
            'roles' => ['Director'],
        ])->assertSessionHasErrors(['correo_usuario', 'roles.0']);
    }
}

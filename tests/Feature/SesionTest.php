<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_las_paginas_del_sistema_piden_iniciar_sesion(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('resguardos.index'))->assertRedirect(route('login'));
        $this->get(route('movimientos.index'))->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Correo electrónico')
            ->assertSee('¿Olvidaste tu contraseña?');
    }

    public function test_la_contrasena_tiene_boton_para_mostrarla(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-ver-contrasena="contrasena"', false)
            ->assertSee('Mostrar contraseña');
    }

    public function test_inicia_sesion_con_correo_y_contrasena(): void
    {
        $usuario = Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        $this->post(route('login.store'), [
            'correo' => 'ANA@itssmt.edu.mx',
            'contrasena' => 'password',
        ])->assertRedirect(route('inicio'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_rechaza_credenciales_incorrectas(): void
    {
        Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => 'incorrecta'])
            ->assertSessionHasErrors(['correo' => 'El correo o la contraseña no son correctos.']);

        $this->post(route('login.store'), ['correo' => 'no-es-correo', 'contrasena' => ''])
            ->assertSessionHasErrors(['correo', 'contrasena']);

        $this->assertGuest();
    }

    public function test_un_usuario_inactivo_no_puede_entrar(): void
    {
        Usuario::factory()->inactivo()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => 'password'])
            ->assertSessionHasErrors('correo');

        $this->assertGuest();
    }

    public function test_bloquea_tras_demasiados_intentos(): void
    {
        Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        foreach (range(1, 5) as $intento) {
            $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => 'incorrecta']);
        }

        $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => 'password'])
            ->assertSessionHasErrors('correo');

        $this->assertGuest();
    }

    public function test_el_menu_muestra_sus_opciones(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $respuesta = $this->get(route('resguardos.index'))
            ->assertOk()
            ->assertSeeInOrder(['Muebles', 'Movimientos', 'Resguardos', 'Ingresos', 'Áreas', 'Personas', 'Reportes', 'Inventario']);

        foreach (['muebles.index', 'movimientos.index', 'resguardos.index', 'ingresos.index', 'areas.index', 'personas.index', 'reportes.index', 'inventario.index'] as $ruta) {
            $respuesta->assertSee('href="'.route($ruta).'"', false);
        }
    }

    public function test_un_usuario_con_sesion_no_ve_el_formulario_de_acceso(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('login'))->assertRedirect(route('inicio'));
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create());

        // Cierra la sesión y vuelve directo al inicio de sesión, sin página intermedia.
        $this->post(route('cerrar-sesion'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee('Correo electrónico');
        $this->get('/sesion-cerrada')->assertNotFound();
        $this->get(route('movimientos.index'))->assertRedirect(route('login'));
    }
}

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

    public function test_inicia_sesion_con_correo_y_contrasena(): void
    {
        $usuario = Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        $this->post(route('login.store'), [
            'correo' => 'ANA@itssmt.edu.mx',
            'contrasena' => 'password',
        ])->assertRedirect(route('movimientos.index'));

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

    public function test_el_menu_muestra_sus_opciones_y_las_pendientes_no_son_enlaces(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('resguardos.index'))
            ->assertOk()
            ->assertSeeInOrder(['Muebles', 'Movimientos', 'Resguardos', 'Inventario'])
            ->assertSee('href="'.route('movimientos.index').'"', false)
            ->assertSee('<span class="cursor-default rounded-lg px-4 py-2 text-sm font-semibold text-white/70 select-none" aria-disabled="true">', false)
            ->assertDontSee('/muebles"', false)
            ->assertDontSee('/inventario"', false);
    }

    public function test_un_usuario_con_sesion_no_ve_el_formulario_de_acceso(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('login'))->assertRedirect(route('movimientos.index'));
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->post(route('cerrar-sesion'))->assertRedirect(route('sesion.cerrada'));

        $this->assertGuest();
        $this->get(route('sesion.cerrada'))->assertOk()->assertSee('Sesión cerrada');
    }
}

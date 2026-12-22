<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PoliticasYTerminosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_los_documentos_legales_se_pueden_leer_sin_iniciar_sesion(): void
    {
        $this->get(route('legal.privacidad'))
            ->assertOk()
            ->assertSee('Aviso de privacidad y política de seguridad')
            ->assertSee('Protección contra inyección SQL')
            ->assertSee('consentimiento_cookies');

        $this->get(route('legal.terminos'))
            ->assertOk()
            ->assertSee('Términos y condiciones de uso')
            ->assertSee('Información a la que accedes');
    }

    public function test_las_paginas_muestran_el_aviso_de_cookies_con_aceptar_y_rechazar(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-banner-cookies', false)
            ->assertSee('data-cookies="aceptadas"', false)
            ->assertSee('data-cookies="rechazadas"', false)
            ->assertSee(route('legal.terminos'), false);

        $this->actingAs(Usuario::factory()->create())
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('data-banner-cookies', false)
            ->assertSee('Preferencias de cookies');
    }

    public function test_los_terminos_no_se_vuelven_a_pedir_al_iniciar_sesion(): void
    {
        $usuario = Usuario::factory()->create(['Terminos_Aceptados' => null]);

        $this->post(route('login.store'), ['correo' => $usuario->Correo_Usuario, 'contrasena' => 'password'])
            ->assertRedirect(route('inicio'));

        $this->get(route('inicio'))->assertOk();
    }

    public function test_al_crear_la_cuenta_se_guarda_la_fecha_de_aceptacion(): void
    {
        Notification::fake();

        $this->post(route('registro.store'), [
            'nombre_usuario' => 'Luis',
            'apaterno_usuario' => 'Pérez',
            'correo_usuario' => 'luis@itssmt.edu.mx',
            'contrasena' => 'Segura#2026',
            'contrasena_confirmation' => 'Segura#2026',
            'acepto_terminos' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull(Usuario::query()->where('Correo_Usuario', 'luis@itssmt.edu.mx')->value('Terminos_Aceptados'));
    }

    public function test_crear_cuenta_requiere_aceptar_los_terminos(): void
    {
        $this->get(route('registro.create'))->assertOk()->assertSee('acepto_terminos', false);

        $this->post(route('registro.store'), [
            'nombre_usuario' => 'Luis',
            'apaterno_usuario' => 'Pérez',
            'correo_usuario' => 'luis@itssmt.edu.mx',
            'contrasena' => 'Segura#2026',
            'contrasena_confirmation' => 'Segura#2026',
        ])->assertSessionHasErrors('acepto_terminos');

        $this->assertDatabaseMissing('usuario', ['Correo_Usuario' => 'luis@itssmt.edu.mx']);
    }
}

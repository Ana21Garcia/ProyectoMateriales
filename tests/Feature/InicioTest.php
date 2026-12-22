<?php

namespace Tests\Feature;

use App\Enums\EstatusCuenta;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Inicio: resumen de actividades, accesos rápidos y validaciones de cuenta para administradores.
 */
class InicioTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function solicitud(): Usuario
    {
        return Usuario::factory()->create([
            'Nombre_Usuario' => 'Luis',
            'APaterno_Usuario' => 'Pérez',
            'Correo_Usuario' => 'luis.perez@ejemplo.com',
            'Estatus' => EstatusCuenta::PorAprobar->value,
        ]);
    }

    public function test_al_iniciar_sesion_llega_a_inicio(): void
    {
        Usuario::factory()->create(['Correo_Usuario' => 'ana@ejemplo.com']);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('login.store'), ['correo' => 'ana@ejemplo.com', 'contrasena' => 'password'])
            ->assertRedirect(route('inicio'));

        $this->get('/')->assertRedirect('/inicio');
    }

    public function test_al_iniciar_sesion_siempre_llega_a_inicio_aunque_haya_abierto_otra_pagina(): void
    {
        Usuario::factory()->create(['Correo_Usuario' => 'ana@ejemplo.com']);

        // Por ejemplo, el enlace «Revisar en Personas» de un correo, sin sesión.
        $this->get(route('personas.index'))->assertRedirect(route('login'));

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('login.store'), ['correo' => 'ana@ejemplo.com', 'contrasena' => 'password'])
            ->assertRedirect(route('inicio'));
    }

    public function test_muestra_el_resumen_los_accesos_rapidos_y_la_actividad(): void
    {
        $this->actingAs(Usuario::factory()->resguardante()->create(['Nombre_Usuario' => 'Ana']));

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Hola, <span class="font-semibold text-oscuro">Ana', false)
            ->assertSee('Inicio')
            ->assertSee('Muebles activos')
            ->assertSee('Movimientos en curso')
            ->assertSee('Ingresos pendientes')
            ->assertSee('Mis resguardos activos')
            ->assertSee('Accesos rápidos')
            ->assertSee(route('muebles.create'))
            ->assertSee(route('movimientos.create'))
            ->assertSee(route('reportes.index'))
            ->assertSee('data-acceso-rapido', false)
            ->assertSee('hover:-translate-y-1', false)
            ->assertSee('Actividad reciente')
            ->assertSee(route('movimientos.show', 1));
    }

    public function test_el_menu_tiene_inicio_como_primera_opcion(): void
    {
        $this->actingAs(Usuario::factory()->resguardante()->create());

        $this->get(route('inicio'))
            ->assertSeeInOrder(['aria-label="Menú principal"', '>Inicio', 'Muebles'], false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_el_resguardante_no_ve_las_validaciones_de_cuenta(): void
    {
        $this->solicitud();
        $this->actingAs(Usuario::factory()->resguardante()->create());

        $this->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Validaciones pendientes')
            ->assertDontSee('luis.perez@ejemplo.com');
    }

    public function test_el_administrador_ve_y_aprueba_cuentas_desde_inicio(): void
    {
        Notification::fake();
        $solicitud = $this->solicitud();
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Validaciones pendientes')
            ->assertSee('Cuentas por aprobar (1)')
            ->assertSee('luis.perez@ejemplo.com')
            ->assertSee('name="volver" value="inicio"', false)
            ->assertSee('Movimientos por validar')
            ->assertSee('Ingresos por aprobar');

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->patch(route('personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Resguardante', 'volver' => 'inicio'])
            ->assertRedirect(route('inicio'));

        $this->assertSame(EstatusCuenta::Activo, $solicitud->fresh()->estatusCuenta());
        $this->get(route('inicio'))->assertSee('No hay cuentas nuevas por aprobar.');
    }

    public function test_rechazar_desde_inicio_regresa_a_inicio(): void
    {
        Notification::fake();
        $solicitud = $this->solicitud();
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->delete(route('personas.rechazar', $solicitud->Id_Usuario), ['volver' => 'inicio'])
            ->assertRedirect(route('inicio'));

        $this->assertDatabaseMissing('usuario', ['Id_Usuario' => $solicitud->Id_Usuario]);
    }

    public function test_pide_sesion(): void
    {
        $this->get(route('inicio'))->assertRedirect(route('login'));
    }
}

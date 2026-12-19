<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Modo claro / oscuro: el tema se aplica antes de pintar y hay un botón para cambiarlo.
 */
class TemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_cambio_de_tema_esta_en_el_menu_de_ajustes(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('muebles.index'))
            ->assertOk()
            ->assertSee("localStorage.getItem('tema')", false)
            ->assertSee('data-cambiar-tema="menu"', false)
            ->assertSeeInOrder(['id="menu-ajustes"', 'Modo oscuro', 'Modo claro', 'Cerrar sesión'], false)
            ->assertDontSee('data-tema-sistema', false)
            ->assertDontSee('Usar el tema del sistema')
            ->assertDontSee('class="boton-tema', false);
    }

    public function test_el_inicio_de_sesion_no_permite_cambiar_el_tema(): void
    {
        // Se ve con el tema que la persona eligió antes, pero solo se cambia con la sesión iniciada.
        $this->get(route('login'))
            ->assertOk()
            ->assertSee("localStorage.getItem('tema')", false)
            ->assertDontSee('data-cambiar-tema', false)
            ->assertDontSee('Modo oscuro');
    }
}

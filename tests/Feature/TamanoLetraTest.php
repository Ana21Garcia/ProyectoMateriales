<?php

namespace Tests\Feature;

use App\Enums\TamanoLetra;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tamaño de letra en «Ajustes de cuenta»: chica, mediana, grande o muy grande.
 */
class TamanoLetraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_por_omision_la_letra_es_mediana(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('ajustes.editar'))
            ->assertOk()
            ->assertSee('Tamaño de letra')
            ->assertSeeInOrder(['Chica', 'Mediana', 'Grande', 'Muy grande'])
            ->assertSee('<html lang="es" style="font-size: 100%">', false);
    }

    public function test_guarda_el_tamano_y_se_aplica_en_todo_el_sistema(): void
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario);

        $this->put(route('ajustes.tamano-letra'), ['tamano_letra' => 'muy_grande'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ajustes.editar'));

        $this->assertSame(TamanoLetra::MuyGrande, $usuario->fresh()->Tamano_Letra);
        $this->get(route('muebles.index'))->assertSee('style="font-size: 130%"', false);
    }

    public function test_valida_el_tamano(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->put(route('ajustes.tamano-letra'), ['tamano_letra' => 'gigante'])->assertSessionHasErrors('tamano_letra');
        $this->put(route('ajustes.tamano-letra'), [])->assertSessionHasErrors('tamano_letra');
    }

    public function test_la_api_tambien_cambia_el_tamano(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->putJson(route('api.v1.perfil.tamano-letra'), ['tamano_letra' => 'grande'])
            ->assertOk()
            ->assertJsonPath('data.tamano_letra', 'grande');
    }
}

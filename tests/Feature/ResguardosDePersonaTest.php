<?php

namespace Tests\Feature;

use App\Models\ReporteGuardado;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResguardosDePersonaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo: María López (usuario 1) registró todos los resguardos.
     * Ella es responsable de los resguardos 1 y 4; Jorge Ramírez (usuario 2) del 2.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs(Usuario::query()->findOrFail(1));
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function parametros(array $cambios = []): array
    {
        return [
            'modulo' => 'resguardos',
            'persona' => 1,
            'columnas' => ['folio', 'fecha', 'mueble', 'responsable', 'estado'],
            ...$cambios,
        ];
    }

    public function test_personas_tiene_el_boton_para_ver_sus_resguardos(): void
    {
        $this->get(route('personas.index'))
            ->assertOk()
            ->assertSee('href="'.route('resguardos.index', ['persona' => 1]).'"', false)
            ->assertSee('Ver los resguardos de María López Hernández');
    }

    public function test_muestra_solo_los_resguardos_de_la_persona(): void
    {
        $this->get(route('resguardos.index', ['persona' => 1]))
            ->assertOk()
            ->assertSee('María López Hernández')
            ->assertSee('2 resguardos')
            ->assertSee('RES-2026-0001')
            ->assertSee('RES-2026-0004')
            ->assertDontSee('RES-2026-0002')
            ->assertSee('href="'.e(route('reportes.index', ['modulo' => 'resguardos', 'persona' => 1])).'"', false)
            ->assertSee('name="persona" value="1"', false); // La búsqueda conserva a la persona.

        $this->get(route('resguardos.index', ['persona' => 1, 'estado' => 'liberado']))
            ->assertViewHas('resguardos', fn (LengthAwarePaginator $pagina) => $pagina->total() === 1);

        // Sin persona (o con una que no existe) se ven todos.
        $this->get(route('resguardos.index', ['persona' => 999]))
            ->assertViewHas('resguardos', fn (LengthAwarePaginator $pagina) => $pagina->total() === 5);
    }

    public function test_el_generador_abre_con_la_persona_elegida_y_todo_el_periodo(): void
    {
        $this->get(route('reportes.index', ['modulo' => 'resguardos', 'persona' => 1]))
            ->assertOk()
            ->assertSee('Persona responsable')
            ->assertSee('<option value="1" selected>María López Hernández</option>', false)
            ->assertSee('id="fecha_inicio" name="fecha_inicio" class="form-input mt-1"
                               value=""', false);
    }

    public function test_el_reporte_incluye_solo_a_la_persona(): void
    {
        $this->post(route('reportes.vista-previa'), $this->parametros())
            ->assertOk()
            ->assertSee('Resguardos de María López Hernández')
            ->assertSee('Responsable: María López Hernández')
            ->assertSee('2 registro(s)')
            ->assertDontSee('RES-2026-0002');

        $this->post(route('reportes.descargar'), [...$this->parametros(), 'formato' => 'pdf'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->post(route('reportes.descargar'), [...$this->parametros(), 'formato' => 'xlsx'])
            ->assertOk()
            ->assertDownload('resguardos-de-maria-lopez-hernandez-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_guarda_el_reporte_de_la_persona(): void
    {
        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'Bienes de María']))
            ->assertSessionHasNoErrors();

        $reporte = ReporteGuardado::query()->firstOrFail();
        $this->assertSame(1, $reporte->Filtros['persona']);

        $this->get(route('reportes.index', ['guardado' => $reporte->Id_Reporte]))
            ->assertSee('Responsable: María López Hernández')
            ->assertSee('2 registro(s)');
    }

    public function test_la_persona_solo_aplica_a_resguardos(): void
    {
        $this->post(route('reportes.vista-previa'), $this->parametros([
            'modulo' => 'movimientos',
            'columnas' => ['id', 'fecha', 'mueble', 'estado'],
        ]))->assertOk()->assertSee('Reporte de Movimientos')->assertDontSee('Responsable: María');

        $this->post(route('reportes.vista-previa'), $this->parametros(['persona' => 999]))
            ->assertSessionHasErrors(['persona' => 'La persona elegida no existe.']);
    }
}

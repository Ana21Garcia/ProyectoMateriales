<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Movimiento;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Protección de la API local contra datos inyectados o peticiones de otros sitios.
 */
class ApiSeguridadTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs(Usuario::factory()->create());
    }

    public function test_rechaza_peticiones_de_otros_sitios(): void
    {
        $this->getJson(route('api.v1.movimientos.index'), ['Origin' => 'https://sitio-externo.example'])->assertForbidden();
        $this->postJson(route('api.v1.areas.store'), ['nombre_area' => 'X'], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();

        $this->getJson(route('api.v1.movimientos.index'), ['Origin' => url('/'), 'Sec-Fetch-Site' => 'same-origin'])->assertOk();
    }

    public function test_solo_acepta_json_o_formularios_con_archivos(): void
    {
        $this->post(route('api.v1.areas.store'), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Activo'], [
            'Content-Type' => 'application/x-www-form-urlencoded',
        ])->assertStatus(415);

        $this->call('POST', route('api.v1.areas.store'), [], [], [], ['CONTENT_TYPE' => 'text/plain'], 'nombre_area=X')
            ->assertStatus(415);

        $this->assertDatabaseMissing('area', ['Nombre_Area' => 'Salón B9']);
    }

    public function test_la_busqueda_no_permite_inyeccion_sql(): void
    {
        $totalMovimientos = Movimiento::query()->count();

        foreach (["' OR '1'='1", '1; DROP TABLE movimientos; --', "%' UNION SELECT Contra_Usuario FROM usuario --"] as $ataque) {
            $this->getJson(route('api.v1.movimientos.index', ['buscar' => $ataque]))
                ->assertOk()
                ->assertJsonCount(0, 'data');
        }

        $this->assertSame($totalMovimientos, Movimiento::query()->count());
    }

    public function test_rechaza_tipos_de_dato_inesperados(): void
    {
        $this->getJson(route('api.v1.movimientos.index', ['buscar' => ['inyectado']]))->assertJsonValidationErrors('buscar');
        $this->getJson(route('api.v1.movimientos.index', ['buscar' => ['$ne' => '']]))->assertUnprocessable();
        $this->getJson(route('api.v1.resguardos.index', ['persona' => '1 OR 1=1']))->assertJsonValidationErrors('persona');
        $this->getJson(route('api.v1.muebles.index', ['buscar' => str_repeat('a', 101)]))->assertJsonValidationErrors('buscar');
        $this->getJson('/api/v1/movimientos/1%20OR%201=1')->assertNotFound();
    }

    public function test_rechaza_campos_con_nombres_raros_o_demasiado_anidados(): void
    {
        $this->postJson(route('api.v1.areas.store'), ['nombre_area' => 'Salón B9', 'estatus); DROP' => 'x'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Uno de los campos enviados tiene un nombre no válido.']);

        $this->postJson(route('api.v1.reportes.vista-previa'), ['columnas' => [[['folio']]]])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Los datos enviados tienen demasiados niveles.']);
    }

    public function test_quita_caracteres_invisibles_y_rechaza_texto_invalido(): void
    {
        $this->postJson(route('api.v1.areas.store'), ['nombre_area' => "Salón\u{0000} B9\u{001B}", 'id_edificio' => 2, 'estatus' => 'Activo'])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Salón B9');

        $this->getJson('/api/v1/movimientos?buscar=%FF%FE')
            ->assertUnprocessable()
            ->assertJson(['message' => 'El texto enviado tiene caracteres no válidos.']);
    }

    public function test_ignora_campos_que_no_se_permiten_asignar(): void
    {
        $this->postJson(route('api.v1.movimientos.store'), [
            'id_mueble' => 1, 'id_area_destino' => 6, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-26',
            'Estado_mov' => 'completada', 'estado_mov' => 'completada', 'Id_mov' => 500,
        ])->assertCreated()
            ->assertJsonPath('data.id', 6)
            ->assertJsonPath('data.estado.valor', 'en_curso');

        $this->postJson(route('api.v1.areas.store'), [
            'nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Activo', 'Id_Area' => 1, 'Id_Edificio' => 3,
        ])->assertCreated();

        $this->assertSame(2, Area::query()->where('Nombre_Area', 'Salón B9')->value('Id_Edificio'));
        $this->assertSame('Recursos Materiales', Area::query()->find(1)->Nombre_Area);
    }

    public function test_responde_json_sin_guardar_copias(): void
    {
        $respuesta = $this->get(route('api.v1.movimientos.index'), ['Accept' => 'text/html'])->assertOk();

        $this->assertStringStartsWith('application/json', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');

        // Los errores tampoco se responden como página HTML.
        $this->get(route('api.v1.movimientos.show', 999), ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_limita_las_escrituras_por_minuto(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->putJson(route('api.v1.perfil.update'), []);
        }

        $this->putJson(route('api.v1.perfil.update'), [])->assertTooManyRequests();

        // Las lecturas tienen su propio límite.
        $this->getJson(route('api.v1.catalogos.opciones'))->assertOk();
    }
}

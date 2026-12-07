<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AsistenteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo: María López (usuario 1) registró todos los resguardos.
     * María es responsable de los resguardos 1 (activo) y 4 (liberado); Jorge Ramírez del 2 (activo).
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Usuario::query()->findOrFail(1));
    }

    private function preguntar(string $pregunta): TestResponse
    {
        return $this->postJson(route('ayuda.preguntar'), ['pregunta' => $pregunta])->assertOk();
    }

    public function test_el_asistente_aparece_en_las_pantallas(): void
    {
        $this->get(route('movimientos.index'))
            ->assertSee('¿Necesitas ayuda?')
            ->assertSee('data-asistente', false)
            ->assertSee('<meta name="csrf-token"', false);
    }

    public function test_cuenta_los_resguardos_propios(): void
    {
        $this->preguntar('¿Cuántos resguardos tengo?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_starts_with($mensaje, 'Tienes 1 resguardo activo (2 en total)'))
            ->assertJsonPath('enlaces.0.url', route('resguardos.index', ['persona' => 1]))
            ->assertJsonPath('enlaces.1.url', route('reportes.index', ['modulo' => 'resguardos', 'persona' => 1]));
    }

    public function test_cuenta_los_resguardos_de_una_persona_por_su_nombre(): void
    {
        $this->preguntar('cuantos resguardos tiene JORGE ramirez?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_starts_with($mensaje, 'Jorge Ramírez Cruz tiene 1 resguardo activo (1 en total)'))
            ->assertJsonPath('enlaces.0.texto', 'Ver sus resguardos');

        // Con el apellido basta si no hay otra persona que se llame igual.
        $this->preguntar('resguardos de Sánchez')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Laura Sánchez Ortiz tiene 1 resguardo activo'));
    }

    public function test_pregunta_a_cual_persona_si_hay_varias_con_el_mismo_nombre(): void
    {
        Usuario::factory()->create(['Nombre_Usuario' => 'Jorge', 'APaterno_Usuario' => 'Pérez', 'AMaterno_Responsable' => 'Luna']);

        $this->preguntar('¿Cuántos resguardos tiene Jorge?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'varias personas')
                && str_contains($mensaje, 'Jorge Ramírez Cruz')
                && str_contains($mensaje, 'Jorge Pérez Luna'));
    }

    public function test_solo_cuenta_los_resguardos_que_registro_quien_pregunta(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->preguntar('¿Cuántos resguardos tiene Jorge Ramírez?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_starts_with($mensaje, 'Jorge Ramírez Cruz no tiene resguardos entre los que tú registraste.'));
    }

    public function test_responde_los_temas_basicos(): void
    {
        $this->preguntar('¿Cómo genero un reporte en Excel?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Generador de reportes'))
            ->assertJsonPath('enlaces.0.url', route('reportes.index'));

        $this->preguntar('¿Qué archivos puedo subir? ¿acepta pdf?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Máximo 2 por mueble y 5 MB')
                && str_contains($mensaje, 'Foto de perfil: JPG, PNG o WEBP de hasta 2 MB')
                && str_contains($mensaje, 'No se aceptan SVG'));

        $this->preguntar('¿Por qué no puedo editar un movimiento completado?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'conservar el historial'));

        $this->preguntar('¿qué significa agotado en el inventario?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Agotado: tiene 0 piezas'));

        $this->preguntar('quiero cambiar mi contraseña')
            ->assertJsonPath('enlaces.0.url', route('ajustes.editar'));

        $this->preguntar('¿Cómo apruebo un ingreso?')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Pendiente de aprobación'));

        $this->preguntar('hola')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Soy el asistente de ayuda'));
    }

    public function test_si_no_entiende_ofrece_sugerencias(): void
    {
        $this->preguntar('xqzw ñlkj')
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_starts_with($mensaje, 'No entendí bien tu pregunta'))
            ->assertJsonCount(4, 'sugerencias')
            ->assertJsonCount(0, 'enlaces');
    }

    public function test_valida_la_pregunta_y_pide_sesion(): void
    {
        $this->postJson(route('ayuda.preguntar'), ['pregunta' => ''])->assertUnprocessable()->assertJsonValidationErrors('pregunta');
        $this->postJson(route('ayuda.preguntar'), ['pregunta' => str_repeat('a', 301)])->assertJsonValidationErrors('pregunta');

        auth()->logout();
        $this->postJson(route('ayuda.preguntar'), ['pregunta' => 'hola'])->assertUnauthorized();
    }

    public function test_limita_las_preguntas_por_minuto(): void
    {
        foreach (range(1, 30) as $intento) {
            $this->postJson(route('ayuda.preguntar'), ['pregunta' => 'hola'])->assertOk();
        }

        $this->postJson(route('ayuda.preguntar'), ['pregunta' => 'hola'])->assertTooManyRequests();
    }
}

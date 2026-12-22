<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeguridadInicioSesionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function intentosDeInyeccionSql(): array
    {
        return [
            'comilla con OR en el correo' => ["' OR '1'='1", 'cualquiera'],
            'comentario SQL en el correo' => ["admin@itssmt.edu.mx'--", 'cualquiera'],
            'OR en la contraseña' => ['admin@itssmt.edu.mx', "' OR '1'='1"],
            'comentario en la contraseña' => ['admin@itssmt.edu.mx', "x' OR 1=1 --"],
            'borrar tabla en el correo' => ["x@x.com'; DROP TABLE usuario; --", 'cualquiera'],
            'UNION SELECT en la contraseña' => ['admin@itssmt.edu.mx', "' UNION SELECT * FROM usuario --"],
        ];
    }

    #[DataProvider('intentosDeInyeccionSql')]
    public function test_una_instruccion_sql_no_permite_iniciar_sesion(string $correo, string $contrasena): void
    {
        Usuario::factory()->administrador()->create(['Correo_Usuario' => 'admin@itssmt.edu.mx']);

        $this->post(route('login.store'), ['correo' => $correo, 'contrasena' => $contrasena])
            ->assertSessionHasErrors('correo');

        $this->assertGuest();
        $this->assertDatabaseHas('usuario', ['Correo_Usuario' => 'admin@itssmt.edu.mx']);
    }

    public function test_los_textos_demasiado_largos_se_rechazan(): void
    {
        $this->post(route('login.store'), [
            'correo' => str_repeat('a', 200).'@itssmt.edu.mx',
            'contrasena' => str_repeat('x', 500),
        ])->assertSessionHasErrors(['correo', 'contrasena']);

        $this->assertGuest();
    }

    public function test_los_campos_enviados_como_lista_se_rechazan(): void
    {
        $this->post(route('login.store'), [
            'correo' => ['admin@itssmt.edu.mx'],
            'contrasena' => ['password'],
        ])->assertSessionHasErrors(['correo', 'contrasena']);

        $this->assertGuest();
    }

    public function test_tras_cinco_intentos_fallidos_se_bloquea_el_acceso(): void
    {
        $usuario = Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);

        foreach (range(1, 5) as $intento) {
            $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => "' OR '1'='1"]);
        }

        $this->post(route('login.store'), ['correo' => $usuario->Correo_Usuario, 'contrasena' => 'password'])
            ->assertSessionHasErrors(['correo' => 'Demasiados intentos. Vuelve a intentarlo en 1 minuto(s).']);

        $this->assertGuest();
    }
}

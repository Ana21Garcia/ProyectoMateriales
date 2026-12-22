<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Notifications\CodigoRecuperacion;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RecuperarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Notification::fake();

        $this->usuario = Usuario::factory()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);
    }

    /**
     * Pide el código y devuelve el que se envió por correo.
     */
    private function pedirCodigo(): string
    {
        $this->post(route('password.email'), ['correo' => 'ANA@itssmt.edu.mx'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHasNoErrors();

        $codigo = null;
        Notification::assertSentTo($this->usuario, CodigoRecuperacion::class, function (CodigoRecuperacion $aviso) use (&$codigo) {
            $codigo = $aviso->codigo;

            return true;
        });

        return $codigo;
    }

    /**
     * @return array<string, string>
     */
    private function datosCambio(string $codigo, string $contrasena = 'Sailor21$'): array
    {
        return [
            'correo' => 'ana@itssmt.edu.mx',
            'codigo' => $codigo,
            'contrasena' => $contrasena,
            'contrasena_confirmation' => $contrasena,
        ];
    }

    public function test_las_pantallas_de_recuperacion_cargan(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Recuperar contraseña')
            ->assertSee('Enviar código');

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Código de verificación')
            ->assertSee('autocomplete="one-time-code"', false);
    }

    public function test_envia_un_codigo_de_6_numeros_y_lo_guarda_cifrado(): void
    {
        $codigo = $this->pedirCodigo();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);

        $guardado = DB::table('password_reset_tokens')->where('email', 'ana@itssmt.edu.mx')->value('token');
        $this->assertNotSame($codigo, $guardado);
        $this->assertTrue(Hash::check($codigo, $guardado));

        $correo = (new CodigoRecuperacion($codigo))->toMail($this->usuario);
        $this->assertSame('Sistema de inventario · Recursos Materiales', $correo->subject);
        $this->assertStringNotContainsString($codigo, $correo->subject);
        $html = (string) $correo->render();
        $this->assertStringContainsString('Hola, '.e($this->usuario->nombreCompleto()), $html);
        $this->assertStringContainsString($codigo, $html);

        // La pantalla del código ya trae el correo escrito.
        $this->get(route('password.reset'))->assertSee('value="ana@itssmt.edu.mx"', false);
    }

    public function test_cambia_la_contrasena_con_el_codigo_correcto(): void
    {
        $codigo = $this->pedirCodigo();

        $this->post(route('password.update'), $this->datosCambio($codigo))
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Sailor21$', $this->usuario->fresh()->Contra_Usuario));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ana@itssmt.edu.mx']);

        // El código ya no sirve una segunda vez.
        $this->post(route('password.update'), $this->datosCambio($codigo, 'OtraClave9#'))->assertSessionHasErrors('codigo');
    }

    public function test_rechaza_un_codigo_incorrecto_y_dice_cuantos_intentos_quedan(): void
    {
        $codigo = $this->pedirCodigo();
        $incorrecto = $codigo === '000000' ? '111111' : '000000';

        $this->post(route('password.update'), $this->datosCambio($incorrecto))
            ->assertSessionHasErrors(['codigo' => 'El código no es correcto o ya venció. Te quedan 4 intento(s).']);

        $this->assertTrue(Hash::check('password', $this->usuario->fresh()->Contra_Usuario));
    }

    public function test_tras_5_intentos_fallidos_el_codigo_se_invalida(): void
    {
        $codigo = $this->pedirCodigo();
        $incorrecto = $codigo === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $intento) {
            $this->post(route('password.update'), $this->datosCambio($incorrecto));
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ana@itssmt.edu.mx']);

        $this->post(route('password.update'), $this->datosCambio($codigo))
            ->assertSessionHasErrors(['codigo' => 'Hiciste demasiados intentos con este código. Solicita uno nuevo.']);
    }

    public function test_el_codigo_vence_a_los_15_minutos(): void
    {
        $codigo = $this->pedirCodigo();

        $this->travel(16)->minutes();

        $this->post(route('password.update'), $this->datosCambio($codigo))->assertSessionHasErrors('codigo');
        $this->assertTrue(Hash::check('password', $this->usuario->fresh()->Contra_Usuario));
    }

    public function test_no_reenvia_codigos_seguidos_y_un_codigo_nuevo_reemplaza_al_anterior(): void
    {
        $primero = $this->pedirCodigo();

        $this->post(route('password.email'), ['correo' => 'ana@itssmt.edu.mx'])
            ->assertSessionHasErrors(['correo' => 'Ya enviamos un código hace poco. Espera un minuto antes de pedir otro.']);

        $this->travel(2)->minutes();
        Notification::fake();
        $segundo = $this->pedirCodigo();

        if ($primero !== $segundo) {
            $this->post(route('password.update'), $this->datosCambio($primero))->assertSessionHasErrors('codigo');
        }

        $this->post(route('password.update'), $this->datosCambio($segundo))->assertRedirect(route('login'));
    }

    public function test_no_revela_si_el_correo_no_existe(): void
    {
        $this->post(route('password.email'), ['correo' => 'nadie@itssmt.edu.mx'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();

        $this->post(route('password.email'), ['correo' => 'no-es-correo'])->assertSessionHasErrors('correo');
    }

    public function test_valida_el_formato_del_codigo_y_la_contrasena(): void
    {
        $codigo = $this->pedirCodigo();

        $this->post(route('password.update'), $this->datosCambio('12ab'))
            ->assertSessionHasErrors(['codigo' => 'El código debe tener exactamente 6 números.']);

        $this->post(route('password.update'), $this->datosCambio($codigo, 'sailor21'))
            ->assertSessionHasErrors([
                'contrasena' => 'A la contraseña le falta: una letra mayúscula y un carácter especial (por ejemplo $ # @ ! %).',
            ]);
    }

    public function test_avisa_si_el_correo_no_se_pudo_enviar(): void
    {
        Notification::shouldReceive('send')->andThrow(new TransportException('Sin conexión con el servidor de correo'));

        $this->post(route('password.email'), ['correo' => 'ana@itssmt.edu.mx'])
            ->assertSessionHasErrors(['correo' => 'No pudimos enviar el correo en este momento. Intenta de nuevo en unos minutos o avisa al administrador.']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ana@itssmt.edu.mx']);
    }
}

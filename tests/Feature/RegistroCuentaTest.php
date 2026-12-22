<?php

namespace Tests\Feature;

use App\Enums\EstatusCuenta;
use App\Models\Usuario;
use App\Notifications\CodigoVerificacionCuenta;
use App\Notifications\CuentaPorAprobar;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * «Crear cuenta»: correo institucional → código por correo → aprobación del administrador.
 */
class RegistroCuentaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Notification::fake();
    }

    /**
     * @return array<string, string>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'nombre_usuario' => 'Luis',
            'apaterno_usuario' => 'Pérez',
            'amaterno_responsable' => 'Soto',
            'correo_usuario' => ' Luis.Perez@ITSSMT.edu.mx ',
            'area_adscripcion' => 'Centro de Cómputo',
            'contrasena' => 'Segura#2026',
            'contrasena_confirmation' => 'Segura#2026',
            'acepto_terminos' => '1',
            ...$cambios,
        ];
    }

    /**
     * Registra la solicitud y devuelve el código que llegó por correo.
     */
    private function solicitarCuenta(): string
    {
        $this->post(route('registro.store'), $this->datos())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('registro.verificar'));

        $codigo = null;
        Notification::assertSentTo(
            Usuario::query()->where('Correo_Usuario', 'luis.perez@itssmt.edu.mx')->firstOrFail(),
            CodigoVerificacionCuenta::class,
            function (CodigoVerificacionCuenta $aviso) use (&$codigo) {
                $codigo = $aviso->codigo;

                return true;
            },
        );

        return $codigo;
    }

    public function test_el_inicio_de_sesion_tiene_el_enlace_para_crear_cuenta(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('registro.create'), false)
            ->assertSee('Crear una cuenta')
            ->assertSee('images/logo-itssmt.png', false);
        $this->get(route('registro.create'))->assertOk()->assertSee('name="contrasena"', false)->assertDontSee('Solo se aceptan correos');
    }

    public function test_acepta_cualquier_correo(): void
    {
        $this->post(route('registro.store'), $this->datos(['correo_usuario' => 'Luis.Perez@Gmail.com']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuario', ['Correo_Usuario' => 'luis.perez@gmail.com', 'Estatus' => EstatusCuenta::PorVerificar->value]);
    }

    public function test_pide_un_correo_valido_y_una_contrasena_segura(): void
    {
        $this->post(route('registro.store'), $this->datos(['correo_usuario' => 'no-es-correo']))->assertSessionHasErrors('correo_usuario');

        $this->post(route('registro.store'), $this->datos(['contrasena' => 'abc', 'contrasena_confirmation' => 'abc']))
            ->assertSessionHasErrors('contrasena');

        $this->post(route('registro.store'), $this->datos(['contrasena_confirmation' => 'Otra#2026']))
            ->assertSessionHasErrors('contrasena');

        Usuario::factory()->create(['Correo_Usuario' => 'luis.perez@itssmt.edu.mx']);
        $this->post(route('registro.store'), $this->datos())->assertSessionHasErrors('correo_usuario');

        Notification::assertNothingSent();
    }

    public function test_crea_la_cuenta_por_verificar_y_envia_el_codigo(): void
    {
        $codigo = $this->solicitarCuenta();

        $usuario = Usuario::query()->where('Correo_Usuario', 'luis.perez@itssmt.edu.mx')->firstOrFail();
        $this->assertSame(EstatusCuenta::PorVerificar, $usuario->estatusCuenta());
        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);
        $this->assertCount(0, $usuario->roles);

        $this->get(route('registro.verificar'))->assertOk()->assertSee('luis.perez@itssmt.edu.mx');

        // Aún no puede entrar: falta verificar el correo.
        $this->post(route('login.store'), ['correo' => 'luis.perez@itssmt.edu.mx', 'contrasena' => 'Segura#2026'])
            ->assertSessionHasErrors(['correo' => EstatusCuenta::PorVerificar->motivoSinAcceso()]);
        $this->assertGuest();
    }

    public function test_el_correo_del_codigo_saluda_por_nombre_sin_escudo_ni_codigo_en_el_asunto(): void
    {
        $usuario = Usuario::factory()->make(['Nombre_Usuario' => 'Luis', 'APaterno_Usuario' => 'Pérez', 'AMaterno_Responsable' => 'Soto']);
        $correo = (new CodigoVerificacionCuenta('482913'))->toMail($usuario);
        $html = (string) $correo->render();

        $this->assertSame('Sistema de inventario · Recursos Materiales', $correo->subject);

        $this->assertStringContainsString('Hola, Luis Pérez Soto', $html);
        $this->assertStringContainsString('Confirma tu correo electrónico', $html);
        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('no se activará ninguna cuenta', $html);
        $this->assertStringContainsString('Por seguridad, no compartas este código con nadie.', $html);
        $this->assertStringNotContainsString('alt="ITSSMT"', $html);
    }

    public function test_un_codigo_incorrecto_no_verifica_la_cuenta(): void
    {
        $codigo = $this->solicitarCuenta();
        $incorrecto = $codigo === '000000' ? '111111' : '000000';

        $this->post(route('registro.verificar.store'), ['correo' => 'luis.perez@itssmt.edu.mx', 'codigo' => $incorrecto])
            ->assertSessionHasErrors('codigo');

        $this->assertDatabaseHas('usuario', ['Correo_Usuario' => 'luis.perez@itssmt.edu.mx', 'Estatus' => EstatusCuenta::PorVerificar->value]);
        Notification::assertNotSentTo(Usuario::query()->get(), CuentaPorAprobar::class);
    }

    public function test_con_el_codigo_correcto_espera_la_aprobacion_y_avisa_a_los_administradores(): void
    {
        $administrador = Usuario::factory()->administrador()->create();
        $resguardante = Usuario::factory()->resguardante()->create();
        $codigo = $this->solicitarCuenta();

        $this->post(route('registro.verificar.store'), ['correo' => 'LUIS.PEREZ@itssmt.edu.mx', 'codigo' => $codigo])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $usuario = Usuario::query()->where('Correo_Usuario', 'luis.perez@itssmt.edu.mx')->firstOrFail();
        $this->assertSame(EstatusCuenta::PorAprobar, $usuario->estatusCuenta());

        Notification::assertSentTo($administrador, CuentaPorAprobar::class, fn (CuentaPorAprobar $aviso) => $aviso->solicitante->is($usuario));
        Notification::assertNotSentTo($resguardante, CuentaPorAprobar::class);

        // Sigue sin poder entrar hasta que un administrador la apruebe.
        $this->post(route('login.store'), ['correo' => 'luis.perez@itssmt.edu.mx', 'contrasena' => 'Segura#2026'])
            ->assertSessionHasErrors(['correo' => EstatusCuenta::PorAprobar->motivoSinAcceso()]);
        $this->assertGuest();

        // El código ya se usó.
        $this->post(route('registro.verificar.store'), ['correo' => 'luis.perez@itssmt.edu.mx', 'codigo' => $codigo])
            ->assertSessionHasErrors('codigo');
    }

    public function test_puede_pedir_otro_codigo(): void
    {
        $this->solicitarCuenta();
        $this->travel(2)->minutes();

        $this->post(route('registro.reenviar'), ['correo' => 'luis.perez@itssmt.edu.mx'])
            ->assertRedirect(route('registro.verificar'));

        Notification::assertSentToTimes(
            Usuario::query()->where('Correo_Usuario', 'luis.perez@itssmt.edu.mx')->firstOrFail(),
            CodigoVerificacionCuenta::class,
            2,
        );

        // Un correo sin solicitud recibe la misma respuesta, pero no se le envía nada.
        $this->post(route('registro.reenviar'), ['correo' => 'nadie@itssmt.edu.mx'])->assertRedirect(route('registro.verificar'));
    }

    public function test_quien_ya_inicio_sesion_no_ve_crear_cuenta(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('registro.create'))->assertRedirect();
    }
}

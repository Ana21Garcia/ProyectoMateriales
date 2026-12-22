<?php

namespace Tests\Feature;

use App\Enums\EstatusCuenta;
use App\Models\Usuario;
use App\Notifications\CuentaAprobada;
use App\Notifications\CuentaRechazada;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * El administrador aprueba o rechaza cuentas nuevas, y da de baja o reactiva a las personas.
 */
class AdministrarCuentasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Notification::fake();
        $this->administrador = Usuario::factory()->administrador()->create();
    }

    private function solicitud(): Usuario
    {
        return Usuario::factory()->create([
            'Nombre_Usuario' => 'Luis',
            'APaterno_Usuario' => 'Pérez',
            'Correo_Usuario' => 'luis.perez@itssmt.edu.mx',
            'Estatus' => EstatusCuenta::PorAprobar->value,
        ]);
    }

    public function test_el_administrador_ve_las_cuentas_por_aprobar_y_el_aviso_en_el_menu(): void
    {
        $this->solicitud();
        $this->actingAs($this->administrador);

        $this->get(route('personas.index'))
            ->assertOk()
            ->assertSee('Cuentas por aprobar (1)')
            ->assertSee('luis.perez@itssmt.edu.mx')
            ->assertSee('cuentas por aprobar</span>', false);

        $this->actingAs(Usuario::factory()->resguardante()->create());
        $this->get(route('personas.index'))
            ->assertDontSee('Cuentas por aprobar')
            ->assertDontSee('luis.perez@itssmt.edu.mx');
    }

    public function test_aprueba_la_cuenta_con_su_rol_y_le_avisa_por_correo(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador);

        $this->patch(route('personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Resguardante'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('personas.index'));

        $solicitud->refresh();
        $this->assertSame(EstatusCuenta::Activo, $solicitud->estatusCuenta());
        $this->assertSame(['Resguardante'], $solicitud->roles->pluck('Nombre_Rol')->all());
        Notification::assertSentTo($solicitud, CuentaAprobada::class);

        // Ya puede iniciar sesión con la contraseña que creó.
        auth()->logout();
        $this->post(route('login.store'), ['correo' => 'luis.perez@itssmt.edu.mx', 'contrasena' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($solicitud);
    }

    public function test_el_correo_de_aprobacion_dice_el_rol(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador);
        $this->patch(route('personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Administrador']);

        $correo = (new CuentaAprobada)->toMail($solicitud->fresh());
        $this->assertSame('Tu cuenta del sistema de inventario fue aprobada', $correo->subject);
        $html = (string) $correo->render();
        $this->assertStringContainsString('Hola, Luis Pérez', $html);
        $this->assertStringContainsString('Rol asignado', $html);
        $this->assertStringContainsString('Administrador', $html);
        $this->assertStringContainsString(route('login'), $html);
    }

    public function test_los_enlaces_del_correo_usan_la_direccion_de_la_red(): void
    {
        config(['app.url' => 'http://192.168.1.94:8000']);

        $html = (string) (new CuentaAprobada)->toMail($this->administrador)->render();

        $this->assertStringContainsString('href="http://192.168.1.94:8000/iniciar-sesion"', $html);
    }

    public function test_valida_la_aprobacion(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador);

        $this->patch(route('personas.aprobar', $solicitud->Id_Usuario), [])->assertSessionHasErrors('rol');
        $this->patch(route('personas.aprobar', $this->administrador->Id_Usuario), ['rol' => 'Resguardante'])->assertSessionHasErrors('cuenta');

        $this->actingAs(Usuario::factory()->resguardante()->create());
        $this->patch(route('personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Administrador'])->assertForbidden();
        $this->patchJson(route('api.v1.personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Administrador'])->assertForbidden();

        $this->assertSame(EstatusCuenta::PorAprobar, $solicitud->fresh()->estatusCuenta());
    }

    public function test_rechaza_una_solicitud(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador);

        $this->delete(route('personas.rechazar', $solicitud->Id_Usuario))->assertRedirect(route('personas.index'));
        $this->assertDatabaseMissing('usuario', ['Id_Usuario' => $solicitud->Id_Usuario]);
        Notification::assertSentOnDemand(CuentaRechazada::class, function (CuentaRechazada $aviso, array $canales, object $notifiable) use ($solicitud): bool {
            return $notifiable->routes['mail'] === 'luis.perez@itssmt.edu.mx' && $aviso->nombreCompleto === $solicitud->nombreCompleto();
        });

        // Una cuenta ya activa no se rechaza.
        $activa = Usuario::factory()->resguardante()->create();
        $this->delete(route('personas.rechazar', $activa->Id_Usuario))->assertSessionHas('error');
        $this->assertDatabaseHas('usuario', ['Id_Usuario' => $activa->Id_Usuario]);
    }

    public function test_no_avisa_el_rechazo_a_un_correo_sin_verificar(): void
    {
        $sinVerificar = Usuario::factory()->create(['Estatus' => EstatusCuenta::PorVerificar->value]);
        $this->actingAs($this->administrador);

        $this->deleteJson(route('api.v1.personas.rechazar', $sinVerificar->Id_Usuario))
            ->assertOk()
            ->assertJsonPath('correo_enviado', false);

        $this->assertDatabaseMissing('usuario', ['Id_Usuario' => $sinVerificar->Id_Usuario]);
        Notification::assertNothingSent();
    }

    public function test_el_correo_de_rechazo_saluda_por_nombre(): void
    {
        $correo = (new CuentaRechazada('Luis Pérez Soto'))->toMail(new AnonymousNotifiable);
        $html = (string) $correo->render();

        $this->assertSame('Tu solicitud de cuenta no fue aprobada', $correo->subject);
        $this->assertStringContainsString('Hola, Luis Pérez Soto', $html);
        $this->assertStringContainsString('no fue aprobada', $html);
        $this->assertStringContainsString(route('registro.create'), $html);
    }

    public function test_da_de_baja_a_una_persona_con_confirmacion_y_ya_no_puede_entrar(): void
    {
        $persona = Usuario::factory()->resguardante()->create(['Correo_Usuario' => 'ana@itssmt.edu.mx']);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'sesion-de-ana', 'user_id' => $persona->Id_Usuario, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->administrador);

        $this->get(route('personas.index'))
            ->assertSee(route('personas.baja', $persona->Id_Usuario), false)
            ->assertSee('data-confirmar-titulo="¿Estás seguro de dar de baja a '.e($persona->nombreCompleto()).'?"', false)
            ->assertSee('Ya no podrá iniciar sesión');

        $this->patch(route('personas.baja', $persona->Id_Usuario))->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame(EstatusCuenta::Inactivo, $persona->fresh()->estatusCuenta());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-de-ana']);

        auth()->logout();
        $this->post(route('login.store'), ['correo' => 'ana@itssmt.edu.mx', 'contrasena' => 'password'])
            ->assertSessionHasErrors(['correo' => EstatusCuenta::Inactivo->motivoSinAcceso()]);
        $this->assertGuest();
    }

    public function test_reactiva_a_una_persona_dada_de_baja(): void
    {
        $persona = Usuario::factory()->resguardante()->inactivo()->create();
        $this->actingAs($this->administrador);

        $this->get(route('personas.index'))->assertSee(route('personas.reactivar', $persona->Id_Usuario), false);
        $this->patch(route('personas.reactivar', $persona->Id_Usuario))->assertSessionHas('status');

        $this->assertSame(EstatusCuenta::Activo, $persona->fresh()->estatusCuenta());
    }

    public function test_reglas_para_dar_de_baja(): void
    {
        $this->actingAs($this->administrador);

        // Nadie se da de baja a sí mismo.
        $this->patch(route('personas.baja', $this->administrador->Id_Usuario))->assertSessionHasErrors('baja');

        // Si quedan dos administradores, uno puede dar de baja al otro; el último ya no se puede.
        $otroAdministrador = Usuario::factory()->administrador()->create();
        $this->patch(route('personas.baja', $otroAdministrador->Id_Usuario))->assertSessionHasNoErrors();

        $this->actingAs($otroAdministrador->fresh());
        $this->patch(route('personas.baja', $this->administrador->Id_Usuario))->assertSessionHasErrors('baja');

        // Un resguardante no da de baja a nadie.
        $resguardante = Usuario::factory()->resguardante()->create();
        $persona = Usuario::factory()->resguardante()->create();
        $this->actingAs($resguardante);
        $this->get(route('personas.index'))->assertDontSee(route('personas.baja', $persona->Id_Usuario), false);
        $this->patch(route('personas.baja', $persona->Id_Usuario))->assertForbidden();
        $this->patchJson(route('api.v1.personas.baja', $persona->Id_Usuario))->assertForbidden();
        $this->assertSame(EstatusCuenta::Activo, $persona->fresh()->estatusCuenta());
    }

    public function test_la_api_aprueba_y_da_de_baja(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador);

        $this->getJson(route('api.v1.personas.por-aprobar'))->assertOk()->assertJsonPath('data.0.correo', 'luis.perez@itssmt.edu.mx');
        $this->patchJson(route('api.v1.personas.aprobar', $solicitud->Id_Usuario), ['rol' => 'Resguardante'])
            ->assertOk()
            ->assertJsonPath('data.rol', 'Resguardante');
        $this->patchJson(route('api.v1.personas.baja', $solicitud->Id_Usuario))->assertOk();
        $this->patchJson(route('api.v1.personas.reactivar', $solicitud->Id_Usuario))->assertOk();
        $this->patchJson(route('api.v1.personas.reactivar', $solicitud->Id_Usuario))->assertConflict();
    }
}

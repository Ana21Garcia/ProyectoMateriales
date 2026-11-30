<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RecuperarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Notification::fake();
    }

    public function test_la_pagina_de_recuperacion_carga(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Recuperar contraseña')
            ->assertSee('Enviar enlace de recuperación');
    }

    public function test_envia_el_enlace_al_correo_registrado(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@itssmt.edu.mx']);

        $this->post(route('password.email'), ['correo' => 'ana@itssmt.edu.mx'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($usuario, ResetPassword::class, function (ResetPassword $aviso) use ($usuario) {
            $correo = $aviso->toMail($usuario);

            return $correo->subject === 'Recupera tu contraseña · Recursos Materiales'
                && str_contains($correo->actionUrl, route('password.reset', $aviso->token));
        });
    }

    public function test_no_revela_si_el_correo_no_existe(): void
    {
        $this->post(route('password.email'), ['correo' => 'nadie@itssmt.edu.mx'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();

        $this->post(route('password.email'), ['correo' => 'no-es-correo'])->assertSessionHasErrors('correo');
    }

    public function test_restablece_la_contrasena_con_el_enlace(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@itssmt.edu.mx']);
        $this->post(route('password.email'), ['correo' => 'ana@itssmt.edu.mx']);

        Notification::assertSentTo($usuario, ResetPassword::class, function (ResetPassword $aviso) use ($usuario) {
            $this->get(route('password.reset', ['token' => $aviso->token, 'correo' => $usuario->email]))
                ->assertOk()
                ->assertSee('Nueva contraseña')
                ->assertSee($usuario->email);

            $this->post(route('password.update'), [
                'token' => $aviso->token,
                'correo' => $usuario->email,
                'contrasena' => 'nuevaClave123',
                'contrasena_confirmation' => 'nuevaClave123',
            ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

            return true;
        });

        $this->assertTrue(Hash::check('nuevaClave123', $usuario->fresh()->password));
    }

    public function test_rechaza_un_enlace_invalido_o_contrasena_debil(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@itssmt.edu.mx']);

        $this->post(route('password.update'), [
            'token' => 'token-falso',
            'correo' => $usuario->email,
            'contrasena' => 'nuevaClave123',
            'contrasena_confirmation' => 'nuevaClave123',
        ])->assertSessionHasErrors(['correo' => 'El enlace no es válido o ya expiró. Solicita uno nuevo.']);

        $this->post(route('password.update'), [
            'token' => 'token-falso',
            'correo' => $usuario->email,
            'contrasena' => 'corta',
            'contrasena_confirmation' => 'corta',
        ])->assertSessionHasErrors('contrasena');

        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }
}

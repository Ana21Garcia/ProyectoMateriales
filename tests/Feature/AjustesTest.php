<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Repositories\PerfilRepository;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AjustesTest extends TestCase
{
    use RefreshDatabase;

    private const CONTRASENA_ACTUAL = 'materiales2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Storage::fake('local');

        $this->actingAs(Usuario::factory()->create([
            'Nombre_Usuario' => 'María',
            'APaterno_Usuario' => 'López',
            'AMaterno_Responsable' => 'Hernández',
            'Correo_Usuario' => 'maria.lopez@itssmt.edu.mx',
            'Contra_Usuario' => self::CONTRASENA_ACTUAL,
        ]));
    }

    public function test_la_pagina_de_ajustes_y_el_menu_cargan(): void
    {
        $this->get(route('movimientos.index'))
            ->assertOk()
            ->assertSee('Ajustes de cuenta')
            ->assertSee('Cerrar sesión');

        $this->get(route('ajustes.index'))
            ->assertOk()
            ->assertSee('Mi perfil')
            ->assertSee('María López Hernández')
            ->assertSee('href="'.route('ajustes.editar').'"', false);

        $this->get(route('ajustes.editar'))
            ->assertOk()
            ->assertSee('Foto de perfil')
            ->assertSee('Datos de la cuenta')
            ->assertSee('Cambiar contraseña');
    }

    public function test_cambia_la_contrasena(): void
    {
        $this->put(route('ajustes.contrasena'), [
            'contrasena_actual' => self::CONTRASENA_ACTUAL,
            'contrasena' => 'NuevaClave123$',
            'contrasena_confirmation' => 'NuevaClave123$',
        ])->assertRedirect(route('ajustes.editar'))->assertSessionHasNoErrors();

        $this->assertTrue(app(PerfilRepository::class)->verificarContrasena('NuevaClave123$'));
    }

    public function test_valida_el_cambio_de_contrasena(): void
    {
        $this->put(route('ajustes.contrasena'), [
            'contrasena_actual' => 'incorrecta1',
            'contrasena' => 'NuevaClave123$',
            'contrasena_confirmation' => 'NuevaClave123$',
        ])->assertSessionHasErrorsIn('contrasena', 'contrasena_actual');

        $this->put(route('ajustes.contrasena'), [
            'contrasena_actual' => self::CONTRASENA_ACTUAL,
            'contrasena' => 'NuevaClave123$',
            'contrasena_confirmation' => 'otraClave123',
        ])->assertSessionHasErrorsIn('contrasena', 'contrasena');

        $this->put(route('ajustes.contrasena'), [
            'contrasena_actual' => self::CONTRASENA_ACTUAL,
            'contrasena' => 'corta',
            'contrasena_confirmation' => 'corta',
        ])->assertSessionHasErrorsIn('contrasena', 'contrasena');

        $this->assertTrue(app(PerfilRepository::class)->verificarContrasena(self::CONTRASENA_ACTUAL));
    }

    public function test_cambia_y_quita_la_foto_de_perfil(): void
    {
        $this->post(route('ajustes.foto'), ['foto' => UploadedFile::fake()->image('yo.jpg')])
            ->assertRedirect(route('ajustes.editar'));

        $archivos = Storage::disk('local')->files('fotos-perfil');
        $this->assertCount(1, $archivos);
        $this->assertDatabaseHas('usuario', ['Correo_Usuario' => 'maria.lopez@itssmt.edu.mx', 'Foto_Usuario' => $archivos[0]]);
        $this->get(route('ajustes.index'))->assertSee(route('ajustes.foto.ver'));
        $this->get(route('ajustes.foto.ver'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // La foto se conserva al cerrar e iniciar sesión otra vez.
        $usuario = auth()->user();
        $this->flushSession();
        auth()->logout();
        $this->actingAs($usuario->fresh());
        $this->get(route('ajustes.foto.ver'))->assertOk();

        // Al cambiarla se borra la anterior.
        $this->post(route('ajustes.foto'), ['foto' => UploadedFile::fake()->image('nueva.png')]);
        $this->assertCount(1, Storage::disk('local')->files('fotos-perfil'));

        $this->delete(route('ajustes.foto.eliminar'))->assertRedirect(route('ajustes.editar'));
        $this->assertCount(0, Storage::disk('local')->files('fotos-perfil'));
        $this->assertDatabaseHas('usuario', ['Correo_Usuario' => 'maria.lopez@itssmt.edu.mx', 'Foto_Usuario' => null]);
    }

    public function test_rechaza_archivos_que_no_son_imagen(): void
    {
        $this->post(route('ajustes.foto'), ['foto' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrorsIn('foto', 'foto');
    }
}

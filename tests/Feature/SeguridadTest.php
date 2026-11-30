<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_todas_las_paginas_envian_cabeceras_de_seguridad(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_las_paginas_con_sesion_no_se_guardan_en_el_navegador(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $cacheControl = $this->get(route('resguardos.index'))->assertOk()->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_las_fotos_son_privadas_y_piden_sesion(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(Usuario::factory()->create());

        $this->post(route('resguardos.store'), [
            'id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-30', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->image('proyector.jpg'),
        ]);

        $this->assertCount(1, Storage::disk('local')->files('fotos-resguardos'));
        $this->assertCount(0, Storage::disk('public')->allFiles());
        $this->get(route('resguardos.foto', 6))->assertOk();

        auth()->logout();
        $this->get(route('resguardos.foto', 6))->assertRedirect(route('login'));
    }

    public function test_limita_las_consultas_por_minuto(): void
    {
        $this->actingAs(Usuario::factory()->create());

        for ($i = 0; $i < 120; $i++) {
            $this->get(route('ajustes.foto.ver'));
        }

        $this->get(route('ajustes.foto.ver'))->assertTooManyRequests();
    }
}

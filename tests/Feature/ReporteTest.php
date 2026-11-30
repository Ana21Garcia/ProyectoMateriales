<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo: los 5 resguardos los registró María López (usuario 1).
     */
    protected bool $seed = true;

    private Usuario $maria;

    private Usuario $anne;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Storage::fake('local');

        $this->maria = Usuario::query()->findOrFail(1);
        $this->anne = Usuario::factory()->create(['Correo_Usuario' => 'anne@itssmt.edu.mx']);
    }

    public function test_cada_usuario_solo_ve_sus_resguardos(): void
    {
        $this->actingAs($this->maria)->get(route('resguardos.index'))->assertSee('RES-2026-0001');

        $this->actingAs($this->anne);
        $this->get(route('resguardos.index'))->assertOk()->assertDontSee('RES-2026-0001');

        $this->get(route('resguardos.show', 1))->assertNotFound();
        $this->get(route('resguardos.edit', 1))->assertNotFound();
        $this->get(route('resguardos.reporte', 1))->assertNotFound();
        $this->delete(route('resguardos.destroy', 1))->assertNotFound();
        $this->assertDatabaseHas('resguardo', ['Folio_Resguardo' => 1]);
    }

    public function test_un_resguardo_nuevo_solo_lo_ve_quien_lo_registro(): void
    {
        $this->actingAs($this->anne)->post(route('resguardos.store'), [
            'id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-30', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->image('proyector.jpg'),
        ])->assertRedirect(route('resguardos.show', 6));

        $this->assertDatabaseHas('resguardo', ['Folio_Resguardo' => 6, 'Id_Usuario_Registro' => $this->anne->Id_Usuario]);
        $this->get(route('resguardos.index'))->assertSee('RES-2026-0006')->assertDontSee('RES-2026-0001');

        $this->actingAs($this->maria);
        $this->get(route('resguardos.index'))->assertDontSee('RES-2026-0006');
        $this->get(route('resguardos.show', 6))->assertNotFound();
        $this->get(route('resguardos.foto', 6))->assertNotFound();
    }

    public function test_descarga_el_reporte_de_un_movimiento(): void
    {
        $respuesta = $this->actingAs($this->anne)->get(route('movimientos.reporte', 2))->assertOk();

        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('reporte-movimiento-2.pdf', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        $this->get(route('movimientos.reporte', 999))->assertNotFound();
    }

    public function test_descarga_el_reporte_general_de_los_movimientos_elegidos(): void
    {
        $this->actingAs($this->anne)->get(route('movimientos.index'))
            ->assertSee('Reporte general')
            ->assertSee('name="ids[]" value="2"', false);

        $respuesta = $this->get(route('movimientos.reporte.general', ['ids' => [1, 2, 5]]))->assertOk();

        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_el_reporte_general_pide_al_menos_un_registro(): void
    {
        $this->actingAs($this->anne)
            ->from(route('movimientos.index'))
            ->get(route('movimientos.reporte.general'))
            ->assertRedirect(route('movimientos.index'))
            ->assertSessionHasErrors(['ids' => 'Selecciona al menos un registro para generar el reporte.']);
    }

    public function test_descarga_el_reporte_de_un_resguardo_con_su_foto(): void
    {
        $this->actingAs($this->maria);
        $this->put(route('resguardos.update', 1), [
            'id_mueble' => 1, 'id_usuario' => 1, 'id_ubi' => 1, 'fech_resguardo' => '2026-01-12', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->image('escritorio.jpg'),
        ]);

        $respuesta = $this->get(route('resguardos.reporte', 1))->assertOk();

        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('resguardo-RES-2026-0001.pdf', $respuesta->headers->get('Content-Disposition'));
    }

    public function test_el_reporte_general_de_resguardos_solo_incluye_los_propios(): void
    {
        $this->actingAs($this->maria)
            ->get(route('resguardos.reporte.general', ['ids' => [1, 2, 3]]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Anne no tiene esos resguardos: el reporte no se genera.
        $this->actingAs($this->anne)
            ->from(route('resguardos.index'))
            ->get(route('resguardos.reporte.general', ['ids' => [1, 2, 3]]))
            ->assertRedirect(route('resguardos.index'))
            ->assertSessionHas('error');
    }
}

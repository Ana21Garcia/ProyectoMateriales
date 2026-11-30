<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResguardoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Carga los datos de ejemplo (InventarioEjemploSeeder) antes de cada prueba.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        // Los resguardos de ejemplo los registró María López (usuario 1).
        $this->actingAs(Usuario::query()->findOrFail(1));
    }

    public function test_las_vistas_de_resguardos_cargan(): void
    {
        $this->get(route('resguardos.index'))->assertOk()->assertSee('RES-2026-0001');
        $this->get(route('resguardos.index', ['buscar' => 'proyector']))->assertOk()->assertDontSee('RES-2026-0001');
        $this->get(route('resguardos.create'))->assertOk()->assertSee('RES-2026-0006');
        $this->get(route('resguardos.show', 1))->assertOk()->assertSee('Escritorio ejecutivo');
        $this->get(route('resguardos.edit', 1))->assertOk();
    }

    public function test_crea_actualiza_y_elimina_un_resguardo(): void
    {
        $this->post(route('resguardos.store'), [
            'id_mueble' => 4,
            'id_usuario' => 3,
            'id_ubi' => 5,
            'fech_resguardo' => '2026-11-26',
            'estado_resguardo' => 'activo',
        ])->assertRedirect(route('resguardos.show', 6));

        $this->get(route('resguardos.show', 6))->assertSee('RES-2026-0006')->assertSee('Proyector');

        $this->put(route('resguardos.update', 6), [
            'id_mueble' => 4,
            'id_usuario' => 2,
            'id_ubi' => 5,
            'fech_resguardo' => '2026-11-26',
            'estado_resguardo' => 'liberado',
        ])->assertRedirect(route('resguardos.show', 6));

        $this->get(route('resguardos.show', 6))->assertSee('Liberado')->assertSee('Jorge');

        $this->delete(route('resguardos.destroy', 6))->assertRedirect(route('resguardos.index'));
        $this->get(route('resguardos.show', 6))->assertNotFound();
    }

    public function test_un_mueble_solo_tiene_un_resguardo_activo(): void
    {
        // El mueble 1 ya tiene el resguardo activo RES-2026-0001.
        $this->post(route('resguardos.store'), [
            'id_mueble' => 1, 'id_usuario' => 2, 'id_ubi' => 1, 'fech_resguardo' => '2026-11-26', 'estado_resguardo' => 'activo',
        ])->assertSessionHasErrors('id_mueble');

        // Editar el mismo resguardo sí se permite.
        $this->put(route('resguardos.update', 1), [
            'id_mueble' => 1, 'id_usuario' => 2, 'id_ubi' => 1, 'fech_resguardo' => '2026-11-26', 'estado_resguardo' => 'activo',
        ])->assertSessionHasNoErrors();
    }

    public function test_guarda_muestra_reemplaza_y_quita_la_foto_del_mueble(): void
    {
        Storage::fake('local');
        $datos = ['id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-26', 'estado_resguardo' => 'activo'];

        $this->get(route('resguardos.show', 1))->assertOk()->assertSee('Sin foto del mueble');

        $this->post(route('resguardos.store'), [...$datos, 'foto_resguardo' => UploadedFile::fake()->image('proyector.jpg')])
            ->assertRedirect(route('resguardos.show', 6));

        $primera = Storage::disk('local')->files('fotos-resguardos');
        $this->assertCount(1, $primera);
        $this->get(route('resguardos.show', 6))->assertSee(route('resguardos.foto', 6))->assertSee('Ver en grande');
        $this->get(route('resguardos.foto', 6))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('resguardos.edit', 6))->assertSee(route('resguardos.foto', 6))->assertSee('Quitar la foto actual');

        // Editar sin elegir foto conserva la actual.
        $this->put(route('resguardos.update', 6), $datos)->assertSessionHasNoErrors();
        $this->assertSame($primera, Storage::disk('local')->files('fotos-resguardos'));

        // Una foto nueva reemplaza y borra la anterior.
        $this->put(route('resguardos.update', 6), [...$datos, 'foto_resguardo' => UploadedFile::fake()->image('nueva.png')]);
        $segunda = Storage::disk('local')->files('fotos-resguardos');
        $this->assertCount(1, $segunda);
        $this->assertNotSame($primera, $segunda);

        $this->put(route('resguardos.update', 6), [...$datos, 'quitar_foto' => '1']);
        $this->assertCount(0, Storage::disk('local')->files('fotos-resguardos'));
        $this->get(route('resguardos.show', 6))->assertSee('Sin foto del mueble');
    }

    public function test_al_eliminar_el_resguardo_se_borra_su_foto(): void
    {
        Storage::fake('local');

        $this->post(route('resguardos.store'), [
            'id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-26', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->image('proyector.jpg'),
        ]);

        $this->delete(route('resguardos.destroy', 6));
        $this->assertCount(0, Storage::disk('local')->files('fotos-resguardos'));
    }

    public function test_rechaza_una_foto_que_no_es_imagen(): void
    {
        $this->post(route('resguardos.store'), [
            'id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-26', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['foto_resguardo' => 'El archivo debe ser una imagen.']);
    }

    public function test_valida_campos_requeridos(): void
    {
        $this->post(route('resguardos.store'), [])
            ->assertSessionHasErrors(['id_mueble', 'id_usuario', 'id_ubi', 'fech_resguardo', 'estado_resguardo']);
    }
}

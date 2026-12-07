<?php

namespace Tests\Feature;

use App\Models\FacturaMueble;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MuebleTest extends TestCase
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
        Storage::fake('local');
        $this->actingAs(Usuario::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return [
            'codigo_mueble' => 'its-mob-0300',
            'nombre_mueble' => 'Mesa de juntas',
            'categoria' => 'Mobiliario',
            'marca_mueble' => 'Offiho',
            'modelo_mueble' => 'MJ-240',
            'descripcion_mueble' => 'Mesa para 10 personas',
            'descri_ubicacion' => 'Sala de juntas',
            'id_area' => 2,
            'id_usuario' => 4,
            'estado_mueble' => 'Bueno',
            'piezas' => 3,
            ...$cambios,
        ];
    }

    public function test_las_vistas_de_muebles_cargan(): void
    {
        $this->get(route('muebles.index'))->assertOk()->assertSee('ITS-MOB-0001')->assertSee('Escritorio ejecutivo');
        $this->get(route('muebles.index', ['buscar' => 'dell']))->assertSee('Computadora de escritorio')->assertDontSee('Escritorio ejecutivo');
        $this->get(route('muebles.index', ['estado' => 'Baja']))->assertSee('Impresora multifuncional')->assertDontSee('Escritorio ejecutivo');

        $this->get(route('muebles.create'))->assertOk()->assertSee('Facturas de compra')->assertSee('Ricardo Torres');
        $this->get(route('muebles.show', 1))->assertOk()->assertSee('RES-2026-0001')->assertSee('En resguardo');
        $this->get(route('muebles.edit', 1))->assertOk()->assertSee('ITS-MOB-0001');

        // Un mueble dado de baja no cambia de estado desde el formulario.
        $this->get(route('muebles.edit', 7))->assertSee('El mueble fue dado de baja')->assertDontSee('name="estado_mueble"', false);
    }

    public function test_registra_un_mueble_con_sus_facturas(): void
    {
        $this->post(route('muebles.store'), $this->datosValidos([
            'facturas' => [
                UploadedFile::fake()->create('factura-a10234.pdf', 300, 'application/pdf'),
                UploadedFile::fake()->image('ticket.png'),
            ],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('muebles.show', 8));

        $this->assertDatabaseHas('mueble', [
            'Id_Mueble' => 8, 'Codigo_Mueble' => 'ITS-MOB-0300', 'Modelo_Mueble' => 'MJ-240', 'Estado_Mueble' => 'Bueno', 'Id_Area' => 2,
        ]);
        $this->assertDatabaseHas('inventario', ['Id_Mueble' => 8, 'Cantidad_Inven' => 3, 'Estado_Inven' => 'Disponible']);
        $this->assertDatabaseHas('factura_mueble', ['Id_Mueble' => 8, 'Nombre_Original' => 'factura-a10234.pdf', 'Tipo_Mime' => 'application/pdf']);
        $this->assertDatabaseHas('factura_mueble', ['Id_Mueble' => 8, 'Nombre_Original' => 'ticket.png']);
        $this->assertCount(2, Storage::disk('local')->files('facturas-muebles/8'));

        $this->get(route('muebles.show', 8))->assertSee('factura-a10234.pdf')->assertSee('ticket.png');
    }

    public function test_muestra_la_factura_solo_con_sesion(): void
    {
        $this->post(route('muebles.store'), $this->datosValidos(['facturas' => [UploadedFile::fake()->image('ticket.jpg')]]));
        $factura = FacturaMueble::query()->firstOrFail();

        $this->get(route('muebles.facturas.ver', [8, $factura->Id_Factura]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // La factura debe pertenecer al mueble de la ruta.
        $this->get(route('muebles.facturas.ver', [1, $factura->Id_Factura]))->assertNotFound();

        auth()->logout();
        $this->get(route('muebles.facturas.ver', [8, $factura->Id_Factura]))->assertRedirect(route('login'));
    }

    public function test_limita_las_facturas_a_dos_por_mueble(): void
    {
        $this->post(route('muebles.store'), $this->datosValidos([
            'facturas' => [
                UploadedFile::fake()->image('uno.jpg'),
                UploadedFile::fake()->image('dos.jpg'),
                UploadedFile::fake()->image('tres.jpg'),
            ],
        ]))->assertSessionHasErrors(['facturas' => 'Cada mueble puede tener como máximo 2 facturas. Elimina una antes de subir otra.']);

        $this->assertDatabaseMissing('mueble', ['Codigo_Mueble' => 'ITS-MOB-0300']);

        // Con una factura guardada solo queda un lugar.
        $this->post(route('muebles.store'), $this->datosValidos(['facturas' => [UploadedFile::fake()->image('uno.jpg')]]));

        $this->put(route('muebles.update', 8), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->image('dos.jpg'), UploadedFile::fake()->image('tres.jpg')],
        ]))->assertSessionHasErrors('facturas');

        $this->put(route('muebles.update', 8), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->image('dos.jpg')],
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('factura_mueble', 2);
        $this->get(route('muebles.edit', 8))->assertSee('ya tiene 2 facturas')->assertDontSee('name="facturas[]"', false);
    }

    public function test_valida_el_formato_y_el_peso_de_las_facturas(): void
    {
        $this->post(route('muebles.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->create('factura.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
        ]))->assertSessionHasErrors('facturas.0');

        $this->post(route('muebles.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')],
        ]))->assertSessionHasErrors('facturas.0');

        $this->post(route('muebles.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->create('escaneo.pdf', FacturaMueble::PESO_MAXIMO_KB + 1, 'application/pdf')],
        ]))->assertSessionHasErrors(['facturas.0' => 'Cada factura debe pesar como máximo 5 MB.']);

        $this->assertDatabaseCount('factura_mueble', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_elimina_una_factura(): void
    {
        $this->post(route('muebles.store'), $this->datosValidos(['facturas' => [UploadedFile::fake()->image('ticket.jpg')]]));
        $factura = FacturaMueble::query()->firstOrFail();

        $this->delete(route('muebles.facturas.eliminar', [8, $factura->Id_Factura]))->assertSessionHas('status');

        $this->assertDatabaseCount('factura_mueble', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_valida_los_datos_del_mueble(): void
    {
        $this->post(route('muebles.store'), [])
            ->assertSessionHasErrors(['codigo_mueble', 'nombre_mueble', 'categoria', 'id_area', 'estado_mueble', 'piezas']);

        $this->post(route('muebles.store'), $this->datosValidos([
            'codigo_mueble' => 'ITS-MOB-0001',
            'id_area' => 99,
            'estado_mueble' => 'Baja', // Solo la asigna un movimiento de baja.
            'piezas' => -1,
        ]))->assertSessionHasErrors(['codigo_mueble', 'id_area', 'estado_mueble', 'piezas']);
    }

    public function test_edita_un_mueble_sin_cambiar_el_estado_de_uno_dado_de_baja(): void
    {
        $this->put(route('muebles.update', 7), $this->datosValidos([
            'codigo_mueble' => 'ITS-COM-0150', 'nombre_mueble' => 'Impresora HP', 'id_area' => 7, 'estado_mueble' => null,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('muebles.show', 7));

        $this->assertDatabaseHas('mueble', ['Id_Mueble' => 7, 'Nombre_Mueble' => 'Impresora HP', 'Estado_Mueble' => 'Baja']);
        $this->assertDatabaseMissing('inventario', ['Id_Mueble' => 7]);

        $this->put(route('muebles.update', 1), $this->datosValidos(['codigo_mueble' => 'ITS-COM-0150']))
            ->assertSessionHasErrors('codigo_mueble');
    }

    public function test_solo_elimina_muebles_sin_historial(): void
    {
        $this->delete(route('muebles.destroy', 1))->assertSessionHas('error');
        $this->assertDatabaseHas('mueble', ['Id_Mueble' => 1]);

        $this->post(route('muebles.store'), $this->datosValidos(['facturas' => [UploadedFile::fake()->image('ticket.jpg')]]));

        $this->delete(route('muebles.destroy', 8))->assertRedirect(route('muebles.index'));

        $this->assertDatabaseMissing('mueble', ['Id_Mueble' => 8]);
        $this->assertDatabaseMissing('inventario', ['Id_Mueble' => 8]);
        $this->assertDatabaseCount('factura_mueble', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }
}

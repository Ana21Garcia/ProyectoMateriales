<?php

namespace Tests\Feature;

use App\Models\FacturaMueble;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IngresoTest extends TestCase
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
        $this->actingAs(Usuario::factory()->administrador()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return [
            'nombre_mueble' => 'Pizarrón blanco',
            'codigo_mueble' => 'ITS-MOB-0200',
            'categoria' => 'Mobiliario',
            'marca_mueble' => 'Alfra',
            'id_area' => 5,
            'id_usuario' => 3,
            'fecha_ingreso' => '2026-12-01',
            'precio' => '1850.50',
            'procedencia_ingreso' => 'Compra directa',
            'factura_ingreso' => 'A-10234',
            ...$cambios,
        ];
    }

    public function test_las_vistas_de_ingresos_cargan(): void
    {
        $this->get(route('movimientos.index'))->assertSee('href="'.route('ingresos.index').'"', false);

        $this->get(route('ingresos.index'))->assertOk()->assertSee('No hay ingresos');
        $this->get(route('ingresos.create'))->assertOk()->assertSee('Aula B-12')->assertSee('Laura Sánchez');
    }

    public function test_registra_un_ingreso_pendiente_con_su_mueble(): void
    {
        $respuesta = $this->post(route('ingresos.store'), $this->datosValidos());

        $respuesta->assertSessionHasNoErrors()->assertRedirect(route('ingresos.show', 1));

        $this->assertDatabaseHas('mueble', [
            'Codigo_Mueble' => 'ITS-MOB-0200', 'Nombre_Mueble' => 'Pizarrón blanco',
            'Estado_Mueble' => 'En revisión', 'Id_Area' => 5, 'Id_Usuario' => 3,
        ]);
        $this->assertDatabaseHas('ingreso', [
            'Id_Ingreso' => 1, 'Estatus' => 'Pendiente', 'Precio' => 1850.50, 'Id_Usuario' => 3, 'Factura_Ingreso' => 'A-10234',
        ]);

        $this->get(route('ingresos.index'))->assertSee('Pizarrón blanco')->assertSee('Pendiente de aprobación');
        $this->get(route('ingresos.index', ['buscar' => 'A-10234']))->assertSee('Pizarrón blanco');
        $this->get(route('ingresos.index', ['estado' => 'Aprobado']))->assertDontSee('Pizarrón blanco');
        $this->get(route('ingresos.show', 1))->assertOk()->assertSee('ITS-MOB-0200')->assertSee('Aprobar');
    }

    public function test_valida_los_datos_del_ingreso(): void
    {
        $this->post(route('ingresos.store'), [])
            ->assertSessionHasErrors(['nombre_mueble', 'codigo_mueble', 'categoria', 'id_area', 'id_usuario', 'fecha_ingreso']);

        $this->post(route('ingresos.store'), $this->datosValidos([
            'codigo_mueble' => 'ITS-MOB-0001', // Ya existe en los datos de ejemplo.
            'id_area' => 99,
            'precio' => '-5',
            'fecha_ingreso' => now()->addDay()->toDateString(),
        ]))->assertSessionHasErrors(['codigo_mueble', 'id_area', 'precio', 'fecha_ingreso']);

        $this->assertDatabaseCount('ingreso', 0);
    }

    public function test_aprobar_un_ingreso_pasa_el_mueble_al_inventario(): void
    {
        $this->post(route('ingresos.store'), $this->datosValidos());

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Aprobado'])->assertSessionHas('status');

        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Aprobado']);
        $this->assertDatabaseMissing('ingreso', ['Id_Ingreso' => 1, 'FechaVal_Ingreso' => null]);
        $this->assertDatabaseHas('mueble', ['Codigo_Mueble' => 'ITS-MOB-0200', 'Estado_Mueble' => 'Bueno']);

        // Un ingreso revisado ya no se puede cambiar.
        $this->patch(route('ingresos.estado', 1), ['estado' => 'Rechazado'])->assertSessionHas('error');
        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Aprobado']);
        $this->get(route('ingresos.show', 1))->assertDontSee('<button type="submit" class="btn btn-danger">Rechazar</button>', false);
    }

    public function test_rechazar_un_ingreso_da_de_baja_el_mueble(): void
    {
        $this->post(route('ingresos.store'), $this->datosValidos());

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Pendiente'])->assertSessionHasErrors('estado');

        $this->patch(route('ingresos.estado', 1), ['estado' => 'Rechazado'])->assertSessionHas('status');

        $this->assertDatabaseHas('ingreso', ['Id_Ingreso' => 1, 'Estatus' => 'Rechazado']);
        $this->assertDatabaseHas('mueble', ['Codigo_Mueble' => 'ITS-MOB-0200', 'Estado_Mueble' => 'Baja']);
    }

    public function test_sube_el_archivo_de_la_factura_con_el_ingreso(): void
    {
        Storage::fake('local');

        $this->get(route('ingresos.create'))->assertSee('Archivo de la factura o recibo')->assertSee('data-zona-archivos', false);

        $this->post(route('ingresos.store'), $this->datosValidos([
            'facturas' => [
                UploadedFile::fake()->create('factura-A10234.pdf', 200, 'application/pdf'),
                UploadedFile::fake()->image('recibo.jpg'),
            ],
        ]))->assertSessionHasNoErrors();

        // Se guardan como facturas de compra del mueble que entró con el ingreso.
        $this->assertDatabaseHas('factura_mueble', ['Id_Mueble' => 8, 'Nombre_Original' => 'factura-A10234.pdf', 'Tipo_Mime' => 'application/pdf']);
        $this->assertDatabaseHas('factura_mueble', ['Id_Mueble' => 8, 'Nombre_Original' => 'recibo.jpg']);
        $this->assertCount(2, Storage::disk('local')->files('facturas-muebles/8'));

        $factura = FacturaMueble::query()->where('Nombre_Original', 'factura-A10234.pdf')->firstOrFail();

        $this->get(route('ingresos.show', 1))
            ->assertSee('factura-A10234.pdf')
            ->assertSee('recibo.jpg')
            ->assertSee(route('muebles.facturas.ver', [8, $factura->Id_Factura]));
        $this->get(route('muebles.show', 8))->assertSee('factura-A10234.pdf');
        $this->get(route('muebles.facturas.ver', [8, $factura->Id_Factura]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_valida_los_archivos_de_la_factura(): void
    {
        Storage::fake('local');

        $this->post(route('ingresos.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.jpg'), UploadedFile::fake()->image('tres.jpg')],
        ]))->assertSessionHasErrors('facturas');

        $this->post(route('ingresos.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->create('factura.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
        ]))->assertSessionHasErrors('facturas.0');

        $this->post(route('ingresos.store'), $this->datosValidos([
            'facturas' => [UploadedFile::fake()->create('escaneo.pdf', FacturaMueble::PESO_MAXIMO_KB + 1, 'application/pdf')],
        ]))->assertSessionHasErrors(['facturas.0' => 'Cada archivo de la factura debe pesar como máximo 5 MB.']);

        // Si los archivos no son válidos no se registra nada.
        $this->assertDatabaseCount('ingreso', 0);
        $this->assertDatabaseMissing('mueble', ['Codigo_Mueble' => 'ITS-MOB-0200']);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_el_ingreso_sin_archivo_ofrece_subirlo_desde_el_mueble(): void
    {
        $this->post(route('ingresos.store'), $this->datosValidos());

        $this->get(route('ingresos.show', 1))
            ->assertSee('Sin archivo.')
            ->assertSee('href="'.route('muebles.edit', 8).'"', false);
    }

    public function test_los_ingresos_requieren_sesion(): void
    {
        auth()->logout();

        $this->get(route('ingresos.index'))->assertRedirect(route('login'));
        $this->get(route('personas.index'))->assertRedirect(route('login'));
        $this->get(route('inventario.index'))->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Buscador de facturas escaneadas por el nombre con que se guardó el archivo.
 */
class BuscarFacturasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        Storage::fake('local');
        $this->actingAs(Usuario::factory()->create());

        // Dos facturas escaneadas del mueble 1 y una imagen del mueble 4.
        $this->subirFacturas(1, [
            UploadedFile::fake()->create('Factura A-10234 Muebles del Norte.pdf', 120, 'application/pdf'),
            UploadedFile::fake()->create('Factura B-778 Papelería.pdf', 80, 'application/pdf'),
        ]);
        $this->subirFacturas(4, [UploadedFile::fake()->image('Ticket proyector.jpg')]);
    }

    public function test_busca_por_el_nombre_del_archivo_escaneado(): void
    {
        $this->get(route('muebles.index'))->assertSee(route('muebles.facturas.index'), false);

        $this->get(route('muebles.facturas.index'))
            ->assertOk()
            ->assertSee('Factura A-10234 Muebles del Norte.pdf')
            ->assertSee('Ticket proyector.jpg');

        // Todas las palabras deben aparecer, en cualquier orden.
        $this->get(route('muebles.facturas.index', ['buscar' => 'norte a-10234']))
            ->assertOk()
            ->assertSee('Factura A-10234 Muebles del Norte.pdf')
            ->assertDontSee('Factura B-778 Papelería.pdf')
            ->assertDontSee('Ticket proyector.jpg');

        $this->get(route('muebles.facturas.index', ['buscar' => 'no existe']))
            ->assertSee('No hay facturas que coincidan con «no existe».');
    }

    public function test_encuentra_las_facturas_por_el_mueble_y_filtra_por_tipo(): void
    {
        $this->get(route('muebles.facturas.index', ['buscar' => 'ITS-MOB-0001']))
            ->assertSee('Factura B-778 Papelería.pdf')
            ->assertDontSee('Ticket proyector.jpg');

        $this->get(route('muebles.facturas.index', ['tipo' => 'imagen']))
            ->assertSee('Ticket proyector.jpg')
            ->assertDontSee('Factura B-778 Papelería.pdf');

        $this->get(route('muebles.facturas.index', ['tipo' => 'exe']))->assertSessionHasErrors('tipo');
    }

    public function test_limpiar_solo_aparece_al_buscar_texto_y_conserva_el_tipo(): void
    {
        $this->get(route('muebles.facturas.index', ['tipo' => 'pdf']))
            ->assertOk()
            ->assertDontSee('Limpiar');

        $this->get(route('muebles.facturas.index', ['buscar' => 'Factura', 'tipo' => 'pdf']))
            ->assertSee('Limpiar')
            ->assertSee('href="'.route('muebles.facturas.index', ['tipo' => 'pdf']).'"', false);
    }

    public function test_la_api_tambien_busca_facturas(): void
    {
        $this->getJson(route('api.v1.facturas.index', ['buscar' => 'papelería']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Factura B-778 Papelería.pdf')
            ->assertJsonPath('data.0.mueble.codigo', 'ITS-MOB-0001');

        $this->getJson(route('api.v1.facturas.index', ['buscar' => ['x']]))->assertJsonValidationErrors('buscar');
    }

    /**
     * @param  list<UploadedFile>  $facturas
     */
    private function subirFacturas(int $mueble, array $facturas): void
    {
        $datos = $this->get(route('muebles.edit', $mueble))->viewData('mueble');

        $this->put(route('muebles.update', $mueble), [
            'codigo_mueble' => $datos->Codigo_Mueble,
            'nombre_mueble' => $datos->Nombre_Mueble,
            'categoria' => $datos->Categoria ?? 'Mobiliario',
            'id_area' => $datos->Id_Area,
            'estado_mueble' => in_array($datos->Estado_Mueble, ['Bueno', 'Regular', 'Malo'], true) ? $datos->Estado_Mueble : 'Bueno',
            'piezas' => $datos->inventario?->Cantidad_Inven ?? 1,
            'facturas' => $facturas,
        ])->assertSessionHasNoErrors();
    }
}

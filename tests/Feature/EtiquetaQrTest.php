<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Etiquetas con código QR para pegar en los muebles.
 */
class EtiquetaQrTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Usuario::factory()->create());
    }

    public function test_la_ficha_del_mueble_muestra_su_qr(): void
    {
        $this->get(route('muebles.show', 1))
            ->assertOk()
            ->assertSee('Etiqueta QR')
            ->assertSee('<svg', false)
            ->assertSee(route('muebles.etiquetas', ['ids' => [1]]), false)
            ->assertSee(route('muebles.qr', 1), false);
    }

    public function test_descarga_el_qr_en_svg(): void
    {
        $respuesta = $this->get(route('muebles.qr', 1))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->assertStringContainsString('qr-ITS-MOB-0001.svg', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('<svg', $respuesta->getContent());

        $this->get(route('muebles.qr', 999))->assertNotFound();
    }

    public function test_imprime_las_etiquetas_de_los_muebles_elegidos(): void
    {
        $this->get(route('muebles.index'))
            ->assertOk()
            ->assertSee('Etiquetas QR')
            ->assertSee('name="ids[]" value="1" form="etiquetas-muebles"', false);

        $this->get(route('muebles.etiquetas', ['ids' => [1, 4]]))
            ->assertOk()
            ->assertSee('Etiquetas QR (2)')
            ->assertSee('ITS-MOB-0001')
            ->assertSee('Escritorio ejecutivo')
            ->assertSee('Proyector')
            ->assertSee('data-tema="claro"', false);
    }

    public function test_descarga_las_etiquetas_en_pdf(): void
    {
        $this->get(route('muebles.etiquetas', ['ids' => [1, 2]]))
            ->assertSee(route('muebles.etiquetas.pdf', ['ids' => [1, 2]]));
        $this->get(route('muebles.show', 1))
            ->assertSee(route('muebles.etiquetas.pdf', ['ids' => [1]]), false);

        $respuesta = $this->get(route('muebles.etiquetas.pdf', ['ids' => [1, 2]]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=etiquetas-qr-'.now()->format('Y-m-d').'.pdf');

        $pdf = $respuesta->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringNotContainsString('data:image/svg+xml', $pdf);

        $this->get(route('muebles.etiquetas.pdf'))->assertSessionHasErrors('ids');
        $this->get(route('muebles.etiquetas.pdf', ['ids' => [9999]]))->assertNotFound();
    }

    public function test_valida_la_seleccion_de_etiquetas(): void
    {
        $this->get(route('muebles.etiquetas'))->assertSessionHasErrors('ids');
        $this->get(route('muebles.etiquetas', ['ids' => ['uno']]))->assertSessionHasErrors('ids.0');
        $this->get(route('muebles.etiquetas', ['ids' => [9999]]))->assertNotFound();

        auth()->logout();
        $this->get(route('muebles.qr', 1))->assertRedirect(route('login'));
    }
}

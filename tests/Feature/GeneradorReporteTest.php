<?php

namespace Tests\Feature;

use App\Models\ReporteGuardado;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class GeneradorReporteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo: los resguardos los registró María López (usuario 1).
     */
    protected bool $seed = true;

    private Usuario $maria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->maria = Usuario::query()->findOrFail(1);
        $this->actingAs($this->maria);
    }

    /**
     * @return array<string, mixed>
     */
    private function parametros(array $cambios = []): array
    {
        return [
            'modulo' => 'movimientos',
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'columnas' => ['id', 'fecha', 'mueble', 'tipo', 'estado'],
            ...$cambios,
        ];
    }

    public function test_la_pagina_del_generador_carga_y_esta_en_el_menu(): void
    {
        $this->get(route('movimientos.index'))->assertSee('href="'.route('reportes.index').'"', false);

        $this->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('Generador de reportes')
            ->assertSee('Datos que incluye el reporte')
            ->assertSee('Mis reportes guardados');
    }

    public function test_la_vista_previa_respeta_periodo_y_columnas(): void
    {
        $this->post(route('reportes.vista-previa'), $this->parametros())
            ->assertOk()
            ->assertSee('Del 01/11/2026 al 30/11/2026 · 3 registro(s)')
            ->assertSee('Proyector')
            ->assertSee('Silla ergonómica')
            ->assertDontSee('Campana de extracción') // es de octubre
            ->assertDontSee('Área de origen</th>', false);

        $this->post(route('reportes.vista-previa'), $this->parametros(['tipo' => 'prestamo']))
            ->assertSee('1 registro(s)')
            ->assertSee('Proyector');
    }

    public function test_descarga_el_reporte_del_periodo_en_excel_con_las_columnas_elegidas(): void
    {
        $respuesta = $this->post(route('reportes.descargar'), $this->parametros(['formato' => 'xlsx', 'nombre' => 'Movimientos de noviembre']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('movimientos-de-noviembre', $respuesta->headers->get('Content-Disposition'));

        $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($archivo, $respuesta->streamedContent());
        $hoja = IOFactory::load($archivo)->getActiveSheet();
        unlink($archivo);

        $this->assertSame('Movimientos de noviembre', $hoja->getCell('A1')->getValue());
        $this->assertSame(['#', 'Fecha', 'Mueble', 'Tipo', 'Estado'], $hoja->rangeToArray('A4:E4')[0]);
        $this->assertSame('Silla ergonómica', $hoja->getCell('C5')->getValue());
        $this->assertSame(7, $hoja->getHighestRow()); // 3 movimientos de noviembre
    }

    public function test_descarga_el_reporte_del_periodo_en_pdf(): void
    {
        $respuesta = $this->post(route('reportes.descargar'), $this->parametros(['formato' => 'pdf']))->assertOk();

        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_guarda_abre_descarga_y_elimina_un_reporte(): void
    {
        $this->post(route('reportes.guardar'), $this->parametros(['modulo' => 'resguardos', 'columnas' => ['folio', 'mueble', 'estado'], 'estado' => 'activo', 'nombre' => 'Resguardos activos', 'fecha_inicio' => '2026-01-01']))
            ->assertRedirect(route('reportes.index', ['guardado' => 1]))
            ->assertSessionHas('status');

        $guardado = ReporteGuardado::query()->findOrFail(1);
        $this->assertSame(['folio', 'mueble', 'estado'], $guardado->Columnas);
        $this->assertSame('activo', $guardado->Filtros['estado']);

        $this->get(route('reportes.index', ['guardado' => 1]))
            ->assertOk()
            ->assertSee('Resguardos activos')
            ->assertSee('RES-2026-0001')
            ->assertDontSee('RES-2026-0004'); // liberado

        $this->get(route('reportes.guardado.descargar', [1, 'xlsx']))->assertOk();
        $this->get(route('reportes.guardado.descargar', [1, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->delete(route('reportes.guardado.eliminar', 1))->assertRedirect(route('reportes.index'));
        $this->assertDatabaseMissing('reporte_guardado', ['Id_Reporte' => 1]);
    }

    public function test_cada_reporte_guardado_recibe_un_folio_unico_que_no_se_reutiliza(): void
    {
        $anio = now()->year;

        $this->get(route('reportes.index'))->assertSee("REP-{$anio}-0001");

        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'Primero']))
            ->assertSessionHas('status', "Reporte «Primero» guardado con el folio REP-{$anio}-0001. Puedes volver a generarlo cuando quieras.");
        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'Segundo']));

        $this->assertDatabaseHas('reporte_guardado', ['Nombre_Reporte' => 'Primero', 'Folio_Reporte' => "REP-{$anio}-0001"]);
        $this->assertDatabaseHas('reporte_guardado', ['Nombre_Reporte' => 'Segundo', 'Folio_Reporte' => "REP-{$anio}-0002"]);

        // Aunque se borre el último, su folio no vuelve a usarse.
        $this->delete(route('reportes.guardado.eliminar', 2));
        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'Tercero']));
        $this->assertDatabaseHas('reporte_guardado', ['Nombre_Reporte' => 'Tercero', 'Folio_Reporte' => "REP-{$anio}-0003"]);

        $this->get(route('reportes.index', ['guardado' => 1]))->assertSee("REP-{$anio}-0001");

        $descarga = $this->get(route('reportes.guardado.descargar', [1, 'pdf']));
        $this->assertStringContainsString("primero-REP-{$anio}-0001.pdf", $descarga->headers->get('Content-Disposition'));
    }

    public function test_no_permite_guardar_dos_reportes_con_el_mismo_nombre(): void
    {
        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'No. 1643']))->assertSessionHasNoErrors();

        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => '  No.   1643 ']))
            ->assertSessionHasErrors(['nombre' => 'Ya tienes un reporte guardado con ese nombre. Usa otro nombre para no confundirlos.']);

        $this->assertSame(1, ReporteGuardado::query()->count());

        // Otra persona sí puede usar ese nombre; su reporte recibe otro folio.
        $this->actingAs(Usuario::factory()->create())
            ->post(route('reportes.guardar'), $this->parametros(['nombre' => 'No. 1643']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, ReporteGuardado::query()->distinct()->count('Folio_Reporte'));
    }

    public function test_los_reportes_guardados_y_los_resguardos_son_de_cada_usuario(): void
    {
        $this->post(route('reportes.guardar'), $this->parametros(['nombre' => 'Reporte privado de María']));
        $this->get(route('reportes.index'))->assertSee('Reporte privado de María'); // Consume el aviso de "guardado".

        $this->actingAs(Usuario::factory()->create());

        $this->get(route('reportes.index'))->assertDontSee('Reporte privado de María');
        $this->get(route('reportes.index', ['guardado' => 1]))->assertNotFound();
        $this->get(route('reportes.guardado.descargar', [1, 'pdf']))->assertNotFound();

        // Un reporte de resguardos de otra persona no incluye los de María.
        $this->post(route('reportes.vista-previa'), $this->parametros(['modulo' => 'resguardos', 'columnas' => ['folio'], 'fecha_inicio' => null, 'fecha_fin' => null]))
            ->assertSee('0 registro(s)')
            ->assertDontSee('RES-2026-0001');
    }

    public function test_valida_los_parametros(): void
    {
        $this->from(route('reportes.index'))
            ->post(route('reportes.vista-previa'), $this->parametros(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-11-01', 'columnas' => []]))
            ->assertRedirect(route('reportes.index'))
            ->assertSessionHasErrors(['fecha_fin', 'columnas']);

        $this->post(route('reportes.vista-previa'), $this->parametros(['columnas' => ['folio']]))
            ->assertSessionHasErrors('columnas.0');

        $this->post(route('reportes.vista-previa'), $this->parametros(['estado' => 'liberado']))
            ->assertSessionHasErrors(['estado' => 'El estado elegido no corresponde al módulo.']);

        $this->post(route('reportes.guardar'), $this->parametros())
            ->assertSessionHasErrors(['nombre' => 'Escribe un nombre para guardar el reporte.']);

        // Solo PDF y Excel: Word ya no se ofrece.
        $this->post(route('reportes.descargar'), $this->parametros(['formato' => 'docx']))
            ->assertSessionHasErrors('formato');
    }

    public function test_el_reporte_general_por_seleccion_tambien_sale_en_excel(): void
    {
        $this->get(route('movimientos.reporte.general', ['ids' => [1, 2], 'formato' => 'xlsx']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->get(route('resguardos.reporte.general', ['ids' => [1, 2], 'formato' => 'xlsx']))->assertOk();
    }
}

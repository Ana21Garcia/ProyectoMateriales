<?php

namespace App\Http\Controllers;

use App\Enums\ModuloReporte;
use App\Http\Controllers\Concerns\GeneraArchivosDeReporte;
use App\Http\Requests\ReporteSeleccionRequest;
use App\Repositories\MovimientoRepository;
use App\Repositories\ReporteRepository;
use App\Repositories\ResguardoRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes de un registro en específico (PDF) o generales de varios
 * registros elegidos en el listado (PDF o Excel).
 */
class ReporteController extends Controller
{
    use GeneraArchivosDeReporte;

    public function __construct(
        private MovimientoRepository $movimientos,
        private ResguardoRepository $resguardos,
        private ReporteRepository $reportes,
    ) {}

    public function movimiento(int $movimiento): Response
    {
        $registro = $this->movimientos->findOrFail($movimiento);

        return $this->descargar('reportes.movimiento', ['movimiento' => $registro], "reporte-movimiento-{$registro->id_mov}.pdf");
    }

    public function movimientos(ReporteSeleccionRequest $request): Response|StreamedResponse|RedirectResponse
    {
        $movimientos = $this->movimientos->porIds($request->ids());

        if ($movimientos->isEmpty()) {
            return back()->with('error', 'Ninguno de los movimientos seleccionados existe.');
        }

        if ($request->formato() === 'xlsx') {
            return $this->descargarExcel($this->tabla(ModuloReporte::Movimientos, $movimientos, 'Reporte general de movimientos'));
        }

        return $this->descargar('reportes.movimientos', ['movimientos' => $movimientos], 'reporte-movimientos-'.now()->format('Y-m-d').'.pdf', horizontal: true);
    }

    public function resguardo(int $resguardo): Response
    {
        $registro = $this->resguardos->findOrFail($resguardo);

        return $this->descargar('reportes.resguardo', [
            'resguardo' => $registro,
            'foto' => $this->resguardos->fotoComoDataUri($resguardo),
        ], "resguardo-{$registro->folio_resguardo}.pdf");
    }

    public function resguardos(ReporteSeleccionRequest $request): Response|StreamedResponse|RedirectResponse
    {
        $resguardos = $this->resguardos->porIds($request->ids());

        if ($resguardos->isEmpty()) {
            return back()->with('error', 'Ninguno de los resguardos seleccionados está disponible.');
        }

        if ($request->formato() === 'xlsx') {
            return $this->descargarExcel($this->tabla(ModuloReporte::Resguardos, $resguardos, 'Reporte general de resguardos'));
        }

        return $this->descargar('reportes.resguardos', ['resguardos' => $resguardos], 'reporte-resguardos-'.now()->format('Y-m-d').'.pdf', horizontal: true);
    }

    /**
     * Tabla con todas las columnas del módulo para la descarga en Excel.
     *
     * @param  Collection<int, Fluent>  $registros
     * @return array{titulo: string, periodo: string, encabezados: list<string>, filas: list<list<string>>, total: int}
     */
    private function tabla(ModuloReporte $modulo, Collection $registros, string $titulo): array
    {
        $columnas = array_keys($modulo->columnas());

        return [
            'titulo' => $titulo,
            'periodo' => 'Registros seleccionados',
            'encabezados' => array_values($modulo->columnas()),
            'filas' => $this->reportes->filas($modulo, $registros, $columnas),
            'total' => $registros->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function descargar(string $vista, array $datos, string $archivo, bool $horizontal = false): Response
    {
        return Pdf::loadView($vista, [...$datos, 'generadoPor' => auth()->user()])
            ->setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
            ->setPaper('letter', $horizontal ? 'landscape' : 'portrait')
            ->download($archivo);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\ModuloReporte;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Concerns\GeneraArchivosDeReporte;
use App\Http\Requests\GenerarReporteRequest;
use App\Repositories\CatalogoRepository;
use App\Repositories\ReporteRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generador de reportes: el usuario elige módulo, periodo, filtros y
 * columnas; ve una vista previa y puede guardarlo o descargarlo en PDF o Excel.
 */
class GeneradorReporteController extends Controller
{
    use GeneraArchivosDeReporte;

    /**
     * Formatos de descarga: PDF y Excel.
     */
    public const FORMATOS = ['pdf', 'xlsx'];

    public function __construct(
        private ReporteRepository $reportes,
        private CatalogoRepository $catalogo,
    ) {}

    public function index(Request $request): View
    {
        $guardado = $request->filled('guardado')
            ? $this->reportes->guardadoOrFail($request->integer('guardado'))
            : null;

        $modulo = ModuloReporte::tryFrom((string) $request->query('modulo')) ?? ModuloReporte::Movimientos;

        // Desde Personas › Ver resguardos se llega con la persona elegida y todo su periodo.
        $persona = $modulo === ModuloReporte::Resguardos ? $this->catalogo->usuario($request->integer('persona') ?: null) : null;

        return $this->vista(
            $guardado ? $this->reportes->parametrosDe($guardado) : [
                'modulo' => $modulo->value,
                'fecha_inicio' => $persona ? null : now()->startOfMonth()->toDateString(),
                'fecha_fin' => $persona ? null : now()->toDateString(),
                'estado' => null,
                'tipo' => null,
                'persona' => $persona?->id_usuario,
                'columnas' => $modulo->columnasPredeterminadas(),
                'nombre' => null,
            ],
            reporte: $guardado ? $this->reportes->armar($this->reportes->parametrosDe($guardado)) : null,
            idGuardado: $guardado?->Id_Reporte,
        );
    }

    public function vistaPrevia(GenerarReporteRequest $request): View
    {
        $parametros = $request->parametros();

        return $this->vista($parametros, reporte: $this->reportes->armar($parametros));
    }

    public function descargar(GenerarReporteRequest $request): Response|StreamedResponse
    {
        $formato = $request->validate(['formato' => ['required', Rule::in(self::FORMATOS)]])['formato'];

        return $this->descargarEn($formato, $this->reportes->armar($request->parametros()));
    }

    public function guardar(GenerarReporteRequest $request): RedirectResponse
    {
        $guardado = $this->reportes->guardar($request->parametros());

        return redirect()
            ->route('reportes.index', ['guardado' => $guardado->Id_Reporte])
            ->with('status', "Reporte «{$guardado->Nombre_Reporte}» guardado con el folio {$guardado->Folio_Reporte}. Puedes volver a generarlo cuando quieras.");
    }

    public function descargarGuardado(int $reporte, string $formato): Response|StreamedResponse
    {
        return $this->descargarEn($formato, $this->reportes->armar($this->reportes->parametrosDe($this->reportes->guardadoOrFail($reporte))));
    }

    /**
     * @param  array{titulo: string, periodo: string, encabezados: list<string>, filas: list<list<string>>, total: int, folio?: ?string}  $reporte
     */
    private function descargarEn(string $formato, array $reporte): Response|StreamedResponse
    {
        return match ($formato) {
            'xlsx' => $this->descargarExcel($reporte),
            default => $this->descargarPdfTabular($reporte),
        };
    }

    public function eliminar(int $reporte): RedirectResponse
    {
        $nombre = $this->reportes->guardadoOrFail($reporte)->Nombre_Reporte;
        $this->reportes->eliminarGuardado($reporte);

        return redirect()->route('reportes.index')->with('status', "Reporte «{$nombre}» eliminado.");
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>|null  $reporte
     */
    private function vista(array $parametros, ?array $reporte = null, ?int $idGuardado = null): View
    {
        return view('reportes.generador', [
            'parametros' => $parametros,
            'reporte' => $reporte,
            'idGuardado' => $idGuardado,
            'modulos' => ModuloReporte::cases(),
            'tipos' => TipoMovimiento::cases(),
            'personas' => $this->catalogo->usuarios(incluirInactivos: true),
            'guardados' => $this->reportes->guardados(),
            'siguienteFolio' => $this->reportes->siguienteFolio(),
        ]);
    }
}

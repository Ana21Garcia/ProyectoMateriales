<?php

namespace App\Http\Controllers;

use App\Enums\EstadoMueble;
use App\Http\Requests\MuebleRequest;
use App\Models\FacturaMueble;
use App\Repositories\CatalogoRepository;
use App\Repositories\CodigoQrRepository;
use App\Repositories\MuebleRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MuebleController extends Controller
{
    public function __construct(
        private MuebleRepository $muebles,
        private CatalogoRepository $catalogo,
    ) {}

    public function index(Request $request): View
    {
        $estado = EstadoMueble::tryFrom((string) $request->query('estado'));

        return view('muebles.index', [
            'muebles' => $this->muebles->paginar($estado, $request->query('buscar')),
            'estadoActual' => $estado,
        ]);
    }

    public function create(): View
    {
        return view('muebles.create', $this->datosFormulario());
    }

    public function store(MuebleRequest $request): RedirectResponse
    {
        $mueble = $this->muebles->create($request->validated(), $request->file('facturas', []));

        return redirect()
            ->route('muebles.show', $mueble->Id_Mueble)
            ->with('status', "Mueble «{$mueble->Nombre_Mueble}» registrado. Ya aparece en el inventario.");
    }

    public function show(int $mueble, CodigoQrRepository $qr): View
    {
        $registro = $this->muebles->findOrFail($mueble);

        return view('muebles.show', [
            'mueble' => $registro,
            'puedeEliminarse' => ! $this->muebles->tieneHistorial($registro),
            'codigoQr' => $qr->svgDe($registro, 160),
        ]);
    }

    public function edit(int $mueble): View
    {
        return view('muebles.edit', [
            ...$this->datosFormulario(),
            'mueble' => $this->muebles->findOrFail($mueble),
        ]);
    }

    public function update(MuebleRequest $request, int $mueble): RedirectResponse
    {
        $registro = $this->muebles->update($mueble, $request->validated(), $request->file('facturas', []));

        return redirect()
            ->route('muebles.show', $registro->Id_Mueble)
            ->with('status', "Mueble «{$registro->Nombre_Mueble}» actualizado. El inventario ya refleja los cambios.");
    }

    public function destroy(int $mueble): RedirectResponse
    {
        $registro = $this->muebles->findOrFail($mueble);

        if ($this->muebles->tieneHistorial($registro)) {
            return back()->with('error', "«{$registro->Nombre_Mueble}» tiene resguardos, movimientos o ingresos registrados. Para retirarlo, registra un movimiento de baja.");
        }

        $this->muebles->delete($registro);

        return redirect()
            ->route('muebles.index')
            ->with('status', "Mueble «{$registro->Nombre_Mueble}» eliminado junto con sus facturas.");
    }

    public function verFactura(int $mueble, int $factura): StreamedResponse
    {
        $respuesta = $this->muebles->respuestaFactura($this->muebles->facturaOrFail($mueble, $factura));

        abort_if($respuesta === null, 404);

        return $respuesta;
    }

    public function eliminarFactura(int $mueble, int $factura): RedirectResponse
    {
        $registro = $this->muebles->facturaOrFail($mueble, $factura);
        $this->muebles->eliminarFactura($registro);

        return back()->with('status', "Factura «{$registro->Nombre_Original}» eliminada.");
    }

    /**
     * @return array<string, mixed>
     */
    private function datosFormulario(): array
    {
        return [
            'areas' => $this->catalogo->areas(),
            'usuarios' => $this->catalogo->usuarios(),
            'estados' => EstadoMueble::seleccionables(),
            'maximoFacturas' => FacturaMueble::MAXIMO_POR_MUEBLE,
            'pesoMaximoMb' => FacturaMueble::PESO_MAXIMO_KB / 1024,
            'extensiones' => FacturaMueble::EXTENSIONES,
        ];
    }
}

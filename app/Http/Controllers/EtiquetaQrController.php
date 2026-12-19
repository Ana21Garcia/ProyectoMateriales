<?php

namespace App\Http\Controllers;

use App\Http\Requests\EtiquetasQrRequest;
use App\Models\Mueble;
use App\Repositories\CodigoQrRepository;
use App\Repositories\MuebleRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Etiquetas con código QR para pegar en los muebles.
 */
class EtiquetaQrController extends Controller
{
    public function __construct(
        private MuebleRepository $muebles,
        private CodigoQrRepository $qr,
    ) {}

    /**
     * Hoja lista para imprimir con las etiquetas de los muebles elegidos.
     */
    public function index(EtiquetasQrRequest $request): View
    {
        return view('muebles.etiquetas', [
            'etiquetas' => $this->etiquetas($request),
        ]);
    }

    /**
     * Las mismas etiquetas en un PDF carta para descargarlo e imprimirlo después.
     */
    public function pdf(EtiquetasQrRequest $request): Response
    {
        $etiquetas = $this->etiquetas($request);

        $archivo = $etiquetas->count() === 1
            ? 'etiqueta-'.pathinfo($this->qr->nombreArchivo($etiquetas->first()['mueble']), PATHINFO_FILENAME).'.pdf'
            : 'etiquetas-qr-'.now()->format('Y-m-d').'.pdf';

        return Pdf::loadView('muebles.etiquetas-pdf', ['etiquetas' => $etiquetas])
            ->setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
            ->setPaper('letter')
            ->download($archivo);
    }

    /**
     * @return Collection<int, array{mueble: Mueble, svg: string}>
     */
    private function etiquetas(EtiquetasQrRequest $request): Collection
    {
        $muebles = $this->muebles->porIds($request->ids());

        abort_if($muebles->isEmpty(), 404, 'Ninguno de los muebles elegidos existe.');

        return $muebles->map(fn (Mueble $mueble) => [
            'mueble' => $mueble,
            'svg' => $this->qr->svgDe($mueble, 200),
        ]);
    }

    /**
     * Descarga el QR de un mueble en SVG (se ve nítido a cualquier tamaño de impresión).
     */
    public function show(int $mueble): Response
    {
        $registro = $this->muebles->findOrFail($mueble);

        return response($this->qr->svgDe($registro, 600), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$this->qr->nombreArchivo($registro).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

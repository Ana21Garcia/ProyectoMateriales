<?php

namespace App\Http\Controllers\Concerns;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga de reportes tabulares en PDF (DomPDF) o Excel (PhpSpreadsheet).
 */
trait GeneraArchivosDeReporte
{
    /**
     * @param  array{titulo: string, periodo: string, encabezados: list<string>, filas: list<list<string>>, total: int}  $reporte
     */
    protected function descargarPdfTabular(array $reporte): Response
    {
        return Pdf::loadView('reportes.personalizado', [...$reporte, 'generadoPor' => auth()->user()])
            ->setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
            ->setPaper('letter', count($reporte['encabezados']) > 5 ? 'landscape' : 'portrait')
            ->download($this->nombreArchivo($reporte, 'pdf'));
    }

    /**
     * Hoja de cálculo con título, periodo, encabezados con los colores
     * institucionales, filtros por columna y encabezados fijos al desplazarse.
     *
     * @param  array{titulo: string, periodo: string, encabezados: list<string>, filas: list<list<string>>, total: int}  $reporte
     */
    protected function descargarExcel(array $reporte): StreamedResponse
    {
        $libro = new Spreadsheet;
        $libro->getProperties()
            ->setCreator('Recursos Materiales')
            ->setTitle($reporte['titulo']);

        $hoja = $libro->getActiveSheet();
        $hoja->setTitle(Str::limit((string) preg_replace('/[\\\\\/?*\[\]:]/', '', $reporte['titulo']), 28, '') ?: 'Reporte');

        $totalColumnas = max(count($reporte['encabezados']), 1);
        $ultimaColumna = Coordinate::stringFromColumnIndex($totalColumnas);

        $hoja->setCellValue('A1', $reporte['titulo']);
        $hoja->mergeCells("A1:{$ultimaColumna}1");
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1F364A');

        $hoja->setCellValue('A2', (filled($reporte['folio'] ?? null) ? "Folio {$reporte['folio']} · " : '')."{$reporte['periodo']} · {$reporte['total']} registro(s) · Generado el ".now()->format('d/m/Y H:i').' por '.auth()->user()?->nombreCompleto());
        $hoja->mergeCells("A2:{$ultimaColumna}2");
        $hoja->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('64748B');

        $hoja->fromArray($reporte['encabezados'], null, 'A4');
        $hoja->getStyle("A4:{$ultimaColumna}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F364A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'B8D87A']]],
        ]);

        if ($reporte['filas'] !== []) {
            // Se escriben como texto para conservar folios y códigos tal cual.
            foreach ($reporte['filas'] as $indice => $fila) {
                foreach ($fila as $columna => $valor) {
                    $hoja->setCellValueExplicit([$columna + 1, $indice + 5], $valor, DataType::TYPE_STRING);
                }
            }

            $ultimaFila = count($reporte['filas']) + 4;
            $hoja->setAutoFilter("A4:{$ultimaColumna}{$ultimaFila}");
            $hoja->getStyle("A5:{$ultimaColumna}{$ultimaFila}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        }

        foreach (range(1, $totalColumnas) as $columna) {
            $hoja->getColumnDimensionByColumn($columna)->setAutoSize(true);
        }

        $hoja->freezePane('A5');

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
            $libro->disconnectWorksheets();
        }, $this->nombreArchivo($reporte, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Los reportes guardados se descargan con su folio; los demás, con la fecha.
     *
     * @param  array{titulo: string, folio?: ?string}  $reporte
     */
    private function nombreArchivo(array $reporte, string $extension): string
    {
        $sufijo = filled($reporte['folio'] ?? null) ? $reporte['folio'] : now()->format('Y-m-d');

        return (Str::slug($reporte['titulo']) ?: 'reporte').'-'.$sufijo.".{$extension}";
    }
}

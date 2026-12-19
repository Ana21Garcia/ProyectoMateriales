{{--
    Etiquetas QR en PDF (carta, 3 columnas × 6 filas de 6.5 × 4 cm = 18 por hoja).
    DomPDF no usa Tailwind: los colores institucionales se escriben aquí directamente,
    igual que en reportes/layout. El QR va en negro sobre blanco para que se lea bien.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Etiquetas QR · Recursos Materiales</title>
    <style>
        @page { margin: 1cm 1cm; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { margin: 0; color: #000; }

        table.hoja { border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        table.hoja tr { page-break-inside: avoid; }
        td.etiqueta { width: 6.1cm; height: 3.6cm; padding: 0.2cm; border: 1px dashed #94a3b8; vertical-align: middle; overflow: hidden; }
        td.vacia { border: none; }

        .contenido { width: 100%; border-collapse: collapse; }
        .contenido td { vertical-align: middle; padding: 0; }
        .qr { width: 2.9cm; }
        .qr img { width: 2.8cm; height: 2.8cm; display: block; }
        .texto { padding-left: 0.15cm !important; font-size: 7.5pt; line-height: 1.2; }
        .eyebrow { font-size: 5pt; font-weight: bold; letter-spacing: 0.5px; white-space: nowrap; text-transform: uppercase; color: #386173; }
        .codigo { margin-top: 3px; font-size: 10pt; font-weight: bold; color: #1f364a; word-wrap: break-word; }
        .nombre { margin-top: 3px; font-weight: bold; }
        .area { margin-top: 3px; font-size: 6.5pt; color: #334155; }
    </style>
</head>
<body>
    <table class="hoja">
        @foreach ($etiquetas->chunk(3) as $fila)
            <tr>
                @foreach ($fila as $etiqueta)
                    @php($mueble = $etiqueta['mueble'])
                    <td class="etiqueta">
                        <table class="contenido">
                            <tr>
                                <td class="qr">
                                    {{-- SVG generado en el servidor por CodigoQrRepository (solo trazos, sin datos del usuario). --}}
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($etiqueta['svg']) }}" alt="Código QR del mueble {{ $mueble->Codigo_Mueble }}">
                                </td>
                                <td class="texto">
                                    <div class="eyebrow">Recursos Materiales</div>
                                    <div class="codigo">{{ $mueble->Codigo_Mueble ?? 'Sin código' }}</div>
                                    <div class="nombre">{{ \Illuminate\Support\Str::limit($mueble->Nombre_Mueble, 60) }}</div>
                                    <div class="area">
                                        {{ \Illuminate\Support\Str::limit(($mueble->area?->Nombre_Area ?? 'Sin área').($mueble->area?->edificio ? ' · '.$mueble->area->edificio->Nombre_Edificio : ''), 70) }}
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                @endforeach
                @for ($i = $fila->count(); $i < 3; $i++)
                    <td class="etiqueta vacia"></td>
                @endfor
            </tr>
        @endforeach
    </table>
</body>
</html>

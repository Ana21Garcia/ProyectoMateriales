@extends('reportes.layout')

@section('titulo', $titulo)

@section('contenido')
    <table>
        <tr>
            <td>
                <h1>{{ $titulo }}</h1>
                <p class="subtitulo">{{ $periodo }}</p>
            </td>
            @if ($folio ?? null)
                <td style="text-align: right; vertical-align: top;">
                    <div class="folio">{{ $folio }}</div>
                </td>
            @endif
        </tr>
    </table>

    <p class="resumen">Total de registros: <strong>{{ $total }}</strong></p>

    <table class="tabla">
        <thead>
            <tr>
                @foreach ($encabezados as $encabezado)
                    <th>{{ $encabezado }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    @foreach ($fila as $valor)
                        <td>{{ $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($encabezados) }}" style="text-align: center; padding: 20px; color: #64748b;">
                        No hay registros en ese periodo con los filtros elegidos.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection

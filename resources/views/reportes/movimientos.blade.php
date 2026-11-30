@extends('reportes.layout')
@use('Illuminate\Support\Carbon')

@section('titulo', 'Reporte general de movimientos')

@section('contenido')
    <h1>Reporte general de movimientos</h1>


    <p class="resumen">
        Total: <strong>{{ $movimientos->count() }}</strong>
        @foreach ($movimientos->countBy(fn ($movimiento) => $movimiento->estado_mov->label()) as $estado => $cantidad)
            · {{ $estado }}: <strong>{{ $cantidad }}</strong>
        @endforeach
    </p>

    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Mueble</th>
                <th>Tipo</th>
                <th>Origen</th>
                <th>Destino</th>
                <th>Estado</th>
                <th>Validación</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimientos as $movimiento)
                <tr>
                    <td>{{ $movimiento->id_mov }}</td>
                    <td>{{ Carbon::parse($movimiento->fech_mov)->format('d/m/Y') }}</td>
                    <td>
                        {{ $movimiento->mueble?->nombre_mueble ?? 'Mueble eliminado' }}
                        <div class="secundario codigo">{{ $movimiento->mueble?->codigo_mueble }}</div>
                    </td>
                    <td>{{ $movimiento->tipo_mov->label() }}</td>
                    <td>{{ $movimiento->area_origen?->nombre_area ?? '—' }}</td>
                    <td>{{ $movimiento->area_destino?->nombre_area ?? 'Baja' }}</td>
                    <td><span class="badge badge-{{ $movimiento->estado_mov->value }}">{{ $movimiento->estado_mov->label() }}</span></td>
                    <td>{{ $movimiento->fechval_mov ? Carbon::parse($movimiento->fechval_mov)->format('d/m/Y') : 'Pendiente' }}</td>
                    <td class="secundario">{{ \Illuminate\Support\Str::limit($movimiento->observaciones_mov, 90) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection

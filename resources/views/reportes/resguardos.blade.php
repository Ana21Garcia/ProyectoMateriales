@extends('reportes.layout')
@use('Illuminate\Support\Carbon')

@section('titulo', 'Reporte general de resguardos')

@section('contenido')
    <h1>Reporte general de resguardos</h1>

    <p class="resumen">
        Total: <strong>{{ $resguardos->count() }}</strong>
        @foreach ($resguardos->countBy(fn ($resguardo) => $resguardo->estado_resguardo->label()) as $estado => $cantidad)
            · {{ $estado }}: <strong>{{ $cantidad }}</strong>
        @endforeach
    </p>

    <table class="tabla">
        <thead>
            <tr>
                <th>Folio</th>
                <th>Fecha</th>
                <th>Mueble</th>
                <th>Categoría</th>
                <th>Responsable</th>
                <th>Ubicación</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($resguardos as $resguardo)
                <tr>
                    <td style="font-weight: bold; color: #386173;">{{ $resguardo->folio_resguardo }}</td>
                    <td>{{ Carbon::parse($resguardo->fech_resguardo)->format('d/m/Y') }}</td>
                    <td>
                        {{ $resguardo->mueble?->nombre_mueble ?? '—' }}
                        <div class="secundario codigo">{{ $resguardo->mueble?->codigo_mueble }}</div>
                    </td>
                    <td>{{ $resguardo->mueble?->categoria ?? '—' }}</td>
                    <td>
                        {{ $resguardo->usuario?->nombre_completo ?? '—' }}
                        <div class="secundario">{{ $resguardo->usuario?->area_adscripcion }}</div>
                    </td>
                    <td>
                        {{ $resguardo->ubicacion?->nombre_area ?? '—' }}
                        @if ($resguardo->ubicacion?->edificio)
                            <div class="secundario">{{ $resguardo->ubicacion->edificio->nombre_edificio }} · Planta {{ $resguardo->ubicacion->edificio->planta }}</div>
                        @endif
                    </td>
                    <td><span class="badge badge-{{ $resguardo->estado_resguardo->value }}">{{ $resguardo->estado_resguardo->label() }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection

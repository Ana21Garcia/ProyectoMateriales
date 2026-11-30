@extends('reportes.layout')
@use('Illuminate\Support\Carbon')

@section('titulo', "Reporte del movimiento #{$movimiento->id_mov}")

@section('contenido')
    @php($mueble = $movimiento->mueble)

    <table>
        <tr>
            <td>
                <h1>Reporte de movimiento</h1>
                <p class="subtitulo">Movimiento #{{ $movimiento->id_mov }} · {{ $movimiento->tipo_mov->label() }}</p>
            </td>
            <td style="text-align: right;">
                <span class="badge badge-{{ $movimiento->estado_mov->value }}">{{ $movimiento->estado_mov->label() }}</span>
            </td>
        </tr>
    </table>

    <h2>Datos del movimiento</h2>
    <table class="datos">
        <tr><td class="etiqueta">Tipo de movimiento</td><td class="valor">{{ $movimiento->tipo_mov->label() }}</td></tr>
        <tr><td class="etiqueta">Fecha del movimiento</td><td class="valor">{{ Carbon::parse($movimiento->fech_mov)->format('d/m/Y') }}</td></tr>
        <tr><td class="etiqueta">Fecha de validación</td><td class="valor">{{ $movimiento->fechval_mov ? Carbon::parse($movimiento->fechval_mov)->format('d/m/Y') : 'Pendiente' }}</td></tr>
        <tr>
            <td class="etiqueta">Área de origen</td>
            <td class="valor">
                {{ $movimiento->area_origen?->nombre_area ?? '—' }}
                @if ($movimiento->area_origen?->edificio)
                    <span style="font-weight: normal; color: #64748b;">· {{ $movimiento->area_origen->edificio->nombre_edificio }}, Planta {{ $movimiento->area_origen->edificio->planta }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="etiqueta">Área destino</td>
            <td class="valor">
                @if ($movimiento->area_destino)
                    {{ $movimiento->area_destino->nombre_area }}
                    @if ($movimiento->area_destino->edificio)
                        <span style="font-weight: normal; color: #64748b;">· {{ $movimiento->area_destino->edificio->nombre_edificio }}, Planta {{ $movimiento->area_destino->edificio->planta }}</span>
                    @endif
                @else
                    Baja del inventario
                @endif
            </td>
        </tr>
    </table>

    <h2>Mueble</h2>
    <table class="datos">
        <tr><td class="etiqueta">Nombre</td><td class="valor">{{ $mueble?->nombre_mueble ?? 'Mueble eliminado' }}</td></tr>
        <tr><td class="etiqueta">Código</td><td class="valor codigo">{{ $mueble?->codigo_mueble ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Descripción</td><td>{{ $mueble?->descripcion_mueble ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Categoría</td><td>{{ $mueble?->categoria ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Marca / Modelo</td><td>{{ $mueble?->marca_mueble ?? '—' }} / {{ $mueble?->modelo_mueble ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Estado del mueble</td><td>{{ $mueble?->estado_mueble ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Responsable</td><td>{{ $mueble?->usuario?->nombre_completo ?? '—' }}</td></tr>
    </table>

    @if ($movimiento->observaciones_mov)
        <h2>Observaciones</h2>
        <div class="caja">{!! nl2br(e($movimiento->observaciones_mov)) !!}</div>
    @endif

    <table class="firmas">
        <tr>
            <td><div class="linea">Entrega</div><div class="cargo">{{ $movimiento->area_origen?->nombre_area }}</div></td>
            <td><div class="linea">Recibe</div><div class="cargo">{{ $movimiento->area_destino?->nombre_area ?? 'Almacén / Baja' }}</div></td>
            <td><div class="linea">Autoriza</div><div class="cargo">Recursos Materiales</div></td>
        </tr>
    </table>
@endsection

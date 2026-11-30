@extends('reportes.layout')
@use('Illuminate\Support\Carbon')

@section('titulo', "Resguardo {$resguardo->folio_resguardo}")

@section('contenido')
    @php($mueble = $resguardo->mueble)
    @php($usuario = $resguardo->usuario)

    <table>
        <tr>
            <td>
                <h1>Resguardo de bienes</h1>
                <p class="subtitulo">Fecha del resguardo: {{ Carbon::parse($resguardo->fech_resguardo)->format('d/m/Y') }}</p>
            </td>
            <td style="text-align: right;">
                <div class="folio">{{ $resguardo->folio_resguardo }}</div>
                <span class="badge badge-{{ $resguardo->estado_resguardo->value }}">{{ $resguardo->estado_resguardo->label() }}</span>
            </td>
        </tr>
    </table>

    <h2>Responsable del resguardo</h2>
    <table class="datos">
        <tr><td class="etiqueta">Nombre</td><td class="valor">{{ $usuario?->nombre_completo ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Correo</td><td>{{ $usuario?->correo_usuario ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Área de adscripción</td><td>{{ $usuario?->area_adscripcion ?? '—' }}</td></tr>
    </table>

    <h2>Mueble resguardado</h2>
    <table>
        <tr>
            <td style="vertical-align: top;">
                <table class="datos">
                    <tr><td class="etiqueta">Nombre</td><td class="valor">{{ $mueble?->nombre_mueble ?? '—' }}</td></tr>
                    <tr><td class="etiqueta">Código</td><td class="valor codigo">{{ $mueble?->codigo_mueble ?? '—' }}</td></tr>
                    <tr><td class="etiqueta">Descripción</td><td>{{ $mueble?->descripcion_mueble ?? '—' }}</td></tr>
                    <tr><td class="etiqueta">Categoría</td><td>{{ $mueble?->categoria ?? '—' }}</td></tr>
                    <tr><td class="etiqueta">Marca / Modelo</td><td>{{ $mueble?->marca_mueble ?? '—' }} / {{ $mueble?->modelo_mueble ?? '—' }}</td></tr>
                    <tr><td class="etiqueta">Estado</td><td>{{ $mueble?->estado_mueble ?? '—' }}</td></tr>
                    <tr>
                        <td class="etiqueta">Ubicación</td>
                        <td>
                            {{ $resguardo->ubicacion?->nombre_area ?? '—' }}
                            @if ($resguardo->ubicacion?->edificio)
                                · {{ $resguardo->ubicacion->edificio->nombre_edificio }}, Planta {{ $resguardo->ubicacion->edificio->planta }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            @if ($foto)
                <td style="width: 210px; vertical-align: top; text-align: right;">
                    <img src="{{ $foto }}" alt="Foto del mueble" style="max-width: 200px; max-height: 170px; border: 1px solid #e2e8f0; border-radius: 6px;">
                </td>
            @endif
        </tr>
    </table>

    <p class="caja" style="margin-top: 18px;">
        Quien firma como responsable recibe el bien descrito y se compromete a su cuidado y buen uso, así como a
        avisar al Departamento de Recursos y Materiales de cualquier daño, pérdida o cambio de ubicación.
    </p>

    <table class="firmas">
        <tr>
            <td><div class="linea">{{ $usuario?->nombre_completo ?? 'Responsable' }}</div><div class="cargo">Responsable del resguardo</div></td>
            <td><div class="linea">{{ $generadoPor?->nombreCompleto() }}</div><div class="cargo">Entrega · Recursos Materiales</div></td>
            <td><div class="linea">Autoriza</div><div class="cargo">Jefatura de Recursos Materiales</div></td>
        </tr>
    </table>
@endsection

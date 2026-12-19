{{-- Versión en texto plano de emails/cuenta (para lectores de correo sin HTML); sin escapar porque no es HTML. --}}
SISTEMA DE INVENTARIO · RECURSOS MATERIALES
{!! $titulo !!}

{!! $saludo !!}

@foreach ($parrafos as $parrafo)
{!! $parrafo !!}

@endforeach
@if (! empty($codigo))
Código: {!! $codigo !!}
@if (! empty($vigencia))
{!! $vigencia !!}
@endif

@endif
@foreach ($detalles as $etiqueta => $valor)
{!! $etiqueta !!}: {!! $valor !!}
@endforeach
@if (! empty($detalles))

@endif
@if (! empty($boton))
{!! $boton['texto'] !!}: {!! $boton['url'] !!}

@endif
@foreach ($cierre as $linea)
{!! $linea !!}

@endforeach
@if (! empty($nota))
{!! $nota !!}

@endif
--
Departamento de Recursos y Materiales
Instituto Tecnológico Superior de San Martín Texmelucan

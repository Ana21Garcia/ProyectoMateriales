@extends('layouts.app')

@section('eyebrow', 'Muebles')
@section('title', "Editar {$mueble->Nombre_Mueble}")

@section('content')
    <form method="POST" action="{{ route('muebles.update', $mueble->Id_Mueble) }}" class="max-w-3xl" enctype="multipart/form-data" data-confirmar="guardar">
        @csrf
        @method('PUT')
        @include('muebles._form')
    </form>

    {{-- Formularios para eliminar facturas (los botones están dentro del formulario principal). --}}
    @foreach ($mueble->facturas as $factura)
        <form id="eliminar-factura-{{ $factura->Id_Factura }}" method="POST" hidden
              action="{{ route('muebles.facturas.eliminar', [$mueble->Id_Mueble, $factura->Id_Factura]) }}"
              data-confirmar="eliminar" data-confirmar-titulo="¿Eliminar la factura «{{ $factura->Nombre_Original }}»?"
              data-confirmar-texto="El archivo se borra del servidor y no se puede recuperar.">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection

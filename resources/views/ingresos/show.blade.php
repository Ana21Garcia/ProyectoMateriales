@extends('layouts.app')

@section('eyebrow', 'Ingresos')
@section('title', 'Detalle del Ingreso')

@section('content')
    <div class="card p-6">
        <h2 class="text-xl font-bold">Ingreso: {{ $ingreso->Id_Ingreso }}</h2>
        <p>Mueble: {{ $ingreso->mueble?->Nombre_Mueble }}</p>
        <p>Fecha: {{ $ingreso->Fech_Ingreso }}</p>
        
        <div class="mt-4">
            <a href="{{ route('ingresos.index') }}" class="btn btn-secondary">Volver</a>
        </div>
    </div>
@endsection
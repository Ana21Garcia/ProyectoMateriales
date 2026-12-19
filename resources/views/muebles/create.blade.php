@extends('layouts.app')

@section('eyebrow', 'Muebles')
@section('title', 'Nuevo mueble')

@section('content')
    <form method="POST" action="{{ route('muebles.store') }}" class="max-w-3xl" enctype="multipart/form-data" data-confirmar="registrar" data-confirmar-titulo="¿Deseas guardar el mueble?">
        @csrf
        @include('muebles._form')
    </form>
@endsection

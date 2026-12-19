@extends('layouts.app')

@section('eyebrow', 'Ingresos')
@section('title', 'Nuevo ingreso')

@section('content')
    <form method="POST" action="{{ route('ingresos.store') }}" class="max-w-3xl" enctype="multipart/form-data" data-confirmar="registrar" data-confirmar-titulo="¿Deseas guardar el ingreso?">
        @csrf
        @include('ingresos._form')
    </form>
@endsection

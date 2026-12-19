@extends('layouts.app')

@section('eyebrow', 'Resguardos')
@section('title', 'Nuevo resguardo')

@section('content')
    <form method="POST" action="{{ route('resguardos.store') }}" class="max-w-3xl" enctype="multipart/form-data" data-confirmar="registrar" data-confirmar-titulo="¿Deseas guardar el resguardo?">
        @csrf
        @include('resguardos._form')
    </form>
@endsection

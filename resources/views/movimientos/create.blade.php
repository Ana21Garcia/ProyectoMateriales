@extends('layouts.app')

@section('eyebrow', 'Movimientos')
@section('title', 'Nuevo movimiento')

@section('content')
    <form method="POST" action="{{ route('movimientos.store') }}" data-confirmar="registrar" data-confirmar-titulo="¿Deseas guardar el movimiento?">
        @csrf
        @include('movimientos._form')
    </form>
@endsection

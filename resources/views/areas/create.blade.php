@extends('layouts.app')

@section('eyebrow', 'Áreas')
@section('title', 'Nueva área')

@section('content')
    <form method="POST" action="{{ route('areas.store') }}" class="max-w-2xl" data-confirmar="registrar" data-confirmar-titulo="¿Deseas guardar el área?">
        @csrf
        @include('areas._form')
    </form>
@endsection

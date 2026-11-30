@extends('layouts.app')

@section('eyebrow', 'Áreas')
@section('title', "Editar área {$area->nombre_area}")

@section('content')
    <form method="POST" action="{{ route('areas.update', $area->id_area) }}" class="max-w-2xl" data-confirmar="guardar">
        @csrf
        @method('PUT')
        @include('areas._form')
    </form>
@endsection

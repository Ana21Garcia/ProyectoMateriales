@extends('layouts.app')

@section('eyebrow', 'Ingresos')
@section('title', 'Nuevo ingreso')

@section('content')
    <form method="POST" action="{{ route('ingresos.store') }}" class="max-w-3xl" enctype="multipart/form-data">
        @csrf
        @include('ingresos._form')
    </form>
@endsection

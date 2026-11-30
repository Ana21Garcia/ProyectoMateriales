@extends('layouts.app')

@section('eyebrow', 'Áreas')
@section('title', 'Nueva área')

@section('content')
    <form method="POST" action="{{ route('areas.store') }}" class="max-w-2xl">
        @csrf
        @include('areas._form')
    </form>
@endsection

@extends('layouts.auth')
@section('title', 'En mantenimiento')

@section('content')
    <p>Estamos actualizando el sitio. Vuelva en unos minutos.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

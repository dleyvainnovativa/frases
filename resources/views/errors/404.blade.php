@extends('layouts.auth')
@section('title', 'Página no encontrada')

@section('content')
    <p>La dirección no existe o la página cambió de lugar.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

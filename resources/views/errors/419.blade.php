@extends('layouts.auth')
@section('title', 'La página venció')

@section('content')
    <p>Regrese, recargue la página e inténtelo de nuevo.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

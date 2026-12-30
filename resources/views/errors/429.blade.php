@extends('layouts.auth')
@section('title', 'Demasiados intentos')

@section('content')
    <p>Espere un minuto antes de volver a intentarlo.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

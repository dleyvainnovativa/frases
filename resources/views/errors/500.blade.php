@extends('layouts.auth')
@section('title', 'Algo salió mal')

@section('content')
    <p>Tuvimos un problema al procesar su solicitud. Inténtelo de nuevo en unos minutos.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

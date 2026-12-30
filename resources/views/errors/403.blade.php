@extends('layouts.auth')
@section('title', 'No tiene acceso')

@section('content')
    <p>Su cuenta no tiene permiso para ver esta página.</p>
    <p class="mb-0"><a class="text-link" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection

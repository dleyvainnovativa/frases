@extends('layouts.auth')
@section('title', 'Invitación no disponible')

@section('content')
    <p>El enlace ya se usó, se canceló o venció. Pida una invitación nueva a quien se la envió.</p>
    <p class="mb-0"><a class="text-link" href="{{ route('login') }}">Ya tengo una cuenta</a></p>
@endsection

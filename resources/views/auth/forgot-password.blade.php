@extends('layouts.auth')
@section('title', 'Recuperar contraseña')

@section('content')
    <p>Escriba su correo y le enviaremos un enlace para cambiarla.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form.input name="email" label="Correo electrónico" type="email" autocomplete="username" required autofocus />
        <button class="btn btn-primary w-100" type="submit">Enviar enlace</button>
    </form>
    <p class="mt-3 mb-0"><a class="text-link" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection

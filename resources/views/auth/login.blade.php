@extends('layouts.auth')
@section('title', 'Iniciar sesión')

@section('content')
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-form.input name="email" label="Correo electrónico" type="email" autocomplete="username" required autofocus />
        <x-form.input name="password" label="Contraseña" type="password" autocomplete="current-password" required />
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Mantener la sesión abierta</label>
        </div>
        <button class="btn btn-primary w-100" type="submit">Iniciar sesión</button>
    </form>
    <p class="mt-3 mb-0"><a class="text-link" href="{{ route('password.request') }}">¿Olvidó su contraseña?</a></p>
@endsection

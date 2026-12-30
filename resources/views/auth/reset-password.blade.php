@extends('layouts.auth')
@section('title', 'Cambiar contraseña')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" label="Correo electrónico" type="email" :value="$request->query('email')" autocomplete="username" required />
        <x-form.input name="password" label="Contraseña nueva" type="password" help="Al menos 10 caracteres, con letras y números." autocomplete="new-password" required autofocus />
        <x-form.input name="password_confirmation" label="Escriba de nuevo la contraseña" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100" type="submit">Cambiar contraseña</button>
    </form>
@endsection

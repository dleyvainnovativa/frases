@extends('layouts.auth')
@section('title', 'Crear mi cuenta')

@section('content')
    <p>Entrará con <strong>{{ $invitation->email }}</strong> con el rol de {{ mb_strtolower($invitation->role->label()) }}.</p>
    <form method="POST" action="{{ route('invitations.store-account', $token) }}">
        @csrf
        <x-form.input name="name" label="Nombre" autocomplete="name" required autofocus />
        <x-form.input name="password" label="Contraseña" type="password" help="Al menos 10 caracteres, con letras y números." autocomplete="new-password" required />
        <x-form.input name="password_confirmation" label="Escriba de nuevo la contraseña" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100" type="submit">Crear cuenta</button>
    </form>
@endsection

@extends('layouts.auth')
@section('title', 'Confirmar contraseña')

@section('content')
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-form.input name="password" label="Contraseña" type="password" autocomplete="current-password" required autofocus />
        <button class="btn btn-primary w-100" type="submit">Confirmar</button>
    </form>
@endsection

@extends('layouts.app')
@section('title', 'Mis datos y contraseña')

@section('content')
    <header class="page-header">
        <h1>Mis datos y contraseña</h1>
    </header>
    <div class="row g-4">
        <div class="col-lg-6"><section class="panel h-100">
            <h2>Mis datos</h2>
            <form method="POST" action="{{ route('user-profile-information.update') }}">
                @csrf
                @method('PUT')
                <x-form.input name="name" label="Nombre" :value="auth()->user()->name" bag="updateProfileInformation" autocomplete="name" required />
                <x-form.textarea name="bio" label="Presentación (opcional)" :value="auth()->user()->bio" rows="3" maxlength="500" bag="updateProfileInformation" help="Aparece al final de los estudios que publique." />
                <dl>
                    <dt class="fw-semibold">Correo electrónico</dt>
                    <dd>{{ auth()->user()->email }}</dd>
                    <dt class="fw-semibold">Rol</dt>
                    <dd>{{ auth()->user()->role->label() }}</dd>
                </dl>
                <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar cambios</button>
            </form>
        </section></div>
        <div class="col-lg-6"><section class="panel h-100">
            <h2>Contraseña</h2>
            <form method="POST" action="{{ route('user-password.update') }}">
                @csrf
                @method('PUT')
                <x-form.input name="current_password" label="Contraseña actual" type="password" bag="updatePassword" autocomplete="current-password" required />
                <x-form.input name="password" label="Contraseña nueva" type="password" bag="updatePassword" help="Al menos 10 caracteres, con letras y números." autocomplete="new-password" required />
                <x-form.input name="password_confirmation" label="Escriba de nuevo la contraseña" type="password" bag="updatePassword" autocomplete="new-password" required />
                <button class="btn btn-primary" type="submit"><x-icon name="lock" /> Cambiar contraseña</button>
            </form>
        </section></div>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Invitaciones')

@section('content')
    <header class="page-header">
        <h1>Invitaciones</h1>
    </header>
    <form class="panel mb-4" method="POST" action="{{ route('admin.invitations.store') }}">
        @csrf
        <h2>Invitar a una persona</h2>
        <div class="row g-3 align-items-start">
        <div class="col-lg-5">
            <x-form.input name="email" label="Correo electrónico" type="email" autocomplete="off" required />
        </div>
        <div class="col-lg-3">
            <label class="form-label" for="role">Rol</label>
            <select @class(['form-select', 'is-invalid' => $errors->has('role')]) name="role" id="role">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', 'author') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-lg-auto">
            <span class="form-label d-none d-lg-block" aria-hidden="true">&nbsp;</span>
            <button class="btn btn-primary" type="submit"><x-icon name="mail" /> Enviar invitación</button>
        </div>
        </div>
    </form>
    <div class="panel overflow-x-auto">
    <h2>Invitaciones enviadas</h2>
    @if ($invitations->isEmpty())
        <p class="empty">Todavía no hay invitaciones.</p>
    @else
            <table class="table data-table">
                <thead>
                    <tr>
                        <th scope="col">Correo electrónico</th><th scope="col">Rol</th><th scope="col">Estado</th>
                        <th scope="col">Vence</th><th scope="col">Invitó</th><th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invitations as $invitation)
                        <tr>
                            <td class="primary-cell">{{ $invitation->email }}</td>
                            <td data-label="Rol">{{ $invitation->role->label() }}</td>
                            <td data-label="Estado">{{ $invitation->statusLabel() }}</td>
                            <td data-label="Vence">{{ $invitation->expires_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Invitó">{{ $invitation->inviter?->name }}</td>
                            <td class="text-lg-end">
                                @can('delete', $invitation)
                                    <form method="POST" action="{{ route('admin.invitations.destroy', $invitation) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger" type="submit" aria-label="Cancelar la invitación de {{ $invitation->email }}"><x-icon name="close" /> Cancelar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        {{ $invitations->links() }}
    @endif
    </div>
@endsection

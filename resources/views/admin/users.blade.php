@extends('layouts.app')
@section('title', 'Usuarios')

@section('content')
    <header class="page-header">
        <h1>Usuarios</h1>
        <a class="btn btn-primary" href="{{ route('admin.invitations.index') }}"><x-icon name="mail" /> Invitar a una persona</a>
    </header>
    <div class="panel overflow-x-auto">
        @include('admin.search')
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        @if ($users->isEmpty())
            <p class="empty">No se encontró a nadie.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Documentos</th><th scope="col">Costo de IA este mes</th><th scope="col">Función y acceso</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td class="primary-cell">{{ $user->name }}<span class="d-block fw-normal text-secondary text-break">{{ $user->email }}</span></td>
                            <td data-label="Documentos">{{ number_format($user->documents_count) }}</td>
                            <td data-label="Costo de IA este mes">{{ App\Services\AI\CostEstimator::format((float) $user->ai_cost) }}</td>
                            <td data-label="Función y acceso">
                                @if ($user->is(auth()->user()))
                                    {{ $user->role->label() }} (usted)
                                @else
                                    <form class="user-access" method="POST" action="{{ route('admin.users.update', $user) }}">
                                        @csrf
                                        @method('PUT')
                                        <select class="form-select" name="role" aria-label="Función de {{ $user->name }}">
                                            @foreach ($roles as $role)<option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>@endforeach
                                        </select>
                                        <select class="form-select" name="active" aria-label="Acceso de {{ $user->name }}">
                                            <option value="1" @selected($user->isActive())>Con acceso</option>
                                            <option value="0" @selected(! $user->isActive())>Sin acceso</option>
                                        </select>
                                        <button class="btn btn-secondary" type="submit" aria-label="Guardar los cambios de {{ $user->name }}">Guardar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $users->links() }}
        @endif
        <p class="form-text mb-0">Quitar el acceso cierra la sesión de esa persona. Sus documentos y artículos se conservan.</p>
    </div>
@endsection

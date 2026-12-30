@extends('layouts.app')
@section('title', 'Perspectivas filosóficas')

@section('content')
    <header class="page-header">
        <h1>Perspectivas filosóficas</h1>
        <a class="btn btn-primary" href="{{ route('admin.perspectives.create') }}"><x-icon name="plus" /> Nueva perspectiva</a>
    </header>
    <div class="panel overflow-x-auto">
        <table class="table data-table">
            <thead><tr><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estado</th><th scope="col">Versión</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($perspectives as $perspective)
                    <tr>
                        <td class="primary-cell">{{ $perspective->name }}</td>
                        <td data-label="Descripción">{{ $perspective->description }}</td>
                        <td data-label="Estado">{{ $perspective->enabled ? 'Activa' : 'Inactiva' }}</td>
                        <td data-label="Versión">{{ $perspective->prompt_version }}</td>
                        <td class="text-lg-end"><a class="btn btn-secondary" href="{{ route('admin.perspectives.edit', $perspective) }}" aria-label="Editar {{ $perspective->name }}"><x-icon name="edit" /> Editar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

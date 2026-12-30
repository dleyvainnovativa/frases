@extends('layouts.app')
@section('title', 'Plantillas')

@section('content')
    <header class="page-header"><h1>Plantillas</h1></header>
    @foreach ([['visual', 'Estilos del PDF', 'Nuevo estilo', $styles], ['content', 'Tipos de documento', 'Nuevo tipo de documento', $types]] as [$kind, $heading, $new, $templates])
        <div class="panel mb-4">
            <div class="panel-heading">
                <h2>{{ $heading }}</h2>
                <a class="btn btn-secondary" href="{{ route('admin.templates.create', $kind) }}"><x-icon name="plus" /> {{ $new }}</a>
            </div>
            <table class="table data-table">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estado</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($templates as $template)
                        <tr>
                            <td class="primary-cell">{{ $template->name }}</td>
                            <td data-label="Descripción">{{ $template->description }}</td>
                            <td data-label="Estado">{{ $template->enabled ? 'Activa' : 'Inactiva' }}</td>
                            <td class="text-lg-end"><a class="btn btn-secondary" href="{{ route('admin.templates.edit', $template) }}" aria-label="Editar {{ $template->name }}"><x-icon name="edit" /> Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection

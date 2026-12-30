@extends('layouts.app')
@section('title', 'Categorías')

@section('content')
    <header class="page-header">
        <h1>Categorías</h1>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}"><x-icon name="plus" /> Nueva categoría</a>
    </header>
    <div class="panel overflow-x-auto">
        @if ($categories->isEmpty())
            <p class="empty">Todavía no hay categorías. Sirven para ordenar los estudios publicados.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estudios</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td class="primary-cell">{{ $category->name }}</td>
                            <td data-label="Descripción">{{ $category->description }}</td>
                            <td data-label="Estudios">{{ $category->publications_count }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="{{ route('admin.categories.edit', $category) }}" aria-label="Editar {{ $category->name }}"><x-icon name="edit" /> Editar</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger" type="submit" aria-label="Eliminar {{ $category->name }}"><x-icon name="trash" /> Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

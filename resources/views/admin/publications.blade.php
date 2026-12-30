@extends('layouts.app')
@section('title', 'Publicaciones')

@section('content')
    <header class="page-header"><h1>Publicaciones</h1></header>
    <div class="panel overflow-x-auto">
        @include('admin.search', ['filter' => ['name' => 'visibilidad', 'label' => 'Quién puede verlo', 'value' => $visibility?->value, 'options' => ['' => 'Cualquiera de estas opciones', ...array_column(array_map(fn ($item) => [$item->value, $item->label()], $visibilities), 1, 0)]]])
        @if ($publications->isEmpty())
            <p class="empty">No hay artículos.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Título</th><th scope="col">Autor</th><th scope="col">Categoría</th><th scope="col">Quién puede verlo</th><th scope="col">Publicado</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($publications as $publication)
                        <tr>
                            <td class="primary-cell">{{ $publication->title }}</td>
                            <td data-label="Autor">{{ $publication->document->user->name }}</td>
                            <td data-label="Categoría">{{ $publication->category?->name ?? 'Ninguna' }}</td>
                            <td data-label="Quién puede verlo">{{ $publication->visibility->label() }}</td>
                            <td data-label="Publicado">{{ $publication->published_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="row-actions">
                                    @if ($publication->isVisible())<a class="btn btn-secondary" href="{{ $publication->url() }}" aria-label="Ver {{ $publication->title }}"><x-icon name="eye" /> Ver</a>@endif
                                    <a class="btn btn-secondary" href="{{ route('publication.edit', $publication->document) }}" aria-label="Cambiar {{ $publication->title }}"><x-icon name="edit" /> Cambiar</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $publications->links() }}
        @endif
    </div>
@endsection

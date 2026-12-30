@extends('layouts.app')
@section('title', 'Documentos')

@section('content')
    <header class="page-header"><h1>Documentos de todos</h1></header>
    <div class="panel overflow-x-auto">
        @include('admin.search', ['filter' => ['name' => 'estado', 'label' => 'Estado', 'value' => $status?->value, 'options' => ['' => 'Todos', ...array_column(array_map(fn ($item) => [$item->value, $item->label()], $statuses), 1, 0)]]])
        @if ($documents->isEmpty())
            <p class="empty">No hay documentos.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Título</th><th scope="col">Autor</th><th scope="col">Estado</th><th scope="col">Última modificación</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr>
                            <td class="primary-cell">{{ $document->title }}</td>
                            <td data-label="Autor">{{ $document->user->name }}</td>
                            <td data-label="Estado">{{ $document->status->label() }}@if ($document->publication?->isVisible())<span class="d-block text-secondary">Publicado</span>@endif</td>
                            <td data-label="Última modificación">{{ $document->updated_at->format('d/m/Y H:i') }}</td>
                            <td class="text-lg-end"><a class="btn btn-secondary" href="{{ route('documents.edit', $document) }}" aria-label="Abrir {{ $document->title }}"><x-icon name="file" /> Abrir</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $documents->links() }}
        @endif
    </div>
@endsection

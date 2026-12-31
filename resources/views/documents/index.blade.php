@extends('layouts.app')
@section('title', $archived ? 'Documentos archivados' : 'Mis documentos')

@section('content')
    <header class="page-header">
        <div>
            @if ($archived)
                <a class="text-link back-link" href="{{ route('documents.index') }}"><x-icon name="back" /> Mis documentos</a>
            @endif
            <h1>@yield('title')</h1>
        </div>
        @unless ($archived)
            <div class="head-actions">
                <a class="btn btn-secondary" href="{{ route('documents.index', ['archivados' => 1]) }}"><x-icon name="archive" /> Archivados</a>
                <a class="btn btn-secondary" href="{{ route('documents.import.create') }}"><x-icon name="download" /> Traer de ChatGPT o Claude</a>
                <a class="btn btn-primary" href="{{ route('documents.create') }}"><x-icon name="plus" /> Nuevo documento</a>
            </div>
        @endunless
    </header>
    <div class="panel overflow-x-auto">
        @if ($documents->isEmpty())
            <p class="empty">{{ $archived ? 'No hay documentos archivados.' : 'Todavía no tiene documentos.' }}</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Título</th><th scope="col">Estado</th><th scope="col">Última modificación</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr>
                            <td class="primary-cell"><a href="{{ route('documents.edit', $document) }}">{{ $document->title }}</a></td>
                            <td data-label="Estado"><x-document-status :document="$document" /></td>
                            <td data-label="Última modificación">{{ $document->updated_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('documents.duplicate', $document) }}">
                                        @csrf
                                        <button class="btn btn-secondary" type="submit" aria-label="Duplicar {{ $document->title }}"><x-icon name="copy" /> Duplicar</button>
                                    </form>
                                    @unless ($document->isInReview())
                                    <form method="POST" action="{{ route($archived ? 'documents.reactivate' : 'documents.archive', $document) }}">
                                        @csrf
                                        <button class="btn btn-secondary" type="submit" aria-label="{{ $archived ? 'Recuperar' : 'Archivar' }} {{ $document->title }}"><x-icon name="archive" /> {{ $archived ? 'Recuperar' : 'Archivar' }}</button>
                                    </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $documents->links() }}
        @endif
    </div>
@endsection

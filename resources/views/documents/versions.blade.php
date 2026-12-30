@extends('layouts.app')
@section('title', 'Versiones de '.$document->title)

@section('content')
    <header class="page-header document-head">
        <div>
            <a class="text-link back-link" href="{{ route('documents.edit', $document) }}"><x-icon name="back" /> Seguir editando</a>
            <h1>Versiones de «{{ $document->title }}»</h1>
        </div>
        <form method="POST" action="{{ route('documents.versions.store', $document) }}">
            @csrf
            <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar una versión</button>
        </form>
    </header>
    <div class="panel overflow-x-auto">
        <p>Una versión es una copia de todo el documento. Al recuperar una, el documento actual también se guarda como versión.</p>
        @if ($versions->isEmpty())
            <p class="empty">Todavía no hay versiones.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Versión</th><th scope="col">Fecha</th><th scope="col">Motivo</th><th scope="col">Secciones</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($versions as $version)
                        <tr>
                            <td class="primary-cell">Versión {{ $version->number }}</td>
                            <td data-label="Fecha">{{ $version->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Motivo">{{ $version->reason->label() }}</td>
                            <td data-label="Secciones">{{ count($version->snapshot['sections']) }}</td>
                            <td class="text-lg-end">
                                <form method="POST" action="{{ route('documents.versions.restore', [$document, $version]) }}">
                                    @csrf
                                    <button class="btn btn-secondary" type="submit" aria-label="Recuperar la versión {{ $version->number }}"><x-icon name="history" /> Recuperar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $versions->links() }}
        @endif
    </div>
@endsection

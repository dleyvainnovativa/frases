@extends('layouts.app')
@section('title', 'Vista previa de '.$document->title)

@section('content')
    <header class="page-header document-head">
        <div>
            <x-document-back :document="$document" />
            <p class="h1 mb-0">Vista previa</p>
        </div>
        @if ($document->isArchived() && auth()->user()->can('manage', $document))
            <form method="POST" action="{{ route('documents.reactivate', $document) }}">
                @csrf
                <button class="btn btn-primary" type="submit"><x-icon name="archive" /> Volver a borradores</button>
            </form>
        @endif
    </header>
    <x-document-tabs :document="$document" />
    <article class="document-sheet">
        @include('documents.article')
    </article>
@endsection

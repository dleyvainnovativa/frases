@extends('layouts.app')
@section('title', 'Revisar '.$snapshot['title'])

@section('content')
    <header class="page-header document-head">
        <div>
            <a class="text-link back-link" href="{{ route('reviews.index') }}"><x-icon name="back" /> Por revisar</a>
            <p class="h1 mb-0">Revisar documento</p>
            <p class="mb-0">{{ $review->user->name }} lo envió el {{ $review->created_at->format('d/m/Y') }} a las {{ $review->created_at->format('H:i') }}.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('documents.pdf', $document) }}" target="_blank" rel="noopener"><x-icon name="file" /> Abrir el PDF</a>
    </header>
    @if ($marks)
        <div class="alert alert-warning"><x-icon name="info" /> <span>{{ $marks === 1 ? 'Queda 1 aviso' : "Quedan $marks avisos" }} de «Requiere verificación» en el texto.</span></div>
    @endif
    <article class="document-sheet">
        @include('documents.article')
    </article>
    <section class="panel review-decision">
        <h2>Su decisión</h2>
        @can('decide', $review)
            <form class="mb-4" method="POST" action="{{ route('reviews.approve', $review) }}">
                @csrf
                <p>Al aprobarlo se publica de inmediato, visible para: {{ mb_strtolower(App\Enums\PublicationVisibility::from($review->settings['visibility'])->label()) }}.</p>
                <button class="btn btn-primary" type="submit"><x-icon name="check" /> Aprobar y publicar</button>
            </form>
            <form method="POST" action="{{ route('reviews.request-changes', $review) }}">
                @csrf
                <x-form.textarea name="comment" label="O pida cambios" rows="4" maxlength="3000" required help="El autor recibirá este comentario por correo." />
                <button class="btn btn-secondary" type="submit"><x-icon name="undo" /> Devolver con comentarios</button>
            </form>
        @else
            <p class="mb-0">Usted escribió este documento, así que debe revisarlo otra persona.</p>
        @endcan
    </section>
@endsection

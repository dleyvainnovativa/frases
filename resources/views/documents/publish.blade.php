@extends('layouts.app')
@section('title', 'Publicar '.$document->title)

@php
    $direct = auth()->user()->can('publishDirectly', $document);
    $published = $publication?->isVisible();
    $settings = $lastReview && $lastReview->status !== App\Enums\ReviewStatus::Approved ? $lastReview->settings : null;
    $value = fn ($name, $default) => old($name, $settings[$name] ?? $publication?->getRawOriginal($name) ?? $default);
@endphp

@section('content')
    <header class="page-header document-head">
        <div>
            <x-document-back :document="$document" />
            <h1>Publicar «{{ $document->title }}»</h1>
        </div>
    </header>
    <x-document-tabs :document="$document" />
    @error('document')<div class="alert alert-warning" role="alert"><x-icon name="info" /> {{ $message }}</div>@enderror

    @if ($publication)
        <section class="panel form-narrow mb-4">
            <h2>{{ $published ? 'Publicado' : 'Retirado' }}</h2>
            <p>Se publicó el {{ $publication->published_at->format('d/m/Y') }} a las {{ $publication->published_at->format('H:i') }}.
                {{ $hasChanges ? 'Desde entonces usted hizo cambios que los lectores todavía no ven.' : 'El artículo está al día.' }}</p>
            @if ($published)
                <div class="head-actions">
                    <a class="btn btn-primary" href="{{ $publication->url() }}"><x-icon name="eye" /> Ver el artículo</a>
                    <button class="btn btn-secondary" type="button" data-copy="{{ $publication->url() }}"><x-icon name="link" /> <span>Copiar enlace</span></button>
                </div>
            @endif
        </section>
    @endif

    @if ($document->isInReview())
        <section class="panel form-narrow">
            <h2>En revisión</h2>
            <p>Se envió el {{ $lastReview->created_at->format('d/m/Y') }} a las {{ $lastReview->created_at->format('H:i') }}. Se publicará cuando lo aprueben. Mientras tanto no se puede editar.</p>
            <form method="POST" action="{{ route('publication.withdraw', $document) }}">
                @csrf
                <button class="btn btn-secondary" type="submit"><x-icon name="undo" /> Cancelar el envío y seguir editando</button>
            </form>
        </section>
    @elseif ($document->isArchived())
        <section class="panel form-narrow">
            <p class="mb-0">Este documento está archivado. Vuelva a pasarlo a borradores para publicar cambios.</p>
        </section>
    @else
        @if ($lastReview?->status === App\Enums\ReviewStatus::ChangesRequested)
            <section class="panel form-narrow mb-4 review-comment">
                <h2>Cambios solicitados</h2>
                <p class="mb-2">{{ $lastReview->reviewer?->name ?? 'Quien revisó' }}, {{ $lastReview->decided_at->format('d/m/Y') }}:</p>
                <blockquote>{!! nl2br(e($lastReview->comment)) !!}</blockquote>
            </section>
        @endif
        <form class="panel form-narrow" method="POST" action="{{ route('publication.store', $document) }}">
            @csrf
            <h2>{{ $publication ? 'Opciones del artículo' : 'Antes de publicar' }}</h2>
            @if ($marks)
                <div class="alert alert-warning"><x-icon name="info" /> <span>{{ $marks === 1 ? 'Queda 1 aviso' : "Quedan $marks avisos" }} de «Requiere verificación». Revise esas fuentes y borre el aviso, o los lectores lo verán.</span></div>
            @endif
            @if ($emptySections)
                <p>{{ $emptySections === 1 ? 'Hay 1 sección sin texto. No aparecerá' : "Hay $emptySections secciones sin texto. No aparecerán" }} en el artículo ni en el PDF.</p>
            @endif
            <fieldset class="mb-3">
                <legend class="h3">Quién puede verlo</legend>
                @foreach (App\Enums\PublicationVisibility::cases() as $visibility)
                    @if ($publication || $visibility !== App\Enums\PublicationVisibility::Private)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="visibility" id="ver-{{ $visibility->value }}" value="{{ $visibility->value }}" @checked($value('visibility', 'public') === $visibility->value)>
                            <label class="form-check-label" for="ver-{{ $visibility->value }}"><strong>{{ $visibility->label() }}.</strong> {{ $visibility->description() }}</label>
                        </div>
                    @endif
                @endforeach
            </fieldset>
            <label class="form-label" for="category_id">Categoría (opcional)</label>
            <select class="form-select mb-3" id="category_id" name="category_id">
                <option value="">Sin categoría</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) $value('category_id', 0) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="allows_pdf" value="0">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="allows_pdf" id="allows_pdf" value="1" @checked($value('allows_pdf', 1))>
                <label class="form-check-label" for="allows_pdf">Los lectores pueden descargar el PDF</label>
            </div>
            <div class="head-actions">
                @if (! $publication || $hasChanges)
                    <button class="btn btn-primary" type="submit"><x-icon name="send" />
                        {{ match (true) {
                            ! $direct => $publication ? 'Enviar los cambios a revisión' : 'Enviar a revisión',
                            $publication !== null => 'Publicar los cambios',
                            default => 'Publicar',
                        } }}</button>
                @endif
                @if ($publication)
                    <button class="btn btn-secondary" type="submit" name="_method" value="PUT"><x-icon name="check" /> Guardar solo estas opciones</button>
                @endif
            </div>
            @unless ($direct)
                <p class="form-text mt-3 mb-0">Otra persona lo leerá antes de que se publique. Usted recibirá un correo con la respuesta.</p>
            @endunless
        </form>
    @endif
@endsection

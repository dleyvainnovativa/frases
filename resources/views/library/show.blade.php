@extends('layouts.public')
@section('title', $publication->title)

@php $listed = $publication->visibility === App\Enums\PublicationVisibility::Public; @endphp

@push('head')
    @vite('resources/js/reader.js')
    <meta name="description" content="{{ $publication->excerpt }}">
    <meta name="author" content="{{ $author->name }}">
    <link rel="canonical" href="{{ $publication->url() }}">
    @unless ($listed)
        <meta name="robots" content="noindex, nofollow">
        <meta name="referrer" content="same-origin">
    @endunless
    <meta property="og:type" content="article">
    <meta property="og:locale" content="es_MX">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $publication->title }}">
    <meta property="og:description" content="{{ $publication->excerpt }}">
    <meta property="og:url" content="{{ $publication->url() }}">
    <meta property="article:published_time" content="{{ $publication->first_published_at->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ $publication->published_at->toIso8601String() }}">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $publication->title,
        'description' => $publication->excerpt,
        'inLanguage' => 'es-MX',
        'author' => ['@type' => 'Person', 'name' => $author->name],
        'datePublished' => $publication->first_published_at->toIso8601String(),
        'dateModified' => $publication->published_at->toIso8601String(),
        'mainEntityOfPage' => $publication->url(),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('masthead-action')
    @if ($publication->allows_pdf)
        <a class="text-action masthead-pdf" href="{{ route('library.pdf', $publication) }}"><x-icon name="arrow-down" /> Descargar PDF</a>
    @endif
    <button class="text-action index-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="indice"><x-icon name="menu" /> Índice</button>
@endsection

@section('index')
    <dialog class="side-drawer index-drawer" id="indice" aria-labelledby="indice-titulo">
        <div class="drawer-head">
            <h2 id="indice-titulo">Índice del estudio</h2>
            <button type="button" data-close aria-label="Cerrar el índice"><x-icon name="close" /></button>
        </div>
        <p class="drawer-title">{{ $snapshot['title'] }}</p>
        <nav aria-label="Secciones del estudio">@include('library.study-index')</nav>
        @include('library.text-size')
        <div class="drawer-actions">
            <a class="text-action" href="#contenido"><x-icon name="up" /> Volver al inicio</a>
            @if ($publication->allows_pdf)<a class="text-action" href="{{ route('library.pdf', $publication) }}"><x-icon name="arrow-down" /> Descargar PDF</a>@endif
            <a class="text-action" href="{{ route('library.index') }}"><x-icon name="book" /> Todos los estudios</a>
        </div>
    </dialog>
@endsection

@section('content')
    <header class="study-cover">
        <p class="study-kicker">{{ $publication->category?->name ?? 'Estudio filosófico' }}</p>
        <h1>{{ $snapshot['title'] }}</h1>
        @if ($snapshot['description'])<p class="study-description">{{ $snapshot['description'] }}</p>@endif
        <ul class="study-byline">
            <li><strong>{{ $author->name }}</strong></li>
            <li>{{ $publication->first_published_at->translatedFormat('j \d\e F \d\e Y') }}</li>
            <li>{{ $minutes }} min de lectura</li>
        </ul>
        <div class="ornament" aria-hidden="true">✦</div>
    </header>
    <div class="reader-layout">
        <aside class="reader-rail" aria-label="Índice del estudio">
            <nav aria-labelledby="en-este-estudio">
                <h2 id="en-este-estudio">En este estudio</h2>
                @include('library.study-index')
            </nav>
            @include('library.text-size')
        </aside>
        <article class="study">
            @foreach ($sections as $section)
                @if (! $loop->first)<div class="ornament" aria-hidden="true">✦</div>@endif
                @if ($section['phrases'])
                    <section class="study-section study-opening" id="{{ $section['id'] }}">
                        @if ($section['title'] !== '')<h2>{{ $section['title'] }}</h2>@endif
                        @foreach ($section['phrases'] as $phrase)
                            <blockquote>
                                <p>“{!! nl2br(e(trim($phrase['text'], " \n\r\t\"“”"))) !!}”</p>
                                @if ($phrase['author'] ?? null)<cite>{{ $phrase['author'] }}</cite>@endif
                            </blockquote>
                        @endforeach
                    </section>
                @else
                    <section @class(['study-section', 'with-drop-cap' => $section['dropCap']]) id="{{ $section['id'] }}">
                        @if ($section['title'] !== '')<h2>{{ $section['title'] }}</h2>@endif
                        <div class="document-body">{!! $section['html'] !!}</div>
                    </section>
                @endif
            @endforeach
            <footer>
                <div class="study-end">
                    <p>Fin del estudio</p>
                    <div class="study-actions">
                        @can('manage', $publication->document)
                            <a class="text-action" href="{{ route('publication.edit', $publication->document) }}"><x-icon name="edit" /> Administrar</a>
                        @endcan
                        <button class="text-action" type="button" data-copy="{{ $publication->url() }}" data-share="{{ $publication->title }}"><x-icon name="share" /> <span>Compartir estudio</span></button>
                    </div>
                </div>
                @if ($author->bio)<p class="study-author"><strong>{{ $author->name }}.</strong> {{ $author->bio }}</p>@endif
                @if (! $publication->published_at->isSameDay($publication->first_published_at))
                    <p class="mt-3 mb-0">Actualizado el {{ $publication->published_at->translatedFormat('j \d\e F \d\e Y') }}.</p>
                @endif
                @if ($publication->perspectives->isNotEmpty())
                    <ul class="study-topics" aria-label="Perspectivas">
                        @foreach ($publication->perspectives as $perspective)
                            <li><a href="{{ route('library.index', ['perspectiva' => $perspective->slug]) }}">{{ $perspective->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </footer>
        </article>
        @if ($publication->perspectives->isNotEmpty())
            <aside class="reader-margin" aria-labelledby="perspectivas">
                <h2 id="perspectivas">Perspectivas</h2>
                <ul>
                    @foreach ($publication->perspectives as $perspective)
                        <li><a href="{{ route('library.index', ['perspectiva' => $perspective->slug]) }}">{{ $perspective->name }}</a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
    @if ($related->isNotEmpty())
        <section class="study-related" aria-labelledby="relacionados">
            <h2 id="relacionados">Continúe su lectura</h2>
            @include('library.study-list', ['publications' => $related, 'heading' => 'h3'])
        </section>
    @endif
@endsection

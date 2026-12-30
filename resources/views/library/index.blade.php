@extends('layouts.public')
@php
    $heading = $category?->name ?? $perspective?->name ?? 'Estudios';
    $filtered = $search !== '' || $category || $perspective;
@endphp
@section('title', $heading)

@push('head')
    <meta name="description" content="{{ $category?->description ?: $perspective?->description ?: 'Estudios y reflexiones filosóficas publicados en '.config('app.name').'.' }}">
    {{-- Search results and combined filters are not pages of their own for search engines. --}}
    @if ($search !== '' || ($category && $perspective))
        <meta name="robots" content="noindex">
    @endif
    <link rel="canonical" href="{{ route('library.index', array_filter(['categoria' => $category?->slug, 'perspectiva' => $perspective?->slug, 'page' => $publications->currentPage() > 1 ? $publications->currentPage() : null])) }}">
@endpush

@section('content')
    <header class="study-cover">
        <h1>{{ $heading }}</h1>
        @if ($category?->description)<p class="study-description mb-0">{{ $category->description }}</p>@endif
    </header>
    <div class="library-page">
    <form class="library-search" method="GET" action="{{ route('library.index') }}" role="search">
        <div class="library-search-text">
            <label class="form-label" for="buscar">Buscar</label>
            <input class="form-control" type="search" id="buscar" name="buscar" value="{{ $search }}" maxlength="100">
        </div>
        @foreach ([['categoria', 'Categoría', 'Todas', $categories, $category], ['perspectiva', 'Perspectiva', 'Todas', $perspectives, $perspective]] as [$name, $label, $all, $options, $chosen])
            @if ($options->isNotEmpty())
                <div>
                    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                    <select class="form-select" id="{{ $name }}" name="{{ $name }}">
                        <option value="">{{ $all }}</option>
                        @foreach ($options as $option)
                            <option value="{{ $option->slug }}" @selected($chosen?->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @endforeach
        <button class="btn btn-primary" type="submit"><x-icon name="search" /> Buscar</button>
    </form>
    @if ($publications->isEmpty())
        <div>
            <p class="empty">{{ $filtered ? 'No encontramos estudios con esa búsqueda.' : 'Todavía no hay estudios publicados.' }}</p>
            @if ($filtered)<a class="btn btn-secondary" href="{{ route('library.index') }}">Ver todos los estudios</a>@endif
        </div>
    @else
        @include('library.study-list', ['heading' => 'h2'])
        {{ $publications->links() }}
    @endif
    </div>
@endsection

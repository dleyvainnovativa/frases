@extends('layouts.app')
@section('title', $document->exists ? 'Título y frases' : 'Nuevo documento')

@php
    $phrases = old('phrases', $document->exists ? $document->phrases->map->only('text', 'author')->all() : []);
    $phrases = array_values($phrases) ?: [['text' => '', 'author' => '']];
@endphp

@section('content')
    <header class="page-header">
        <div>
            <a class="text-link back-link" href="{{ $document->exists ? route('documents.edit', $document) : route('documents.index') }}"><x-icon name="back" /> {{ $document->exists ? 'Volver al documento' : 'Mis documentos' }}</a>
            <h1>@yield('title')</h1>
        </div>
    </header>
    <form class="panel form-narrow" method="POST" action="{{ $document->exists ? route('documents.update', $document) : route('documents.store') }}">
        @csrf
        @if ($document->exists) @method('PUT') @endif
        <x-form.input name="title" label="Título" :value="$document->title" maxlength="255" required />
        <x-form.input name="description" label="Subtítulo (opcional)" :value="$document->description" maxlength="500" help="Por ejemplo: Una reflexión desde la filosofía y la fe" />

        <fieldset class="mt-4">
            <legend class="h2">Frases</legend>
            @error('phrases')<p class="text-danger fw-semibold" role="alert">{{ $message }}</p>@enderror
            <div data-phrases>
                @foreach ($phrases as $index => $phrase)
                    @include('documents.phrase-fields')
                @endforeach
            </div>
            <button class="btn btn-secondary" type="button" data-add-phrase><x-icon name="plus" /> Agregar otra frase</button>
            <template data-phrase-template>@include('documents.phrase-fields', ['index' => '__INDEX__', 'phrase' => ['text' => '', 'author' => '']])</template>
        </fieldset>

        <fieldset class="mt-4 mb-4">
            <legend class="h2">Tipo de análisis</legend>
            @foreach ($modes as $mode)
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="analysis_mode" id="modo-{{ $mode->value }}" value="{{ $mode->value }}" @checked(old('analysis_mode', $document->analysis_mode->value) === $mode->value)>
                    <label class="form-check-label" for="modo-{{ $mode->value }}"><strong>{{ $mode->label() }}.</strong> {{ $mode->description() }}</label>
                </div>
            @endforeach
        </fieldset>

        @unless ($document->exists)
            <fieldset class="mt-4 mb-4">
                <legend class="h2">Tipo de documento</legend>
                @foreach ($templates as $template)
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="template" id="plantilla-{{ $template->slug }}" value="{{ $template->slug }}" @checked(old('template', $templates->first()->slug) === $template->slug)>
                        <label class="form-check-label" for="plantilla-{{ $template->slug }}"><strong>{{ $template->name }}.</strong> {{ $template->description }}</label>
                    </div>
                @endforeach
                <p class="form-text">Después puede agregar, quitar o mover secciones.</p>
            </fieldset>
        @endunless

        <button class="btn btn-primary" type="submit"><x-icon name="check" /> {{ $document->exists ? 'Guardar cambios' : 'Crear documento' }}</button>
    </form>
@endsection

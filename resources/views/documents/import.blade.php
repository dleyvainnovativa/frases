@extends('layouts.app')
@section('title', 'Traer un estudio de ChatGPT o Claude')

@push('head')
    @vite('resources/js/import-page.js')
@endpush

@section('content')
    <header class="page-header">
        <div>
            <a class="text-link back-link" href="{{ route('documents.index') }}"><x-icon name="back" /> Mis documentos</a>
            <h1>@yield('title')</h1>
            <p class="mb-0">El estudio se escribe con la cuenta que usted ya tiene en ChatGPT o Claude, sin costo adicional aquí. Al final se guarda como un documento nuevo.</p>
        </div>
    </header>
    <div class="panel form-narrow" id="importar" data-url="{{ route('documents.import.store', absolute: false) }}">
        <form class="import-step">
            <h2><span class="step-number">1</span> Diga qué estudio quiere</h2>
            <label class="form-label" for="tema">Tema o frase</label>
            <textarea class="form-control mb-3" id="tema" name="topic" rows="3" maxlength="3000" required placeholder="Por ejemplo: La confianza que las personas ponen en un notario"></textarea>
            <label class="form-label" for="autor">Autor, si es una frase (opcional)</label>
            <input class="form-control mb-3" id="autor" name="author" maxlength="255">
            <fieldset class="mb-3">
                <legend class="form-label">Tipo de documento</legend>
                @foreach ($templates as $template)
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="template" id="plantilla-{{ $template->slug }}" value="{{ $template->slug }}" @checked($loop->first)>
                        <label class="form-check-label" for="plantilla-{{ $template->slug }}"><strong>{{ $template->name }}.</strong> {{ $template->description }}</label>
                    </div>
                @endforeach
            </fieldset>
            <fieldset class="mb-3">
                <legend class="form-label">Perspectivas</legend>
                <div class="choice-grid">
                    @foreach ($perspectives as $perspective)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="perspectives" value="{{ $perspective->id }}" id="perspectiva-{{ $perspective->id }}">
                            <label class="form-check-label" for="perspectiva-{{ $perspective->id }}">{{ $perspective->name }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
            @include('imports.writing-fields')
        </form>
        @include('imports.steps')
    </div>
@endsection

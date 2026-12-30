@extends('layouts.app')
@section('title', 'PDF de '.$document->title)

@section('content')
    <header class="page-header document-head">
        <div>
            <x-document-back :document="$document" />
            <h1>PDF de «{{ $document->title }}»</h1>
        </div>
        <a class="btn btn-primary" href="{{ route('documents.pdf', [$document, 'descargar' => 1]) }}"><x-icon name="arrow-down" /> Descargar PDF</a>
    </header>
    <x-document-tabs :document="$document" />
    <div class="print-layout">
        @can('update', $document)
            <form class="panel print-options" method="POST" action="{{ route('documents.print.update', $document) }}">
                @csrf
                @method('PUT')
                <fieldset class="mb-3">
                    <legend class="h2">Estilo</legend>
                    @foreach ($styles as $style)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="style" id="estilo-{{ $style->slug }}" value="{{ $style->slug }}" @checked($print['style'] === $style->slug)>
                            <label class="form-check-label" for="estilo-{{ $style->slug }}"><strong>{{ $style->name }}.</strong> {{ $style->description }}</label>
                        </div>
                    @endforeach
                </fieldset>
                <label class="form-label" for="paper">Tamaño de hoja</label>
                <select class="form-select mb-3" id="paper" name="paper">
                    @foreach (App\Enums\PaperSize::cases() as $paper)
                        <option value="{{ $paper->value }}" @selected($print['paper'] === $paper->value)>{{ $paper->label() }}</option>
                    @endforeach
                </select>
                @foreach (['cover' => 'Portada', 'contents' => 'Índice con números de página'] as $name => $label)
                    <input type="hidden" name="{{ $name }}" value="0">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="{{ $name }}" id="{{ $name }}" value="1" @checked($print[$name])>
                        <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
                    </div>
                @endforeach
                <button class="btn btn-secondary w-100 mt-3" type="submit"><x-icon name="refresh" /> Aplicar al PDF</button>
            </form>
        @endcan
        <div class="print-view">
            <iframe src="{{ route('documents.pdf', $document) }}#view=FitH" title="PDF de {{ $document->title }}"></iframe>
            {{-- Phones and tablets do not show a PDF inside a page. --}}
            <a class="btn btn-secondary print-open" href="{{ route('documents.pdf', $document) }}" target="_blank" rel="noopener"><x-icon name="eye" /> Abrir el PDF</a>
        </div>
    </div>
@endsection

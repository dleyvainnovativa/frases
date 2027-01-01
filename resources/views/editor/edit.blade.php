@extends('layouts.app')
@section('title', $document->title)
@section('page-class', 'page-workspace')

@push('head')
    @vite('resources/js/editor/index.js')
@endpush

@section('content')
    <header class="page-header document-head">
        <div>
            <a class="text-link back-link" href="{{ route('documents.index') }}"><x-icon name="back" /> Mis documentos</a>
            <h1>{{ $document->title }}</h1>
            <div class="document-meta">
                <span><x-document-status :document="$document" /></span>
            </div>
        </div>
    </header>

    <div class="workspace">
        <aside class="panel outline" aria-label="Secciones del documento">
            <div class="outline-head">
                <h2>Mi documento</h2>
                {{-- document-actions.js moves this over the editor while the list is hidden or above it. --}}
                <div class="document-actions">
                    <span id="estado" class="save-state" role="status" data-state="saved"><x-icon name="check" /><span>Cambios guardados</span></span>
                    <a class="btn btn-primary" href="{{ route('publication.edit', $document) }}"><x-icon name="send" /> Publicar</a>
                    <div class="dropdown">
                        <button class="btn btn-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"><span>Opciones<span class="long"> del documento</span></span> <x-icon name="down" /></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item text-decoration-none" href="{{ route('documents.details', $document) }}"><x-icon name="edit" /> Título y frases</a></li>
                            <li><a class="dropdown-item text-decoration-none" href="{{ route('documents.versions', $document) }}"><x-icon name="history" /> Versiones</a></li>
                            <li><a class="dropdown-item text-decoration-none" href="{{ route('documents.preview', $document) }}"><x-icon name="eye" /> Vista previa y PDF</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="outline-body">
                <p class="outline-label">Secciones del estudio</p>
                <ul id="indice"></ul>
                <div class="outline-footer">
                    <button class="btn btn-secondary w-100" type="button" id="agregar-seccion"><x-icon name="plus" /> Añadir sección</button>
                    <button class="btn btn-secondary w-100 mt-2" type="button" id="traer-secciones"><x-icon name="download" /> Traer de ChatGPT o Claude</button>
                </div>
            </div>
        </aside>
        <section class="editor" aria-label="Editor del documento">
            <div class="editor-bar">
                @include('editor.toolbar')
            </div>
            <div class="editor-subbar">
                <button class="tool tool-text " type="button" id="mostrar-secciones" aria-expanded="true"><x-icon name="list" /><span>Ocultar secciones</span></button>
                <button class="tool tool-text" type="button" id="mostrar-asistente" aria-expanded="true" aria-controls="asistente"><x-icon name="spark" /><span>Asistente de IA</span></button>
                <label class="ms-auto" for="zoom">Tamaño de la hoja</label>
                <select class="form-select" id="zoom">
                    <option value="100">Normal</option>
                    <option value="120">Grande</option>
                    <option value="145">Muy grande</option>
                </select>
            </div>
            <div class="stage">
                <article class="document-sheet">
                    <header class="document-heading">
                        <h2>{{ $document->title }}</h2>
                        @if ($document->description)<p>{{ $document->description }}</p>@endif
                    </header>
                    <div class="section-suggestions" id="sugerencias-documento"></div>
                    <div id="secciones"></div>
                </article>
            </div>
        </section>
        @include('editor.assistant')
    </div>

    <div class="notice" id="aviso" role="status" hidden>
        <span class="notice-text"></span>
        <button class="btn btn-secondary notice-action" type="button"></button>
        <button class="btn notice-close" type="button" aria-label="Cerrar aviso"><x-icon name="close" /></button>
    </div>

    <template id="indice-template">
        <li>
            <button class="navitem" type="button"><x-icon name="file" /><span class="navitem-name"></span></button>
            <span class="drag-handle" title="Arrastre para cambiar el orden" aria-hidden="true"><x-icon name="drag" /></span>
        </li>
    </template>

    <template id="section-template">
        <section class="document-section">
            <div class="section-title">
                <textarea class="section-name" rows="1" maxlength="255" placeholder="Sin título"></textarea>
                @include('editor.section-menu')
            </div>
            @include('editor.conflict')
            <div class="section-text"></div>
            <div class="section-suggestions"></div>
        </section>
    </template>

    <template id="phrases-template">
        <section class="document-section">
            <div class="section-title">
                <textarea class="section-name" rows="1" maxlength="255" placeholder="Sin título"></textarea>
                @include('editor.section-menu', ['phrases' => true])
            </div>
            @include('editor.conflict')
            @include('editor.phrases', ['phrases' => $document->phrases])
            <a class="text-link" href="{{ route('documents.details', $document) }}"><x-icon name="edit" class="me-2" /> Cambiar las frases</a>
            <div class="section-suggestions"></div>
        </section>
    </template>

    @include('editor.dialogs')
    @include('editor.import-dialog')

    <script type="application/json" id="datos">{!! json_encode([
        'url' => route('documents.edit', $document, absolute: false),
        'assets' => $document->assets->pluck('id'),
        'sections' => $sections,
        'configured' => $aiConfigured,
        'estimates' => $estimates,
        'studies' => $studies,
        'spent' => $spent,
        'pesosPerDollar' => (float) config('ai.pesos_per_dollar'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

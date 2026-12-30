@extends('layouts.app')
@php
    use App\Http\Requests\TemplateRequest;

    $visual = $template->kind === App\Enums\TemplateKind::Visual;
    $labels = fn (array $cases) => array_column(array_map(fn ($case) => [$case->value, $case->label()], $cases), 1, 0);
    $fonts = array_combine(TemplateRequest::FONTS, TemplateRequest::FONTS);
@endphp
@section('title', match (true) {
    $template->exists => $template->name,
    $visual => 'Nuevo estilo del PDF',
    default => 'Nuevo tipo de documento',
})

@section('content')
    <header class="page-header">
        <div>
            <a class="text-link back-link" href="{{ route('admin.templates.index') }}"><x-icon name="back" /> Plantillas</a>
            <h1>@yield('title')</h1>
        </div>
    </header>
    <form class="panel form-narrow" method="POST" action="{{ $template->exists ? route('admin.templates.update', $template) : route('admin.templates.store', $template->kind) }}">
        @csrf
        @if ($template->exists) @method('PUT') @endif
        <x-form.input name="name" label="Nombre" :value="$template->name" maxlength="120" required />
        <x-form.textarea name="description" label="Descripción" :value="$template->description" rows="2" maxlength="500" required />
        @if ($visual)
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><x-form.select name="body_font" label="Letra del texto" :options="$fonts" :value="$config['body_font']" /></div>
                <div class="col-sm-6"><x-form.select name="heading_font" label="Letra de los títulos" :options="$fonts" :value="$config['heading_font']" /></div>
                <div class="col-sm-6"><x-form.input name="size" label="Tamaño de letra (puntos)" type="number" step="0.5" min="9" max="18" :value="$config['size']" required /></div>
                <div class="col-sm-6"><x-form.input name="line_height" label="Espacio entre renglones" type="number" step="0.05" min="1" max="2.5" :value="$config['line_height']" required /></div>
                <div class="col-sm-6"><x-form.input name="margin" label="Margen (milímetros)" type="number" step="0.1" min="15" max="45" :value="$config['margin']" required /></div>
                <div class="col-sm-6"><x-form.select name="align" label="Alineación del texto" :options="['left' => 'A la izquierda', 'justify' => 'Justificada']" :value="$config['align']" /></div>
                <div class="col-sm-4"><x-form.input name="text_color" label="Color del texto" type="color" class="form-control-color" :value="$config['text_color']" required /></div>
                <div class="col-sm-4"><x-form.input name="heading_color" label="Color de los títulos" type="color" class="form-control-color" :value="$config['heading_color']" required /></div>
                <div class="col-sm-4"><x-form.input name="accent_color" label="Color de las líneas" type="color" class="form-control-color" :value="$config['accent_color']" required /></div>
                <div class="col-sm-6"><x-form.select name="page_number" label="Número de página" :options="TemplateRequest::PAGE_NUMBERS" :value="$config['page_number']" /></div>
                <div class="col-sm-6"><x-form.select name="header" label="Título arriba de cada página" :options="[1 => 'Sí', 0 => 'No']" :value="(int) $config['header']" /></div>
            </div>
            @if ($template->exists)<p>Los cambios se aplican a todos los documentos que usan este estilo, también al PDF de los artículos publicados.</p>@endif
        @else
            <x-form.textarea name="sections" label="Secciones" :value="TemplateRequest::sectionLines($config['sections'])" rows="8" required help="Una por línea, en orden. «Perspectivas» agrega una sección por cada perspectiva elegida abajo. La frase central se agrega siempre al principio." />
            <fieldset class="mb-3">
                <legend class="form-label">Perspectivas</legend>
                @foreach ($perspectives as $perspective)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="perspectives[]" id="perspective-{{ $perspective->id }}" value="{{ $perspective->slug }}" @checked(in_array($perspective->slug, $errors->any() ? old('perspectives', []) : $config['perspectives'], true))>
                        <label class="form-check-label" for="perspective-{{ $perspective->id }}">{{ $perspective->name }}</label>
                    </div>
                @endforeach
            </fieldset>
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><x-form.select name="depth" label="Profundidad" :options="$labels(App\Enums\AnalysisDepth::cases())" :value="$config['depth']" /></div>
                <div class="col-sm-6"><x-form.select name="tone" label="Tono" :options="$labels(App\Enums\WritingTone::cases())" :value="$config['tone']" /></div>
                <div class="col-sm-6"><x-form.select name="style" label="Estilo del PDF" :options="$styles->pluck('name', 'slug')" :value="$config['style']" /></div>
            </div>
            <x-form.textarea name="instructions" label="Indicaciones para la IA (opcional)" :value="$config['instructions']" rows="4" maxlength="1000" />
            @if ($template->exists)<p>Los cambios se aplican a los documentos nuevos.</p>@endif
        @endif
        <x-form.input name="position" label="Orden en la lista" type="number" min="0" max="999" :value="$template->position" required />
        <div class="mb-4"><x-form.select name="enabled" label="Estado" :options="[1 => 'Activa', 0 => 'Inactiva']" :value="(int) $template->enabled" /></div>
        <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar</button>
    </form>
@endsection

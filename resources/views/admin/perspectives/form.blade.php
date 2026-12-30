@extends('layouts.app')
@section('title', $perspective->exists ? 'Editar perspectiva' : 'Nueva perspectiva')

@section('content')
    <header class="page-header">
        <div>
            <a class="text-link back-link" href="{{ route('admin.perspectives.index') }}"><x-icon name="back" /> Perspectivas filosóficas</a>
            <h1>@yield('title')</h1>
        </div>
    </header>
    <form class="panel form-narrow" method="POST" action="{{ $perspective->exists ? route('admin.perspectives.update', $perspective) : route('admin.perspectives.store') }}">
        @csrf
        @if ($perspective->exists) @method('PUT') @endif
        <x-form.input name="name" label="Nombre" :value="$perspective->name" maxlength="120" required />
        <x-form.textarea name="description" label="Descripción" :value="$perspective->description" rows="2" maxlength="500" required />
        <x-form.textarea name="ai_instructions" label="Instrucciones para la IA" :value="$perspective->ai_instructions" rows="7" maxlength="5000" required />
        <x-form.textarea name="objectives" label="Objetivos del análisis" :value="implode(PHP_EOL, $perspective->objectives)" rows="4" required help="Uno por línea." />
        <x-form.textarea name="recommended_sources" label="Fuentes recomendadas" :value="implode(PHP_EOL, $perspective->recommended_sources)" rows="4" help="Una por línea." />
        <x-form.input name="position" label="Orden en la lista" type="number" min="1" max="999" :value="$perspective->position" required />
        <input type="hidden" name="enabled" value="0">
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="enabled" id="enabled" value="1" @checked(old('enabled', $perspective->enabled))>
            <label class="form-check-label" for="enabled">Activa. Los autores pueden elegirla en sus estudios.</label>
        </div>
        <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar</button>
    </form>
@endsection

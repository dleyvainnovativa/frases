@extends('layouts.app')
@section('title', $category->exists ? 'Editar categoría' : 'Nueva categoría')

@section('content')
    <header class="page-header">
        <div>
            <a class="text-link back-link" href="{{ route('admin.categories.index') }}"><x-icon name="back" /> Categorías</a>
            <h1>@yield('title')</h1>
        </div>
    </header>
    <form class="panel form-narrow" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <x-form.input name="name" label="Nombre" :value="$category->name" maxlength="120" required />
        <x-form.textarea name="description" label="Descripción (opcional)" :value="$category->description" rows="2" maxlength="500" />
        <x-form.input name="position" label="Orden en la lista" type="number" min="1" max="999" :value="$category->position" required />
        <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar</button>
    </form>
@endsection

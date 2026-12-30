@extends('layouts.base')
@section('body-class', 'reader')

@section('body')
    <a class="visually-hidden-focusable position-absolute p-2 bg-white" href="#contenido">Ir al contenido</a>
    <header class="masthead" data-bar>
        <div @class(['masthead-inner', 'has-index' => $__env->hasSection('index')])>
            @hasSection('index')
                <a class="masthead-back" href="{{ route('library.index') }}"><x-icon name="back" /> Todos los estudios</a>
            @endif
            <a class="masthead-brand" href="{{ route('library.index') }}">
                <span class="masthead-name">{{ config('app.name') }}</span>
                @if (config('app.tagline'))<span class="masthead-tagline">{{ config('app.tagline') }}</span>@endif
            </a>
            <div class="masthead-right">
                @hasSection('masthead-action')
                    @yield('masthead-action')
                @else
                    @auth<a class="text-action" href="{{ route('documents.index') }}"><x-icon name="file" /> Mis documentos</a>@endauth
                @endif
            </div>
        </div>
        @hasSection('index')<div class="reading-line" aria-hidden="true"><span></span></div>@endif
    </header>
    @yield('index')
    <main id="contenido">
        @yield('content')
    </main>
    <footer class="reader-footer">
        <div>
            <span class="masthead-name">{{ config('app.name') }}</span>
            <p>Un espacio para el pensamiento, la filosofía y la reflexión.</p>
        </div>
    </footer>
@endsection

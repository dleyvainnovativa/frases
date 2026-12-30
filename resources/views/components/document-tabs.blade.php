@props(['document'])
<nav class="document-tabs" aria-label="Formas de ver el documento">
    @foreach ([['documents.preview', 'eye', 'Leer'], ['documents.print', 'file', 'PDF'], ['publication.edit', 'send', 'Publicar']] as [$route, $icon, $label])
        @if ($route !== 'publication.edit' || auth()->user()->can('manage', $document))
            <a class="btn btn-secondary" href="{{ route($route, $document) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a>
        @endif
    @endforeach
</nav>

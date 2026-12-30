{{-- $snapshot is the array from VersionService::snapshotData(). --}}
<header class="document-heading">
    <h1>{{ $snapshot['title'] }}</h1>
    @if ($snapshot['description'])<p>{{ $snapshot['description'] }}</p>@endif
</header>
@foreach ($snapshot['sections'] as $section)
    <section class="document-section">
        @if (trim($section['title']) !== '')<h2>{{ $section['title'] }}</h2>@endif
        @if ($section['type'] === 'central_phrase')
            <x-phrases :phrases="array_map(fn ($phrase) => (object) $phrase, $snapshot['phrases'])" />
        @else
            <div class="document-body">{!! $render($section['content']) !!}</div>
        @endif
    </section>
@endforeach

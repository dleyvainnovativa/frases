<ul class="study-list">
    @foreach ($publications as $item)
        <li>
            @if ($item->category)<p class="study-list-topic">{{ $item->category->name }}</p>@endif
            <{{ $heading }}><a href="{{ route('library.show', $item) }}">{{ $item->title }}</a></{{ $heading }}>
            <p class="study-list-excerpt">{{ $item->excerpt }}</p>
            <p>{{ $item->document->user->name }} · {{ $item->first_published_at->translatedFormat('j \d\e F \d\e Y') }}</p>
        </li>
    @endforeach
</ul>

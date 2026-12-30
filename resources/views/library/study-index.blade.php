<ul class="study-index">
    @foreach ($sections as $section)
        @if ($section['title'] !== '')<li><a href="#{{ $section['id'] }}">{{ $section['title'] }}</a></li>@endif
    @endforeach
</ul>

@props(['phrases'])
<div class="document-body">
    @foreach ($phrases as $phrase)
        <blockquote>
            <p>“{!! nl2br(e(trim($phrase->text, " \n\r\t\"“”"))) !!}”</p>
            @if ($phrase->author)<cite>{{ $phrase->author }}</cite>@endif
        </blockquote>
    @endforeach
</div>

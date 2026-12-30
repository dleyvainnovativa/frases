<a class="brand" href="{{ url('/') }}">
    <span class="brand-mark"><x-icon name="book" /></span>
    <span class="brand-name">{{ config('app.name') }}</span>
    @if (config('app.tagline'))
        <span class="brand-tagline">{{ config('app.tagline') }}</span>
    @endif
</a>

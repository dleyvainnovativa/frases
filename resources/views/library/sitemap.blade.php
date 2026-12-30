{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('library.index') }}</loc></url>
@foreach ($publications as $publication)
    <url><loc>{{ $publication->url() }}</loc><lastmod>{{ $publication->published_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>

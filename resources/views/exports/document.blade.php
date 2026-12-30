{{-- Print layout for Dompdf, which has no flexbox or grid. Sizes are in points. --}}
@php
    // Letters that the main fonts lack, such as Greek, fall back to DejaVu.
    $family = fn ($font) => "'$font', ".($font === 'Arial' ? "'DejaVu Sans'" : "'DejaVu Serif'");
    $size = $style['size'];
    $sections = array_values(array_filter($document['sections'], fn ($section) => trim($section['title']) !== ''));
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<title>{{ $document['title'] }}</title>
<style>
    @page { margin: {{ $style['margin'] }}mm; }
    body { margin: 0; color: {{ $style['text_color'] }}; font-family: {!! $family($style['body_font']) !!}; font-size: {{ $size }}pt; line-height: {{ $style['line_height'] }}; }
    h1, h2, h3, h4 { margin: 0; color: {{ $style['heading_color'] }}; font-family: {!! $family($style['heading_font']) !!}; line-height: 1.25; page-break-after: avoid; }
    p { margin: 0 0 {{ $size * 0.6 }}pt; orphans: 2; widows: 2; }
    .body p, .body li { text-align: {{ $style['align'] }}; }
    .title { text-align: center; }
    .title h1 { font-size: {{ $size * 2.1 }}pt; font-weight: normal; }
    .title .subtitle { margin: 12pt 0 0; font-size: {{ $size * 1.15 }}pt; font-style: italic; }
    .title .author { margin: 22pt 0 0; font-size: {{ $size }}pt; }
    .rule { width: 50pt; height: 0; margin: 0 auto 18pt; border-top: 1.2pt solid {{ $style['accent_color'] }}; }
    .cover { padding-top: 185pt; page-break-after: always; }
    .opening { margin-bottom: 26pt; }
    .contents { page-break-after: always; }
    .contents table { width: 100%; margin-top: 12pt; border-collapse: collapse; }
    .contents td { padding: 4pt 0; border: 0; border-bottom: 0.5pt solid #cfd8d3; vertical-align: top; }
    .contents a { color: {{ $style['text_color'] }}; text-decoration: none; }
    .contents .number { width: 40pt; }
    h2 { margin: 0 0 {{ $size * 0.7 }}pt; font-size: {{ $size * 1.4 }}pt; }
    .section { margin-bottom: {{ $size * 1.8 }}pt; }
    h3 { margin: {{ $size }}pt 0 {{ $size * 0.45 }}pt; font-size: {{ $size * 1.16 }}pt; }
    h4 { margin: {{ $size }}pt 0 {{ $size * 0.45 }}pt; font-size: {{ $size * 1.04 }}pt; font-style: italic; }
    blockquote { margin: 0 0 {{ $size * 0.8 }}pt; padding: 2pt 0 2pt 14pt; border-left: 2.5pt solid {{ $style['accent_color'] }}; page-break-inside: avoid; }
    blockquote p { margin-bottom: 3pt; }
    .phrase { font-size: {{ $size * 1.2 }}pt; font-style: italic; }
    cite { font-size: {{ $size * 0.92 }}pt; font-style: normal; }
    ul, ol { margin: 0 0 {{ $size * 0.6 }}pt; padding-left: 20pt; }
    li p { margin-bottom: 2pt; }
    .table-wrap { margin: {{ $size * 0.6 }}pt 0 {{ $size }}pt; }
    .table-wrap table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: {{ $size * 0.92 }}pt; line-height: 1.35; }
    .table-wrap td, .table-wrap th { padding: 5pt 6pt; border: 0.6pt solid #a9bbb2; text-align: left; vertical-align: top; word-wrap: break-word; }
    .table-wrap tr { page-break-inside: avoid; }
    .table-wrap th { background: #f0f3ef; }
    .table-wrap p { margin: 0; text-align: left; }
    .body img { display: block; max-width: 100%; max-height: 430pt; margin: 8pt auto; }
    hr { margin: 14pt 0; border: 0; border-top: 0.7pt solid {{ $style['accent_color'] }}; }
    a { color: {{ $style['heading_color'] }}; }
</style>
</head>
<body>
<div class="title {{ $cover ? 'cover' : 'opening' }}">
    <div class="rule"></div>
    <h1>{{ $document['title'] }}</h1>
    @if ($document['description'])<p class="subtitle">{{ $document['description'] }}</p>@endif
    <p class="author">{{ $author }}</p>
</div>
@if ($contents && count($sections) > 1)
    <div class="contents">
        <h2>Contenido</h2>
        <table>
            @foreach ($sections as $section)
                <tr><td><a href="#section-{{ $section['id'] }}">{{ $section['title'] }}</a></td><td class="number"><div id="contents-{{ $section['id'] }}">&nbsp;</div></td></tr>
            @endforeach
        </table>
    </div>
@endif
@foreach ($document['sections'] as $section)
    <div class="section">
        @if (trim($section['title']) !== '')<h2 id="section-{{ $section['id'] }}">{{ $section['title'] }}</h2>@endif
        <div class="body">
            @if ($section['type'] === 'central_phrase')
                @foreach ($document['phrases'] as $phrase)
                    <blockquote><p class="phrase">“{!! nl2br(e(trim($phrase['text'], " \n\r\t\"“”"))) !!}”</p>@if ($phrase['author'])<cite>{{ $phrase['author'] }}</cite>@endif</blockquote>
                @endforeach
            @else
                {!! $render($section['content']) !!}
            @endif
        </div>
    </div>
@endforeach
</body>
</html>

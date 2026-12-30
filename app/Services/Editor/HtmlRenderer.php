<?php

namespace App\Services\Editor;

/**
 * Turns editor JSON into HTML for the preview, the PDF and public pages.
 * It sanitizes first and escapes every value, so stored JSON is never trusted.
 */
class HtmlRenderer
{
    private ?float $point = null;

    public function __construct(private ContentSanitizer $sanitizer) {}

    /**
     * @param  array<int, string>  $assetUrls  Image address by asset id
     * @param  int  $headingOffset  Level 1 becomes h{1 + offset}
     * @param  ?float  $point  Printed size, in points, of one point of the size menu. On screen the page's CSS decides it.
     */
    public function render(array $doc, array $assetUrls = [], int $headingOffset = 3, ?float $point = null): string
    {
        $this->point = $point;

        return $this->nodes($this->sanitizer->sanitize($doc, array_keys($assetUrls))['content'], $assetUrls, $headingOffset);
    }

    /** @return callable(array): string  Renders one section for a web page */
    public function forScreen(array $assetUrls): callable
    {
        return fn (array $content) => $this->render($content, $assetUrls, headingOffset: 2);
    }

    private function nodes(array $nodes, array $urls, int $offset): string
    {
        return implode('', array_map(fn (array $node) => $this->node($node, $urls, $offset), $nodes));
    }

    private function node(array $node, array $urls, int $offset): string
    {
        $attrs = $node['attrs'] ?? [];
        $inner = fn () => $this->nodes($node['content'] ?? [], $urls, $offset);

        return match ($node['type']) {
            'text' => $this->text($node),
            'hardBreak' => '<br>',
            'horizontalRule' => '<hr>',
            'paragraph' => '<p'.$this->blockStyle($attrs).'>'.($inner() ?: '<br>').'</p>',
            'heading' => $this->heading($attrs, $inner(), $offset),
            'blockquote' => '<blockquote>'.$inner().'</blockquote>',
            'bulletList' => '<ul>'.$inner().'</ul>',
            'orderedList' => '<ol'.($attrs['start'] > 1 ? ' start="'.$attrs['start'].'"' : '').'>'.$inner().'</ol>',
            'listItem' => '<li>'.$inner().'</li>',
            'table' => '<div class="table-wrap"><table><tbody>'.$inner().'</tbody></table></div>',
            'tableRow' => '<tr>'.$inner().'</tr>',
            'tableHeader' => '<th'.$this->spans($attrs).'>'.$inner().'</th>',
            'tableCell' => '<td'.$this->spans($attrs).'>'.$inner().'</td>',
            'image' => '<img src="'.e($urls[$attrs['assetId']]).'" alt="'.e($attrs['alt']).'">',
        };
    }

    private function heading(array $attrs, string $inner, int $offset): string
    {
        $tag = 'h'.min(6, $attrs['level'] + $offset);

        return "<$tag class=\"subheading-{$attrs['level']}\"".$this->blockStyle($attrs).">$inner</$tag>";
    }

    private function blockStyle(array $attrs): string
    {
        return $this->style([
            'text-align' => $attrs['textAlign'] ?? null,
            'line-height' => $attrs['lineHeight'] ?? null,
            'margin-left' => isset($attrs['indent']) ? ($attrs['indent'] * 2).'em' : null,
        ]);
    }

    private function spans(array $attrs): string
    {
        return ($attrs['colspan'] > 1 ? " colspan=\"{$attrs['colspan']}\"" : '').($attrs['rowspan'] > 1 ? " rowspan=\"{$attrs['rowspan']}\"" : '');
    }

    private function text(array $node): string
    {
        $html = e($node['text']);

        foreach ($node['marks'] ?? [] as $mark) {
            $attrs = $mark['attrs'] ?? [];
            $html = match ($mark['type']) {
                'bold' => "<strong>$html</strong>",
                'italic' => "<em>$html</em>",
                'underline' => "<u>$html</u>",
                'strike' => "<s>$html</s>",
                'link' => '<a href="'.e($attrs['href']).'" rel="noopener noreferrer nofollow">'.$html.'</a>',
                'textStyle' => '<span'.$this->style([
                    'color' => $attrs['color'] ?? null,
                    'background-color' => $attrs['backgroundColor'] ?? null,
                    'font-family' => isset($attrs['fontFamily']) ? "'{$attrs['fontFamily']}'" : null,
                    // The page decides how large one point is, so zoom and print can differ.
                    'font-size' => isset($attrs['fontSize']) ? $this->fontSize($attrs['fontSize']) : null,
                ]).">$html</span>",
            };
        }

        return $html;
    }

    private function fontSize(int $size): string
    {
        return $this->point === null ? "calc(var(--pt) * $size)" : round($size * $this->point, 2).'pt';
    }

    private function style(array $rules): string
    {
        $rules = array_filter($rules, fn ($value) => $value !== null);

        return $rules === [] ? '' : ' style="'.e(implode(';', array_map(fn ($name, $value) => "$name:$value", array_keys($rules), $rules))).'"';
    }
}

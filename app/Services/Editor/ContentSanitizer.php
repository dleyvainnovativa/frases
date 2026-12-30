<?php

namespace App\Services\Editor;

/**
 * Rebuilds editor JSON from an allowlist. Unknown nodes, marks and attributes
 * are dropped, so nothing else in the application has to distrust the content.
 */
class ContentSanitizer
{
    public const FONTS = ['Georgia', 'Arial', 'Verdana', 'Times New Roman'];

    public const LINE_HEIGHTS = ['1.2', '1.5', '2'];

    public const ALIGNMENTS = ['left', 'center', 'right', 'justify'];

    public const MAX_INDENT = 6;

    private const MAX_DEPTH = 24;

    private const BLOCKS = ['paragraph', 'heading', 'blockquote', 'bulletList', 'orderedList', 'horizontalRule', 'table', 'image'];

    /** Which children each container accepts. */
    private const CHILDREN = [
        'doc' => self::BLOCKS,
        'blockquote' => self::BLOCKS,
        'listItem' => self::BLOCKS,
        'tableCell' => self::BLOCKS,
        'tableHeader' => self::BLOCKS,
        'bulletList' => ['listItem'],
        'orderedList' => ['listItem'],
        'table' => ['tableRow'],
        'tableRow' => ['tableCell', 'tableHeader'],
        'paragraph' => ['text', 'hardBreak'],
        'heading' => ['text', 'hardBreak'],
    ];

    /** @param  array<int>  $assetIds  Images that belong to the document */
    public function sanitize(array $doc, array $assetIds = []): array
    {
        $content = $this->children($doc, 'doc', $assetIds, 0);

        return ['type' => 'doc', 'content' => $content ?: [['type' => 'paragraph']]];
    }

    private function children(array $node, string $type, array $assetIds, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH || ! is_array($node['content'] ?? null)) {
            return [];
        }

        $children = [];

        foreach ($node['content'] as $child) {
            if (is_array($child) && in_array($child['type'] ?? null, self::CHILDREN[$type], true)
                && ($clean = $this->node($child, $assetIds, $depth + 1)) !== null) {
                $children[] = $clean;
            }
        }

        return $children;
    }

    private function node(array $node, array $assetIds, int $depth): ?array
    {
        $type = $node['type'];
        $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

        if ($type === 'text') {
            return $this->text($node);
        }

        if ($type === 'hardBreak' || $type === 'horizontalRule') {
            return ['type' => $type];
        }

        if ($type === 'image') {
            return $this->image($attrs, $assetIds);
        }

        $clean = ['type' => $type];

        if ($attributes = $this->attributes($type, $attrs)) {
            $clean['attrs'] = $attributes;
        }

        $children = $this->children($node, $type, $assetIds, $depth);

        // Only paragraphs and headings may be empty.
        if ($children === [] && ! in_array($type, ['paragraph', 'heading'], true)) {
            if (! in_array($type, ['listItem', 'tableCell', 'tableHeader'], true)) {
                return null;
            }

            $children = [['type' => 'paragraph']];
        }

        return $children === [] ? $clean : [...$clean, 'content' => $children];
    }

    private function attributes(string $type, array $attrs): array
    {
        $clean = [];

        if ($type === 'heading') {
            $clean['level'] = ($attrs['level'] ?? 1) === 2 ? 2 : 1;
        }

        if ($type === 'paragraph' || $type === 'heading') {
            if (in_array($attrs['textAlign'] ?? null, ['center', 'right', 'justify'], true)) {
                $clean['textAlign'] = $attrs['textAlign'];
            }

            if (in_array((string) $this->scalar($attrs['lineHeight'] ?? ''), self::LINE_HEIGHTS, true)) {
                $clean['lineHeight'] = (string) $attrs['lineHeight'];
            }

            if (($indent = $this->integer($attrs['indent'] ?? 0, 0, self::MAX_INDENT)) > 0) {
                $clean['indent'] = $indent;
            }
        }

        if ($type === 'orderedList') {
            $clean['start'] = $this->integer($attrs['start'] ?? 1, 1, 9999);
        }

        if ($type === 'tableCell' || $type === 'tableHeader') {
            $clean['colspan'] = $this->integer($attrs['colspan'] ?? 1, 1, 20);
            $clean['rowspan'] = $this->integer($attrs['rowspan'] ?? 1, 1, 100);
        }

        return $clean;
    }

    private function image(array $attrs, array $assetIds): ?array
    {
        $id = $this->integer($attrs['assetId'] ?? 0, 0, PHP_INT_MAX);

        if (! in_array($id, $assetIds, true)) {
            return null;
        }

        return ['type' => 'image', 'attrs' => [
            'assetId' => $id,
            'alt' => mb_substr((string) $this->scalar($attrs['alt'] ?? ''), 0, 500),
        ]];
    }

    private function text(array $node): ?array
    {
        if (! is_string($node['text'] ?? null) || $node['text'] === '') {
            return null;
        }

        $marks = [];

        foreach (is_array($node['marks'] ?? null) ? $node['marks'] : [] as $mark) {
            if (is_array($mark) && ($clean = $this->mark($mark)) !== null) {
                $marks[$clean['type']] = $clean;
            }
        }

        $text = ['type' => 'text', 'text' => $node['text']];

        return $marks === [] ? $text : [...$text, 'marks' => array_values($marks)];
    }

    private function mark(array $mark): ?array
    {
        $type = $mark['type'] ?? null;
        $attrs = is_array($mark['attrs'] ?? null) ? $mark['attrs'] : [];

        if (in_array($type, ['bold', 'italic', 'underline', 'strike'], true)) {
            return ['type' => $type];
        }

        if ($type === 'link') {
            $href = $this->href($attrs['href'] ?? null);

            return $href === null ? null : ['type' => 'link', 'attrs' => ['href' => $href]];
        }

        if ($type === 'textStyle') {
            $clean = array_filter([
                'color' => $this->color($attrs['color'] ?? null),
                'backgroundColor' => $this->color($attrs['backgroundColor'] ?? null),
                'fontFamily' => in_array($attrs['fontFamily'] ?? null, self::FONTS, true) ? $attrs['fontFamily'] : null,
                'fontSize' => isset($attrs['fontSize']) ? $this->integer($attrs['fontSize'], 10, 48) : null,
            ]);

            return $clean === [] ? null : ['type' => 'textStyle', 'attrs' => $clean];
        }

        return null;
    }

    private function href(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 2000 || preg_match('/[\x00-\x20]/', $value)) {
            return null;
        }

        return preg_match('~^(https?://[^/]|mailto:[^@]+@)~i', $value) ? $value : null;
    }

    private function color(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtolower($value) : null;
    }

    private function integer(mixed $value, int $min, int $max): int
    {
        return max($min, min($max, is_numeric($value) ? (int) $value : $min));
    }

    private function scalar(mixed $value): string|int|float
    {
        return is_string($value) || is_int($value) || is_float($value) ? $value : '';
    }
}

<?php

namespace App\Services\AI;

use App\Services\Editor\ContentSanitizer;

/**
 * Turns validated blocks into editor JSON. The application decides the look.
 * Quotations, references and precise citations carry a visible mark until a
 * person checks them and deletes it.
 */
class ContentConverter
{
    public const MARK = '[Requiere verificación]';

    private const MARK_COLOR = '#fbeeb0';

    /** Paragraph, page, question or canon numbers, and Bible verses. */
    private const CITATION = '/(?:\b(?:n|nn|núm|núms|p|pp|pág|págs|párr|cap|q|art|can)\.|§+|\b(?:número|numeral|párrafo|página|canon|artículo|CIC|CEC|CDSI))\s*\d+|\b[1-3]?\s?[A-Z][a-zé]{1,4}\s\d{1,3}\s?[,:]\s?\d{1,3}/u';

    public function __construct(private ContentSanitizer $sanitizer) {}

    /** @param  array<string>  $known  Texts written by the person, which need no check when quoted */
    public function toEditor(array $blocks, array $known = []): array
    {
        $known = $this->normalize(implode(' ', $known));
        $content = [];

        foreach ($blocks as $block) {
            array_push($content, ...$this->block($block, $known));
        }

        return $this->sanitizer->sanitize(['type' => 'doc', 'content' => $content]);
    }

    private function block(array $block, string $known): array
    {
        $paragraph = fn (string $text) => ['type' => 'paragraph', 'content' => $this->inline($text, $known)];

        return match ($block['type']) {
            'paragraph' => array_map($paragraph, preg_split('/\n\s*\n/', $block['text'])),
            'heading' => [['type' => 'heading', 'attrs' => ['level' => $block['level']], 'content' => $this->inline($block['text'], $known)]],
            'bullet_list', 'ordered_list' => $block['items'] === [] ? [] : [[
                'type' => $block['type'] === 'bullet_list' ? 'bulletList' : 'orderedList',
                'content' => array_map(fn (string $item) => ['type' => 'listItem', 'content' => [$paragraph($item)]], $block['items']),
            ]],
            'quotation' => [['type' => 'blockquote', 'content' => $this->quotation($block, $known)]],
            'reference' => [['type' => 'paragraph', 'content' => $this->reference($block)]],
            'table' => $this->table($block, $paragraph),
        };
    }

    private function quotation(array $block, string $known): array
    {
        $isOwn = str_contains($known, $this->normalize($block['text']));
        $lines = [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => '“'.trim($block['text'], "\"“”«» \n").'”'],
            ...($isOwn ? [] : $this->mark()),
        ]]];

        if (filled($block['source'] ?? null)) {
            $lines[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $block['source']]]];
        }

        return $lines;
    }

    private function reference(array $block): array
    {
        $text = fn (string $value, array $marks = []) => ['type' => 'text', 'text' => $value, 'marks' => $marks];

        return [
            ...(filled($block['author'] ?? null) ? [$text($block['author'].', ')] : []),
            $text($block['work'], [['type' => 'italic']]),
            ...(filled($block['relevance'] ?? null) ? [$text('. '.$block['relevance'])] : []),
            ...$this->mark(),
        ];
    }

    private function table(array $block, callable $paragraph): array
    {
        $columns = max(array_map(count(...), [$block['header'], ...$block['rows']]));

        if ($columns === 0) {
            return [];
        }

        $row = fn (array $cells, string $type) => ['type' => 'tableRow', 'content' => array_map(
            fn (?string $cell) => ['type' => $type, 'content' => [$paragraph((string) $cell)]],
            array_pad(array_values($cells), $columns, ''),
        )];

        return [['type' => 'table', 'content' => [
            ...($block['header'] === [] ? [] : [$row($block['header'], 'tableHeader')]),
            ...array_map(fn (array $cells) => $row($cells, 'tableCell'), $block['rows']),
        ]]];
    }

    /** Understands **bold** and *italic*, the only formatting asked of the model. */
    private function inline(string $text, string $known): array
    {
        $nodes = [];

        foreach (preg_split('/(\*\*[^*\n]+\*\*|\*[^*\n]+\*)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            $mark = match (true) {
                strlen($part) > 4 && str_starts_with($part, '**') && str_ends_with($part, '**') => 'bold',
                strlen($part) > 2 && str_starts_with($part, '*') && str_ends_with($part, '*') => 'italic',
                default => null,
            };
            $nodes[] = $mark ? ['type' => 'text', 'text' => trim($part, '*'), 'marks' => [['type' => $mark]]] : ['type' => 'text', 'text' => $part];
        }

        return $this->needsCheck($text, $known) ? [...$nodes, ...$this->mark()] : $nodes;
    }

    private function needsCheck(string $text, string $known): bool
    {
        if (preg_match(self::CITATION, $text)) {
            return true;
        }

        preg_match_all('/[“«"]([^”»"]+)[”»"]/u', $text, $quotes);

        foreach ($quotes[1] as $quote) {
            // Short quoted words are usually terms, not quotations.
            if (count(preg_split('/\s+/', trim($quote))) >= 6 && ! str_contains($known, $this->normalize($quote))) {
                return true;
            }
        }

        return false;
    }

    private function mark(): array
    {
        return [
            ['type' => 'text', 'text' => ' '],
            ['type' => 'text', 'text' => self::MARK, 'marks' => [['type' => 'textStyle', 'attrs' => ['backgroundColor' => self::MARK_COLOR]]]],
        ];
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }
}

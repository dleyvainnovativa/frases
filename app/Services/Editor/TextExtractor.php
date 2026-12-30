<?php

namespace App\Services\Editor;

/** Reads editor JSON as plain text, for prompts and for telling whether a section is empty. */
class TextExtractor
{
    public function text(array $doc): string
    {
        return trim(implode("\n\n", array_map($this->block(...), $doc['content'] ?? [])));
    }

    /** An empty section has no text, images, tables or lines. */
    public function isBlank(array $doc): bool
    {
        foreach ($doc['content'] ?? [] as $node) {
            if (! in_array($node['type'], ['paragraph', 'heading'], true) || trim($this->inline($node)) !== '') {
                return false;
            }
        }

        return true;
    }

    private function block(array $node): string
    {
        $children = $node['content'] ?? [];

        return match ($node['type'] ?? '') {
            'paragraph' => $this->inline($node),
            'heading' => '# '.$this->inline($node),
            'blockquote' => '> '.$this->text($node),
            'bulletList', 'orderedList' => implode("\n", array_map(fn (array $item) => '- '.$this->text($item), $children)),
            'table' => implode("\n", array_map(
                fn (array $row) => implode(' | ', array_map($this->text(...), $row['content'] ?? [])),
                $children,
            )),
            'image' => '[Imagen: '.($node['attrs']['alt'] ?? '').']',
            default => '',
        };
    }

    private function inline(array $node): string
    {
        return implode('', array_map(
            fn (array $child) => $child['type'] === 'hardBreak' ? "\n" : ($child['text'] ?? ''),
            $node['content'] ?? [],
        ));
    }
}

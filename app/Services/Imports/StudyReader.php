<?php

namespace App\Services\Imports;

use App\Enums\SectionType;
use App\Models\PhilosophicalPerspective;
use App\Services\AI\ContentConverter;
use App\Services\Editor\TextExtractor;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns what ChatGPT or Claude answered into sections ready to store. The text is
 * whatever the person pasted, so everything is optional and nothing is trusted.
 */
class StudyReader
{
    private const MAX_BLOCKS = 500;

    private const MAX_CHARS = 20000;

    public function __construct(private JsonReader $json, private ContentConverter $converter, private TextExtractor $extractor) {}

    /**
     * @param  array<string>  $texts  Each answer pasted, in order
     * @param  ?array  $phrases  What the person typed, which stands over the phrases of the answer. Null takes those
     * @param  array<string>  $known  Other texts of the person, which need no check when quoted
     * @return array{title: ?string, description: ?string, template: ?string, phrases: array, sections: array, complete: bool, skipped: int}
     */
    public function read(array $texts, ?array $phrases = null, array $known = []): array
    {
        $studies = $this->studies($texts);
        $first = fn (string $key, int $limit) => collect($studies)->map(fn (array $study) => $this->line($study[$key] ?? null, $limit))->first(filled(...));
        $phrases ??= $this->phrases(collect($studies)->pluck('phrases')->first(fn ($phrases) => is_array($phrases) && $phrases !== []) ?? []);
        $title = $first('title', 255);
        $known = array_filter([...$known, $title, ...array_column($phrases, 'text')]);
        $perspectives = PhilosophicalPerspective::enabled()->get(['id', 'name', 'slug']);
        $sections = [];
        $skipped = 0;

        foreach ($studies as $study) {
            foreach ($study['sections'] as $data) {
                if (! is_array($data) || ($data['type'] ?? null) === SectionType::CentralPhrase->value) {
                    continue;
                }

                $section = $this->section($data, $perspectives, $known);

                if ($this->extractor->isBlank($section['content'])) {
                    // One that was cut off before its first word is still on its way.
                    $skipped += $section['cut'] ? 0 : 1;
                } else {
                    $sections = [...array_filter($sections, fn (array $earlier) => ! $this->replaces($section, $earlier)), $section];
                }
            }
        }

        $last = end($studies);

        return [
            'title' => $title,
            'description' => $first('subtitle', 500),
            'template' => $first('template', 60),
            'phrases' => $phrases,
            'sections' => array_values($sections),
            'complete' => ! isset($last[JsonReader::CUT]) && ($last['end'] ?? true) !== false,
            'skipped' => $skipped,
        ];
    }

    /** The objects that hold sections. An answer that resumes in the middle of a word is joined to the one before. */
    private function studies(array $texts): array
    {
        $studies = [];
        $open = ''; // The text that the last of them came from

        foreach ($texts as $text) {
            $text = preg_replace(ChatPrompt::PATTERN, '', mb_scrub($text), -1, $prompts);

            if ($prompts > 0 && trim($text) === '') {
                $this->fail('Pegó las instrucciones. Lo que hace falta es la respuesta que le dio ChatGPT o Claude.');
            }

            $parts = preg_split('/^\s*```\w*\s*$/m', $text);
            $isCut = $studies !== [] && isset($studies[array_key_last($studies)][JsonReader::CUT]);
            $found = array_filter(array_map(fn (string $part) => $this->inside($part, $isCut), $parts));

            if ($found !== []) {
                $open = $parts[array_key_last($found)];
                array_push($studies, ...array_merge(...array_values($found)));
            } elseif ($isCut) {
                usort($parts, fn (string $a, string $b) => strlen($b) <=> strlen($a));
                $before = count($this->inside($open));
                $open = $this->join($open, $parts[0]);
                array_splice($studies, -$before, $before, $this->inside($open));
            } else {
                $this->fail('No se encontró el estudio en este texto. Copie la respuesta completa de ChatGPT o Claude, desde la primera llave «{» hasta la última «}», y péguela de nuevo.');
            }
        }

        return $studies;
    }

    private function inside(string $text, bool $afterCut = false): array
    {
        $objects = $this->json->objects($text);
        $studies = array_values(array_filter($objects, fn (array $object) => is_array($object['sections'] ?? null)));

        // After a cut, whole sections behind a half sentence belong to the answer before.
        if ($studies !== [] || ($afterCut && ! preg_match('/^\s*[\[{]/', $text))) {
            return $studies;
        }

        // Sometimes the sections come alone, without the object around them.
        $loose = array_values(array_filter($objects, fn (array $object) => isset($object['title'], $object['blocks'])));

        return $loose === [] ? [] : [['sections' => $loose, ...array_intersect_key(end($loose), [JsonReader::CUT => true])]];
    }

    /** Chats often repeat the last words before going on. */
    private function join(string $start, string $rest): string
    {
        $gap = preg_match('/[ \t,;:.]$/', $start) || preg_match('/^[ \t]/', $rest) ? ' ' : '';
        [$start, $rest] = [rtrim($start), ltrim($rest)];

        for ($length = min(300, strlen($start), strlen($rest)); $length >= 8; $length--) {
            if (substr_compare($start, substr($rest, 0, $length), -$length) === 0) {
                return $start.substr($rest, $length);
            }
        }

        return $start.$gap.$rest;
    }

    private function section(array $data, Collection $perspectives, array $known): array
    {
        $title = $this->line($data['title'] ?? null, 255);
        $name = Str::slug((string) $this->line($data['perspective'] ?? null, 255));
        $perspective = $name === '' ? null : $perspectives->first(fn ($item) => $item->slug === $name || Str::slug($item->name) === $name);
        $type = SectionType::tryFrom((string) $this->line($data['type'] ?? null, 60)) ?? ($perspective ? SectionType::PhilosophicalAnalysis : SectionType::Custom);
        $blocks = $data['blocks'] ?? [];
        $content = $this->converter->toEditor($this->blocks(is_array($blocks) ? $blocks : [$blocks]), $known);
        $text = $this->extractor->text($content);

        return [
            'type' => $type,
            'perspective_id' => $type === SectionType::PhilosophicalAnalysis ? $perspective?->id : null,
            'title' => $title ?? $perspective?->name ?? $type->label(),
            'content' => $content,
            'words' => preg_match_all('/[\p{L}\p{N}]+/u', str_replace(ContentConverter::MARK, '', $text)),
            'marks' => substr_count($text, ContentConverter::MARK),
            'cut' => isset($data[JsonReader::CUT]),
        ];
    }

    /** The same section sent again, or the whole one after a part of it. */
    private function replaces(array $section, array $earlier): bool
    {
        return $section['type'] === $earlier['type'] && $section['perspective_id'] === $earlier['perspective_id']
            && (Str::slug($section['title']) === Str::slug($earlier['title']) || ($earlier['cut'] && $section['type'] !== SectionType::Custom));
    }

    /** Gives every block the shape that ContentConverter expects. */
    private function blocks(array $blocks): array
    {
        $clean = [];

        foreach (array_slice($blocks, 0, self::MAX_BLOCKS) as $block) {
            $block = is_array($block) ? $block : ['type' => 'paragraph', 'text' => $block];
            $text = $this->text($block['text'] ?? null);
            $items = $this->texts($block['items'] ?? null);
            $type = $block['type'] ?? null;

            $clean[] = match (true) {
                $type === 'heading' && $text !== '' => ['type' => 'heading', 'level' => ($block['level'] ?? 1) === 2 ? 2 : 1, 'text' => $text],
                $type === 'quotation' && $text !== '' => ['type' => 'quotation', 'text' => $text, 'source' => $this->text($block['source'] ?? null)],
                $type === 'reference' && $this->text($block['work'] ?? null) !== '' => [
                    'type' => 'reference', 'work' => $this->text($block['work']),
                    'author' => $this->text($block['author'] ?? null), 'relevance' => $this->text($block['relevance'] ?? null),
                ],
                $type === 'table' && is_array($block['rows'] ?? null) => [
                    'type' => 'table', 'header' => $this->texts($block['header'] ?? null, 12),
                    'rows' => array_map(fn ($row) => $this->texts($row, 12), array_slice(array_values($block['rows']), 0, 100)),
                ],
                $items !== [] => ['type' => $type === 'ordered_list' ? 'ordered_list' : 'bullet_list', 'items' => $items],
                $text !== '' => ['type' => 'paragraph', 'text' => $text],
                default => null,
            };
        }

        return array_values(array_filter($clean));
    }

    private function phrases(array $phrases): array
    {
        return collect($phrases)->take(30)
            ->map(fn ($phrase) => is_array($phrase) ? $phrase : ['text' => $phrase])
            ->map(fn (array $phrase) => ['text' => mb_substr($this->text($phrase['text'] ?? null), 0, 3000), 'author' => $this->line($phrase['author'] ?? null, 255)])
            ->where('text', '!=', '')->values()->all();
    }

    private function texts(mixed $values, int $limit = 100): array
    {
        return is_array($values) ? array_map($this->text(...), array_slice(array_values($values), 0, $limit)) : [];
    }

    private function line(mixed $value, int $limit): ?string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $this->text($value))), 0, $limit) ?: null;
    }

    /** Takes out control characters and the marks that ChatGPT leaves where it used a web page. */
    private function text(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return '';
        }

        $value = preg_replace([
            '/\x{E200}[^\x{E201}]*\x{E201}/u',
            '/:contentReference\[[^\]]*\](?:\{[^}]*\})?/',
            '/【[^】]*】/u',
            '/[\x{E000}-\x{F8FF}\x{FFFD}\x00-\x08\x0B-\x1F]/u',
        ], '', (string) $value);

        return trim(mb_substr($value, 0, self::MAX_CHARS));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['texts' => $message]);
    }
}

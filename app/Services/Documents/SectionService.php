<?php

namespace App\Services\Documents;

use App\Enums\SectionType;
use App\Enums\VersionReason;
use App\Exceptions\StaleSectionException;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Models\User;
use App\Services\Editor\ContentSanitizer;
use App\Services\Editor\TextExtractor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SectionService
{
    public const MAX_SECTIONS = 100;

    public function __construct(private ContentSanitizer $sanitizer, private VersionService $versions, private TextExtractor $extractor) {}

    /**
     * Saves only when $revision is the stored one. A repeated request whose content
     * is already stored succeeds, so a lost response never shows as a conflict.
     */
    public function save(DocumentSection $section, string $title, array $content, int $revision, User $user): DocumentSection
    {
        return DB::transaction(function () use ($section, $title, $content, $revision, $user) {
            $section = DocumentSection::whereKey($section->id)->lockForUpdate()->firstOrFail();
            $content = $section->showsPhrases()
                ? $section->content
                : $this->sanitizer->sanitize($content, $section->document->assets()->pluck('id')->all());

            if ($section->title === $title && $section->content == $content) {
                return $section;
            }

            if ($section->revision !== $revision) {
                throw new StaleSectionException($section);
            }

            $this->versions->checkpoint($section, $user);
            $section->forceFill(['title' => $title, 'content' => $content, 'revision' => $revision + 1])->save();

            return $section;
        });
    }

    public function add(Document $document, SectionType $type, string $title, ?int $afterId = null, ?array $content = null, ?int $perspectiveId = null): DocumentSection
    {
        return DB::transaction(function () use ($document, $type, $title, $afterId, $content, $perspectiveId) {
            $ids = $this->lockedIds($document);

            if (count($ids) >= self::MAX_SECTIONS) {
                throw ValidationException::withMessages(['title' => 'El documento ya tiene el máximo de '.self::MAX_SECTIONS.' secciones.']);
            }

            $section = $document->sections()->create(array_filter([...compact('type', 'title', 'content'), 'philosophical_perspective_id' => $perspectiveId]));
            $index = array_search($afterId, $ids, true);
            array_splice($ids, $index === false ? count($ids) : $index + 1, 0, [$section->id]);
            $this->writeOrder($document, $ids);

            return $section->refresh();
        });
    }

    /**
     * Adds sections one after another. A section with the same purpose that nobody
     * has written yet is filled in; one with text is never touched.
     *
     * @param  array<array{type: SectionType, perspective_id: ?int, title: string, content: array}>  $items
     * @return array<array{section: DocumentSection, filled: bool}>
     */
    public function import(Document $document, array $items, ?int $afterId = null): array
    {
        return DB::transaction(function () use ($document, $items, $afterId) {
            Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $existing = $document->sections()->lockForUpdate()->get()->each->setRelation('document', $document);
            $perspectives = $document->perspectives()->pluck('philosophical_perspectives.id');
            $stored = [];

            foreach ($this->emptyMatches($existing, $items) as $index => $empty) {
                $item = $items[$index];

                if ($empty) {
                    $empty->forceFill(['content' => $item['content'], 'revision' => $empty->revision + 1])->save();
                } else {
                    $added = $this->add($document, $item['type'], $item['title'], $afterId, $item['content'], $item['perspective_id']);
                    $afterId = $added->id;
                }

                if ($item['perspective_id'] && ! $perspectives->contains($item['perspective_id'])) {
                    $document->perspectives()->attach($item['perspective_id'], ['position' => $perspectives->count()]);
                    $perspectives->push($item['perspective_id']);
                }

                $stored[] = ['section' => $empty ?? $added, 'filled' => $empty !== null];
            }

            return $stored;
        });
    }

    /**
     * @param  Collection<int, DocumentSection>  $existing
     * @return array<?DocumentSection> For each item, the empty section that it would fill
     */
    public function emptyMatches(Collection $existing, array $items): array
    {
        $empty = $existing->filter(fn (DocumentSection $section) => ! $section->showsPhrases() && $this->extractor->isBlank($section->content));

        return array_map(function (array $item) use (&$empty) {
            $match = $empty->first(fn (DocumentSection $section) => $section->type === $item['type']
                && $section->philosophical_perspective_id === $item['perspective_id']
                && ($item['type'] !== SectionType::Custom || Str::slug($section->title) === Str::slug($item['title'])));
            $empty = $empty->reject(fn (DocumentSection $section) => $section->is($match));

            return $match;
        }, $items);
    }

    /** Puts suggested text in the section, keeping a copy of what was there. */
    public function useSuggestion(DocumentSection $section, array $content, bool $append, int $revision, User $user): DocumentSection
    {
        return DB::transaction(function () use ($section, $content, $append, $revision, $user) {
            $section = DocumentSection::with('document')->whereKey($section->id)->lockForUpdate()->firstOrFail();

            if ($section->revision !== $revision) {
                throw new StaleSectionException($section);
            }

            $this->versions->snapshotSection($section, VersionReason::BeforeAi, $user);

            if ($append) {
                $current = $section->content['content'];

                while ($current !== [] && end($current) === ['type' => 'paragraph']) {
                    array_pop($current);
                }

                $content['content'] = [...$current, ...$content['content']];
            }

            $section->forceFill(['content' => $content, 'revision' => $revision + 1])->save();
            $this->versions->snapshotSection($section, VersionReason::AiText, $user);

            return $section;
        });
    }

    public function duplicate(DocumentSection $section): DocumentSection
    {
        $title = mb_substr($section->title, 0, 240).' (copia)';

        return $this->add($section->document, $section->type, $title, $section->id, $section->content, $section->philosophical_perspective_id);
    }

    /** @param  array<int>  $ids */
    public function reorder(Document $document, array $ids): void
    {
        DB::transaction(function () use ($document, $ids) {
            $current = $this->lockedIds($document);

            if (count($ids) !== count($current) || array_diff($current, $ids) !== []) {
                throw ValidationException::withMessages(['sections' => 'Las secciones cambiaron en otra ventana. Recargue la página.']);
            }

            $this->writeOrder($document, $ids);
        });
    }

    private function lockedIds(Document $document): array
    {
        Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

        return $document->sections()->pluck('id')->all();
    }

    private function writeOrder(Document $document, array $ids): void
    {
        foreach ($ids as $position => $id) {
            DocumentSection::whereKey($id)->toBase()->update(['position' => $position]);
        }

        $document->touch();
    }
}

<?php

namespace App\Services\Documents;

use App\Enums\SectionType;
use App\Enums\VersionReason;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Models\DocumentSectionVersion;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\Editor\TextExtractor;
use Illuminate\Support\Facades\DB;

class VersionService
{
    /** Autosave keeps at most one copy per section in this period. */
    public const CHECKPOINT_MINUTES = 10;

    public const CHECKPOINTS_KEPT = 50;

    public function __construct(private TextExtractor $extractor) {}

    public function snapshotSection(DocumentSection $section, VersionReason $reason, ?User $user): DocumentSectionVersion
    {
        return DocumentSectionVersion::forceCreate([
            'document_section_id' => $section->id,
            'user_id' => $user?->id,
            'revision' => $section->revision,
            'title' => $section->title,
            'content' => $section->content,
            'reason' => $reason,
        ]);
    }

    /** Call before overwriting a section, with its stored state still loaded. */
    public function checkpoint(DocumentSection $section, ?User $user): void
    {
        $recent = DocumentSectionVersion::where('document_section_id', $section->id)
            ->where('created_at', '>', now()->subMinutes(self::CHECKPOINT_MINUTES))
            ->exists();

        if ($recent || $section->content === $section->newInstance()->content) {
            return;
        }

        $this->snapshotSection($section, VersionReason::Checkpoint, $user);

        $old = DocumentSectionVersion::where('document_section_id', $section->id)
            ->where('reason', VersionReason::Checkpoint)
            ->latest('id')->skip(self::CHECKPOINTS_KEPT)->take(100)->pluck('id');

        DocumentSectionVersion::whereKey($old)->delete();
    }

    public function restoreSection(DocumentSectionVersion $version, User $user): DocumentSection
    {
        return DB::transaction(function () use ($version, $user) {
            $section = DocumentSection::whereKey($version->document_section_id)->lockForUpdate()->firstOrFail();
            $this->snapshotSection($section, VersionReason::BeforeRestore, $user);

            $section->forceFill([
                'title' => $version->title,
                'content' => $version->content,
                'revision' => $section->revision + 1,
            ])->save();

            return $section;
        });
    }

    public function snapshotDocument(Document $document, VersionReason $reason, ?User $user): DocumentVersion
    {
        return DB::transaction(function () use ($document, $reason, $user) {
            $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

            return DocumentVersion::forceCreate([
                'document_id' => $document->id,
                'user_id' => $user?->id,
                'number' => (int) DocumentVersion::where('document_id', $document->id)->max('number') + 1,
                'reason' => $reason,
                'snapshot' => $this->snapshotData($document),
            ]);
        });
    }

    /** Everything that readers see. The preview, the PDF and the article are all drawn from this array. */
    public function snapshotData(Document $document): array
    {
        $document->loadMissing('phrases', 'sections');

        return [
            ...$document->only('title', 'description'),
            'analysis_mode' => $document->analysis_mode->value,
            'print' => $document->printSettings(),
            'phrases' => $document->phrases->map->only('text', 'author', 'source')->all(),
            'sections' => $document->sections->map(fn (DocumentSection $section) => [
                'id' => $section->id,
                'philosophical_perspective_id' => $section->philosophical_perspective_id,
                'type' => $section->type->value,
                'title' => $section->title,
                'content' => $section->content,
            ])->all(),
        ];
    }

    /** What readers see of a snapshot: sections that nobody has written yet are left out. */
    public function readable(array $snapshot): array
    {
        $snapshot['sections'] = array_values(array_filter(
            $snapshot['sections'],
            fn (array $section) => $section['type'] === SectionType::CentralPhrase->value || ! $this->extractor->isBlank($section['content']),
        ));

        return $snapshot;
    }

    /** Sections added after the version are removed, but the copy taken first keeps them. */
    public function restoreDocument(DocumentVersion $version, User $user): void
    {
        DB::transaction(function () use ($version, $user) {
            $document = Document::whereKey($version->document_id)->lockForUpdate()->firstOrFail();
            $this->snapshotDocument($document, VersionReason::BeforeRestore, $user);
            $snapshot = $version->snapshot;

            $document->update(collect($snapshot)->only('title', 'description', 'analysis_mode')->all());
            $document->phrases()->delete();

            foreach ($snapshot['phrases'] as $position => $phrase) {
                $document->phrases()->create([...$phrase, 'position' => $position]);
            }

            $current = $document->sections()->withTrashed()->lockForUpdate()->get()->each->setRelation('document', $document)->keyBy('id');

            foreach ($snapshot['sections'] as $position => $data) {
                $section = $current->pull($data['id']) ?? $document->sections()->make(['type' => SectionType::Custom]);
                $section->forceFill([
                    ...collect($data)->except('id')->all(),
                    'position' => $position,
                    'revision' => $section->revision + 1,
                    'deleted_at' => null,
                ])->save();
            }

            $current->whereNull('deleted_at')->each->delete();
        });
    }
}

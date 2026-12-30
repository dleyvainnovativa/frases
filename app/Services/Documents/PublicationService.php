<?php

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use App\Enums\UserRole;
use App\Enums\VersionReason;
use App\Models\AiGeneration;
use App\Models\Document;
use App\Models\DocumentPublication;
use App\Models\DocumentReview;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Notifications\ReviewDecided;
use App\Notifications\ReviewRequested;
use App\Services\AI\ContentConverter;
use App\Services\Editor\TextExtractor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Review and publication. Readers only ever see a stored version, so editing the
 * draft cannot change an article.
 */
class PublicationService
{
    public function __construct(private VersionService $versions, private TextExtractor $extractor) {}

    /** @param  array{category_id: ?int, visibility: string, allows_pdf: bool}  $settings */
    public function publish(Document $document, User $user, array $settings): DocumentPublication
    {
        return DB::transaction(function () use ($document, $user, $settings) {
            $document = $this->lock($document, DocumentStatus::Draft);

            return $this->store($document, $this->versions->snapshotDocument($document, VersionReason::Publication, $user), $user, $settings);
        }, attempts: 3);
    }

    /** The document becomes read-only until someone decides or the author takes it back. */
    public function requestReview(Document $document, User $user, array $settings): DocumentReview
    {
        $review = DB::transaction(function () use ($document, $user, $settings) {
            $document = $this->lock($document, DocumentStatus::Draft);
            $version = $this->versions->snapshotDocument($document, VersionReason::Review, $user);
            $this->changeStatus($document, DocumentStatus::InReview);

            return DocumentReview::forceCreate([
                'document_id' => $document->id,
                'document_version_id' => $version->id,
                'user_id' => $user->id,
                'settings' => $settings,
            ]);
        }, attempts: 3);

        Notification::send(
            User::whereIn('role', [UserRole::Reviewer, UserRole::Administrator])->whereNull('disabled_at')->whereKeyNot($user->id)->get(),
            new ReviewRequested($review),
        );

        return $review;
    }

    public function withdraw(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $document = $this->lock($document, DocumentStatus::InReview);
            $this->pending($document)->forceFill(['status' => ReviewStatus::Withdrawn, 'decided_at' => now()])->save();
            $this->changeStatus($document, DocumentStatus::Draft);
        }, attempts: 3);
    }

    /** Publishes exactly the version that the reviewer read. */
    public function approve(DocumentReview $review, User $reviewer): DocumentPublication
    {
        $publication = DB::transaction(function () use ($review, $reviewer) {
            $review = $this->decide($review, $reviewer, ReviewStatus::Approved, null);

            return $this->store($review->document, $review->version, $reviewer, $review->settings);
        }, attempts: 3);

        $review->user->notify(new ReviewDecided($review->refresh()));

        return $publication;
    }

    public function requestChanges(DocumentReview $review, User $reviewer, string $comment): void
    {
        DB::transaction(fn () => $this->decide($review, $reviewer, ReviewStatus::ChangesRequested, $comment), attempts: 3);
        $review->user->notify(new ReviewDecided($review->refresh()));
    }

    /** Who may see an article changes at once, because its text was already approved. */
    public function updateSettings(DocumentPublication $publication, array $settings): void
    {
        $publication->forceFill($settings)->save();
    }

    /** Whether the draft differs from the article. */
    public function hasChanges(Document $document): bool
    {
        return $document->publication->version->snapshot != $this->versions->snapshotData($document);
    }

    /** Sources that the AI marked and nobody has checked yet. */
    public function unverifiedMarks(array $snapshot): int
    {
        return array_sum(array_map(
            fn (array $section) => substr_count($this->extractor->text($section['content']), ContentConverter::MARK),
            $snapshot['sections'],
        ));
    }

    private function decide(DocumentReview $review, User $reviewer, ReviewStatus $status, ?string $comment): DocumentReview
    {
        $document = $this->lock($review->document, DocumentStatus::InReview);
        $locked = $this->pending($document);
        abort_unless($locked->is($review), 409);

        $locked->forceFill(['status' => $status, 'reviewer_id' => $reviewer->id, 'comment' => $comment, 'decided_at' => now()])->save();
        $this->changeStatus($document, DocumentStatus::Draft);

        return $locked->setRelation('document', $document)->load('version');
    }

    private function lock(Document $document, DocumentStatus $expected): Document
    {
        $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

        if ($document->status !== $expected) {
            throw ValidationException::withMessages(['document' => 'El estado del documento cambió. Revise esta página e inténtelo de nuevo.']);
        }

        if ($expected === DocumentStatus::Draft && AiGeneration::active()->where('document_id', $document->id)->exists()) {
            throw ValidationException::withMessages(['document' => 'El asistente todavía está escribiendo. Espere a que termine o deténgalo.']);
        }

        return $document;
    }

    private function pending(Document $document): DocumentReview
    {
        return DocumentReview::where('document_id', $document->id)->where('status', ReviewStatus::Pending)->latest('id')->lockForUpdate()->firstOrFail();
    }

    /** Not an edit, so it leaves "last modified" alone. */
    private function changeStatus(Document $document, DocumentStatus $status): void
    {
        $document->timestamps = false;
        $document->forceFill(['status' => $status])->save();
        $document->timestamps = true;
    }

    private function store(Document $document, DocumentVersion $version, User $user, array $settings): DocumentPublication
    {
        $snapshot = $this->versions->readable($version->snapshot);
        $publication = DocumentPublication::where('document_id', $document->id)->lockForUpdate()->first() ?? new DocumentPublication;
        $text = $this->plainText($snapshot);

        // The address stays the same when the title changes, so shared links keep working.
        $publication->forceFill([
            ...$settings,
            'document_id' => $document->id,
            'document_version_id' => $version->id,
            'published_by' => $user->id,
            'slug' => $publication->slug ?? $this->slug($snapshot['title']),
            'title' => $snapshot['title'],
            'excerpt' => $snapshot['description'] ?: Str::limit($text, 200, '…', preserveWords: true),
            'search_text' => $text,
            'first_published_at' => $publication->first_published_at ?? now(),
            'published_at' => now(),
        ])->save();
        $publication->perspectives()->sync(array_unique(array_filter(array_column($snapshot['sections'], 'philosophical_perspective_id'))));

        return $publication;
    }

    private function plainText(array $snapshot): string
    {
        $parts = array_map(fn (array $phrase) => trim($phrase['text'].' '.$phrase['author']), $snapshot['phrases']);

        foreach ($snapshot['sections'] as $section) {
            if ($section['type'] !== SectionType::CentralPhrase->value) {
                array_push($parts, $section['title'], $this->extractor->text($section['content']));
            }
        }

        return Str::squish(implode(' ', $parts));
    }

    private function slug(string $title): string
    {
        $base = rtrim(Str::limit(Str::slug($title), 100, ''), '-') ?: 'estudio';
        $slug = $base;

        for ($number = 2; DocumentPublication::where('slug', $slug)->exists(); $number++) {
            $slug = "$base-$number";
        }

        return $slug;
    }
}

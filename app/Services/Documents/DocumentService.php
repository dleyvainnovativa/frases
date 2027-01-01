<?php

namespace App\Services\Documents;

use App\Enums\AnalysisMode;
use App\Enums\SectionType;
use App\Enums\TemplateKind;
use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentTemplate;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentService
{
    public const MAX_PHRASES = 30;

    public function __construct(private SectionService $sections) {}

    /** @param  array{title: string, description: ?string, analysis_mode: string, phrases: array, template?: string}  $data */
    public function create(User $user, array $data): Document
    {
        return DB::transaction(function () use ($user, $data) {
            [$document, $config] = $this->start($user, $data);
            $this->writePhrases($document, $data['phrases']);
            $this->writeSections($document, $config);

            return $document;
        });
    }

    /** @param  array  $study  What StudyReader::read() returns */
    public function import(User $user, array $study): Document
    {
        return DB::transaction(function () use ($user, $study) {
            [$document] = $this->start($user, [
                'title' => $study['title'] ?? 'Estudio importado',
                ...collect($study)->only('description', 'template', 'phrases')->all(),
                'analysis_mode' => (count($study['phrases']) > 1 ? AnalysisMode::Integrated : AnalysisMode::Individual)->value,
            ]);
            $this->writePhrases($document, $study['phrases']);
            $document->sections()->create(['type' => SectionType::CentralPhrase, 'title' => SectionType::CentralPhrase->label(), 'position' => 0]);
            $this->sections->import($document, $study['sections']);

            return $document;
        });
    }

    /**
     * Adds phrases after the ones there are, which do not change, together with sections.
     *
     * @param  array<array{text: string, author: ?string}>  $phrases
     * @return array What SectionService::import() returns
     */
    public function importInto(Document $document, array $phrases, array $sections, ?int $afterId): array
    {
        return DB::transaction(function () use ($document, $phrases, $sections, $afterId) {
            Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $existing = $document->phrases()->get();
            // Bringing in a second answer with the same rows still on screen must not repeat them.
            $new = array_filter($phrases, fn (array $phrase) => ! $existing->contains('text', $phrase['text']));

            if ($existing->count() + count($new) > self::MAX_PHRASES) {
                throw ValidationException::withMessages(['phrases' => 'Un documento admite hasta '.self::MAX_PHRASES.' frases.']);
            }

            $this->writePhrases($document, $new, $existing->isEmpty() ? 0 : $existing->max('position') + 1);

            return $this->sections->import($document, $sections, $afterId);
        });
    }

    /** Creates the row from its content template. @return array{0: Document, 1: array} */
    private function start(User $user, array $data): array
    {
        $templates = DocumentTemplate::available(TemplateKind::Content)->get();
        $template = $templates->firstWhere('slug', $data['template'] ?? null) ?? $templates->firstOrFail();
        $config = $template->config;
        $document = $user->documents()->create([
            ...collect($data)->except('phrases', 'template')->all(),
            'document_template_id' => $template->id,
            'settings' => [
                ...collect($config)->only('depth', 'tone', 'instructions')->all(),
                'print' => ['style' => $config['style']],
            ],
        ]);

        return [$document, $config];
    }

    public function update(Document $document, array $data): void
    {
        DB::transaction(function () use ($document, $data) {
            $document->update(collect($data)->except('phrases')->all());
            $document->phrases()->delete();
            $this->writePhrases($document, $data['phrases']);
        });
    }

    /** The copy belongs to whoever makes it and gets its own image files. */
    public function duplicate(Document $document, User $user): Document
    {
        return DB::transaction(function () use ($document, $user) {
            $copy = $user->documents()->create([
                ...$document->only('category_id', 'document_template_id', 'description', 'analysis_mode', 'settings'),
                'title' => mb_substr($document->title, 0, 240).' (copia)',
            ]);

            $this->writePhrases($copy, $document->phrases->map->only('text', 'author', 'source')->all());
            $copy->perspectives()->attach($document->perspectives->mapWithKeys(
                fn ($perspective) => [$perspective->id => ['position' => $perspective->pivot->position]],
            ));

            $assets = $document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => $this->copyAsset($asset, $copy, $user)]);

            foreach ($document->sections as $section) {
                $copy->sections()->create([
                    ...$section->only('philosophical_perspective_id', 'type', 'title', 'position', 'settings'),
                    'content' => $this->replaceAssets($section->content, $assets->all()),
                ]);
            }

            return $copy;
        });
    }

    /** A template lists section types. "perspectives" stands for one section each, and "custom:Name" for a free one. */
    private function writeSections(Document $document, array $config): void
    {
        $perspectives = PhilosophicalPerspective::enabled()->whereIn('slug', $config['perspectives'])->get();
        $document->perspectives()->attach($perspectives->values()->mapWithKeys(fn ($item, $index) => [$item->id => ['position' => $index]]));
        $rows = [['type' => SectionType::CentralPhrase, 'title' => SectionType::CentralPhrase->label()]];

        foreach ($config['sections'] as $entry) {
            [$type, $title] = [...explode(':', $entry, 2), null];

            if ($type === 'perspectives') {
                foreach ($perspectives as $perspective) {
                    $rows[] = ['type' => SectionType::PhilosophicalAnalysis, 'title' => $perspective->name, 'philosophical_perspective_id' => $perspective->id];
                }

                continue;
            }

            $type = SectionType::from($type);
            $rows[] = ['type' => $type, 'title' => $title ?? $type->label()];
        }

        foreach ($rows as $position => $row) {
            $document->sections()->create([...$row, 'position' => $position]);
        }
    }

    private function writePhrases(Document $document, array $phrases, int $first = 0): void
    {
        foreach (array_values($phrases) as $position => $phrase) {
            $document->phrases()->create([...$phrase, 'position' => $first + $position]);
        }
    }

    private function copyAsset(DocumentAsset $asset, Document $copy, User $user): int
    {
        $path = "documents/$copy->id/".Str::uuid().'.'.pathinfo($asset->path, PATHINFO_EXTENSION);
        Storage::disk($asset->disk)->copy($asset->path, $path);

        return $copy->assets()->forceCreate([
            ...$asset->only('disk', 'mime_type', 'size', 'width', 'height'),
            'user_id' => $user->id,
            'path' => $path,
        ])->id;
    }

    private function replaceAssets(array $node, array $map): array
    {
        if (($node['type'] ?? null) === 'image') {
            $node['attrs']['assetId'] = $map[$node['attrs']['assetId']] ?? 0;
        }

        if (isset($node['content'])) {
            $node['content'] = array_map(fn (array $child) => $this->replaceAssets($child, $map), $node['content']);
        }

        return $node;
    }
}

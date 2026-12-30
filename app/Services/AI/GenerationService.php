<?php

namespace App\Services\AI;

use App\Enums\AiOperation;
use App\Enums\GenerationStatus;
use App\Enums\RunStatus;
use App\Enums\SectionType;
use App\Enums\SuggestionKind;
use App\Enums\VersionReason;
use App\Exceptions\AiException;
use App\Jobs\AdvanceGenerations;
use App\Models\AiGeneration;
use App\Models\AiGenerationRun;
use App\Models\AiSuggestion;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use App\Services\Documents\SectionService;
use App\Services\Documents\VersionService;
use App\Services\Editor\TextExtractor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Runs AI operations. Each generation goes queued, running and then succeeded,
 * failed or cancelled. The open editor and the queue worker both call
 * advanceDocument(); a claim on next_check_at keeps them from doing the same work.
 */
class GenerationService
{
    public function __construct(
        private OpenAIService $openAi,
        private PromptBuilder $prompts,
        private ResponseValidator $validator,
        private ContentConverter $converter,
        private TextExtractor $extractor,
        private SectionService $sections,
        private VersionService $versions,
    ) {}

    /**
     * @param  array{perspectives: array<int>, depth: string, tone: string, instructions: ?string}  $data
     */
    public function startStudy(Document $document, User $user, array $data, string $key): AiGenerationRun
    {
        $this->ensureAvailable($user);
        $perspectives = PhilosophicalPerspective::enabled()->findMany($data['perspectives']);

        $run = DB::transaction(function () use ($document, $user, $data, $key, $perspectives) {
            $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($run = AiGenerationRun::where('idempotency_key', "$user->id:$key")->first()) {
                return $run;
            }

            if ($document->runs()->where('status', RunStatus::Running)->exists()) {
                throw ValidationException::withMessages(['study' => 'Ya se está escribiendo un estudio en este documento.']);
            }

            $input = collect($data)->only('depth', 'tone', 'instructions')->all();
            $document->update(['settings' => [...$document->settings ?? [], ...collect($input)->only('depth', 'tone')->all()]]);
            $document->perspectives()->sync($perspectives->values()->mapWithKeys(fn ($item, $index) => [$item->id => ['position' => $index]]));
            $run = AiGenerationRun::forceCreate([
                'user_id' => $user->id,
                'document_id' => $document->id,
                'idempotency_key' => "$user->id:$key",
                'settings' => $input,
            ]);

            $steps = $this->studySections($document, $perspectives);
            $this->createGeneration($user, $document, AiOperation::Outline, null, [
                ...$input, 'sections' => array_map(fn (array $step) => $step[0]->title, $steps),
            ], run: $run);

            foreach ($steps as [$section, $stage]) {
                $this->createGeneration($user, $document, AiOperation::Generate, $section, $input, run: $run, stage: $stage);
            }

            return $run;
        }, attempts: 3);

        AdvanceGenerations::dispatch($document->id);

        return $run;
    }

    /** @param  array  $input  Depth and tone, plus what the operation needs: selection, question or target_tone */
    public function start(Document $document, ?DocumentSection $section, AiOperation $operation, User $user, array $input, string $key): AiGeneration
    {
        $this->ensureAvailable($user);

        $generation = DB::transaction(function () use ($document, $section, $operation, $user, $input, $key) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return AiGeneration::where('idempotency_key', "$user->id:$key")->first()
                ?? $this->createGeneration($user, $document, $operation, $section, $input, key: "$user->id:$key");
        }, attempts: 3);

        AdvanceGenerations::dispatch($document->id);

        return $generation;
    }

    /** Repeats the steps of a study that did not finish. Finished ones are kept, so nothing is paid twice. */
    public function retry(AiGenerationRun $run, User $user): void
    {
        $this->ensureAvailable($user);

        DB::transaction(function () use ($run, $user) {
            $run = AiGenerationRun::whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($run->status === RunStatus::Running) {
                return;
            }

            $unfinished = $this->currentSteps($run)->filter(fn (AiGeneration $step) => $step->status !== GenerationStatus::Succeeded
                && ($step->operation === AiOperation::Outline || $step->section !== null));

            if ($unfinished->isEmpty()) {
                return;
            }

            foreach ($unfinished as $step) {
                $this->createGeneration($user, $step->document, $step->operation, $step->section, $step->input, run: $run, stage: $step->stage);
            }

            $run->forceFill(['status' => RunStatus::Running, 'finished_at' => null, 'dismissed_at' => null])->save();
            $this->advanceRun($run->id);
        }, attempts: 3);

        AdvanceGenerations::dispatch($run->document_id);
    }

    public function cancelRun(AiGenerationRun $run): void
    {
        foreach ($run->generations()->active()->get() as $generation) {
            $this->cancel($generation, advance: false);
        }

        $this->advanceRun($run->id);
    }

    public function cancel(AiGeneration $generation, bool $advance = true): void
    {
        $responseId = $generation->fresh()->response_id;

        if ($this->finish($generation, GenerationStatus::Cancelled, 'cancelled', null, $advance) && $responseId) {
            $this->recordUsage($generation->fresh(), $this->openAi->cancel($responseId) ?? []);
        }
    }

    public function advanceDocument(int $documentId, int $limit): void
    {
        $deadline = microtime(true) + 12;

        foreach (AiGeneration::due()->where('document_id', $documentId)->oldest('next_check_at')->oldest('id')->limit($limit)->pluck('id') as $id) {
            if (microtime(true) > $deadline) {
                return;
            }

            // Whoever moves next_check_at forward owns the generation for the next minute.
            if (AiGeneration::due()->whereKey($id)->update(['next_check_at' => now()->addMinute()]) === 1) {
                $this->advance(AiGeneration::with('user', 'document.phrases', 'document.sections', 'section', 'perspective', 'run.generations')->findOrFail($id));
            }
        }
    }

    private function advance(AiGeneration $generation): void
    {
        try {
            if ($generation->created_at->lt(now()->subHours(6)) || $generation->submitted_at?->lt(now()->subMinutes(config('ai.timeout_minutes')))) {
                if ($generation->response_id) {
                    $this->recordUsage($generation, $this->openAi->cancel($generation->response_id) ?? []);
                }

                throw new AiException('timeout', 'La IA tardó demasiado. Inténtelo de nuevo.');
            }

            if ($generation->status === GenerationStatus::Queued && $generation->attempts >= config('ai.max_attempts')) {
                throw new AiException('attempts', 'No se pudo terminar. Inténtelo de nuevo más tarde.');
            }

            $response = $generation->status === GenerationStatus::Queued ? $this->submit($generation) : $this->retrieve($generation);

            if ($response === null) {
                return;
            }

            $this->recordUsage($generation, $response);
            $this->complete($generation, $this->validator->validate($response, $generation->operation === AiOperation::Outline));
        } catch (AiException $e) {
            if ($e->retryable && $generation->attempts < config('ai.max_attempts')) {
                $this->update($generation, [
                    'status' => GenerationStatus::Queued,
                    'response_id' => null,
                    'submitted_at' => null,
                    'error_code' => $e->reason,
                    'next_check_at' => now()->addSeconds(5 * 3 ** $generation->attempts),
                ]);
            } else {
                $this->finish($generation, GenerationStatus::Failed, $e->reason, $e->getMessage());
            }
        }
    }

    /** Returns the response once it has ended, or null while it is being written. */
    private function submit(AiGeneration $generation): ?array
    {
        if (! $generation->document || $generation->document->trashed()) {
            throw new AiException('document_gone', 'El documento ya no existe.');
        }

        if ($generation->document_section_id === null && ! in_array($generation->operation, [AiOperation::Outline, AiOperation::Review, AiOperation::Question], true)
            || $generation->document_section_id !== null && $generation->section === null) {
            throw new AiException('section_gone', 'La sección se eliminó antes de terminar.');
        }

        // Counted before calling, so a crash in between cannot repeat it forever.
        $this->update($generation, ['attempts' => $generation->attempts + 1, 'submitted_at' => now()]);
        $response = $this->openAi->submit($this->prompts->build($generation), hash_hmac('sha256', (string) $generation->user_id, config('app.key')));

        $kept = $this->update($generation, [
            'status' => GenerationStatus::Running,
            'model' => $response['model'] ?? config('ai.model'),
            'reasoning_effort' => config('ai.reasoning_effort'),
            'response_id' => $response['id'],
            'next_check_at' => now()->addSeconds(3),
        ]);

        if (! $kept) {
            // The person stopped it while the request was on its way.
            $this->openAi->cancel($response['id']);

            return null;
        }

        return $this->ended($response) ? $response : null;
    }

    private function retrieve(AiGeneration $generation): ?array
    {
        try {
            $response = $this->openAi->retrieve($generation->response_id);
        } catch (AiException $e) {
            if ($e->retryable && $e->reason !== 'expired') {
                // The text is still being written. Asking later costs nothing; sending it again would.
                $this->update($generation, ['next_check_at' => now()->addSeconds(10)]);

                return null;
            }

            throw $e;
        }

        if ($this->ended($response)) {
            return $response;
        }

        $this->update($generation, ['next_check_at' => now()->addSeconds(3)]);

        return null;
    }

    private function ended(array $response): bool
    {
        return ! in_array($response['status'] ?? null, ['queued', 'in_progress'], true);
    }

    /** Adds up every attempt, because OpenAI bills the failed ones too. */
    private function recordUsage(AiGeneration $generation, array $response): void
    {
        if (! isset($response['usage'])) {
            return;
        }

        $input = (int) ($response['usage']['input_tokens'] ?? 0);
        $cached = (int) ($response['usage']['input_tokens_details']['cached_tokens'] ?? 0);
        $written = (int) ($response['usage']['input_tokens_details']['cache_write_tokens'] ?? 0);
        $output = (int) ($response['usage']['output_tokens'] ?? 0);
        $reasoning = (int) ($response['usage']['output_tokens_details']['reasoning_tokens'] ?? 0);
        $cost = $this->openAi->cost((string) $generation->model, $input, $cached, $written, $output);

        $generation->forceFill([
            'input_tokens' => $generation->input_tokens + $input,
            'cached_tokens' => $generation->cached_tokens + $cached,
            'cache_write_tokens' => $generation->cache_write_tokens + $written,
            'output_tokens' => $generation->output_tokens + $output,
            'reasoning_tokens' => $generation->reasoning_tokens + $reasoning,
            'api_cost' => $cost === null ? $generation->api_cost : (float) $generation->api_cost + $cost,
        ])->save();
    }

    private function complete(AiGeneration $generation, array $data): void
    {
        $isOutline = $generation->operation === AiOperation::Outline;
        $result = $isOutline ? $data : [
            'blocks' => $data['blocks'],
            'content' => $this->converter->toEditor($data['blocks'], $this->knownTexts($generation)),
        ];

        if (! $isOutline && $this->extractor->isBlank($result['content'])) {
            throw AiException::unusable('empty');
        }

        DB::transaction(function () use ($generation, $result, $isOutline) {
            $locked = AiGeneration::whereKey($generation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActive()) {
                return;
            }

            if (! $isOutline) {
                $this->deliver($locked, $result['content']);
            }

            $locked->forceFill([
                'status' => GenerationStatus::Succeeded,
                'result' => $result,
                'error_code' => null,
                'finished_at' => now(),
            ])->save();

            if ($locked->ai_generation_run_id) {
                $this->advanceRun($locked->ai_generation_run_id);
            }
        }, attempts: 3);
    }

    /** An empty section is filled in. Anything a person may have written only gets a suggestion. */
    private function deliver(AiGeneration $generation, array $content): void
    {
        $kind = $generation->operation->suggestionKind();
        $section = null;

        if ($generation->document_section_id !== null) {
            $section = DocumentSection::with('document')->whereKey($generation->document_section_id)->lockForUpdate()->first()
                ?? throw new AiException('section_gone', 'La sección se eliminó antes de terminar.');
        }

        if ($generation->operation === AiOperation::Generate && $this->extractor->isBlank($section->content)) {
            $section->forceFill(['content' => $content, 'revision' => $section->revision + 1])->save();
            $this->versions->snapshotSection($section, VersionReason::AiText, User::find($generation->user_id));

            return;
        }

        AiSuggestion::forceCreate([
            'ai_generation_id' => $generation->id,
            'document_id' => $generation->document_id,
            'document_section_id' => $section?->id,
            'kind' => $kind,
            'content' => $content,
            'selection' => $kind === SuggestionKind::Selection ? $generation->input['selection'] : null,
        ]);
    }

    /** Ends without a result. Returns false if it had already ended. */
    private function finish(AiGeneration $generation, GenerationStatus $status, string $code, ?string $message, bool $advance = true): bool
    {
        return DB::transaction(function () use ($generation, $status, $code, $message, $advance) {
            $locked = AiGeneration::whereKey($generation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActive()) {
                return false;
            }

            $locked->forceFill(['status' => $status, 'error_code' => $code, 'error' => $message, 'finished_at' => now()])->save();

            if ($advance && $locked->ai_generation_run_id) {
                $this->advanceRun($locked->ai_generation_run_id);
            }

            return true;
        }, attempts: 3);
    }

    /** Starts the next stage once the current one has ended, or closes the study. */
    private function advanceRun(int $runId): void
    {
        DB::transaction(function () use ($runId) {
            $run = AiGenerationRun::whereKey($runId)->lockForUpdate()->firstOrFail();
            $steps = $this->currentSteps($run);

            if ($run->status !== RunStatus::Running || $steps->contains(fn (AiGeneration $step) => in_array($step->status, [GenerationStatus::Queued, GenerationStatus::Running], true))) {
                return;
            }

            $waiting = $steps->where('status', GenerationStatus::Waiting);

            if ($waiting->isNotEmpty()) {
                $stage = $waiting->min('stage');
                $analyses = $steps->filter(fn (AiGeneration $step) => $step->philosophical_perspective_id !== null);
                $written = $analyses->where('status', GenerationStatus::Succeeded)->count();
                // A comparison needs two analyses; the introduction and conclusions need one.
                $needed = $stage === 3 ? 2 : ($stage === 4 ? 1 : 0);

                foreach ($waiting->where('stage', $stage) as $step) {
                    if ($written >= $needed) {
                        $step->forceFill(['status' => GenerationStatus::Queued, 'next_check_at' => now()])->save();
                    } else {
                        $this->finish($step, GenerationStatus::Failed, 'missing_analyses', 'Falta terminar el análisis de las perspectivas.', advance: false);
                    }
                }

                $this->advanceRun($runId);

                return;
            }

            $sections = $steps->filter(fn (AiGeneration $step) => $step->operation !== AiOperation::Outline);
            $done = $sections->where('status', GenerationStatus::Succeeded)->count();
            $run->forceFill([
                'status' => match (true) {
                    $done === $sections->count() => RunStatus::Completed,
                    $steps->contains('status', GenerationStatus::Cancelled) => RunStatus::Cancelled,
                    $done === 0 => RunStatus::Failed,
                    default => RunStatus::Partial,
                },
                'finished_at' => now(),
            ])->save();
        });
    }

    /** The latest try of each step. @return Collection<string, AiGeneration> */
    public function currentSteps(AiGenerationRun $run): Collection
    {
        return $run->generations()->with('section', 'document')->get()->keyBy(fn (AiGeneration $step) => $step->stepKey());
    }

    private function createGeneration(
        User $user, Document $document, AiOperation $operation, ?DocumentSection $section, array $input,
        ?AiGenerationRun $run = null, int $stage = 1, ?string $key = null,
    ): AiGeneration {
        $perspective = $section?->philosophical_perspective_id ? PhilosophicalPerspective::find($section->philosophical_perspective_id) : null;

        $generation = new AiGeneration;
        $generation->forceFill([
            'ai_generation_run_id' => $run?->id,
            'user_id' => $user->id,
            'document_id' => $document->id,
            'document_section_id' => $section?->id,
            'philosophical_perspective_id' => $perspective?->id,
            'idempotency_key' => $key ?? "run:$run->id:".str()->uuid(),
            'operation' => $operation,
            'stage' => $stage,
            'status' => $run ? GenerationStatus::Waiting : GenerationStatus::Queued,
            'input' => $input,
            'prompt_version' => PromptBuilder::VERSION,
            'perspective_version' => $perspective?->prompt_version,
        ]);

        // The plan of a new study starts at once; the rest waits for its turn.
        if ($run && $stage === 1) {
            $generation->status = GenerationStatus::Queued;
        }

        $generation->save();

        return $generation;
    }

    /**
     * Finds or adds the sections of a study, in reading order.
     *
     * @return array<array{0: DocumentSection, 1: int}> Each section and the stage that writes it
     */
    private function studySections(Document $document, Collection $perspectives): array
    {
        $wanted = [[SectionType::Introduction, null, 4], ...$perspectives->map(fn ($item) => [SectionType::PhilosophicalAnalysis, $item, 2])->all()];

        if ($perspectives->count() > 1) {
            $wanted[] = [SectionType::Comparison, null, 3];
        }

        $wanted[] = [SectionType::Conclusions, null, 4];
        $after = $document->sections()->where('type', SectionType::CentralPhrase)->value('id');
        $steps = [];

        foreach ($wanted as [$type, $perspective, $stage]) {
            $section = $document->sections()->where('type', $type)->where('philosophical_perspective_id', $perspective?->id)->first()
                ?? $this->sections->add($document, $type, $perspective?->name ?? $type->label(), $after, perspectiveId: $perspective?->id);
            $after = $section->id;
            $steps[] = [$section, $stage];
        }

        return $steps;
    }

    private function ensureAvailable(User $user): void
    {
        if (! $this->openAi->isConfigured()) {
            throw ValidationException::withMessages(['ai' => 'El asistente de IA todavía no está configurado.']);
        }

        if (AiGeneration::where('user_id', $user->id)->where('created_at', '>=', today())->count() >= config('ai.limits.operations_per_day')) {
            throw ValidationException::withMessages(['ai' => 'Llegó al límite de uso de la IA por hoy. Podrá continuar mañana.']);
        }
    }

    /** What the person wrote, so that quoting it is not taken for an unverified quotation. */
    private function knownTexts(AiGeneration $generation): array
    {
        return [
            $generation->document->title,
            ...$generation->document->phrases->pluck('text'),
            ...($generation->section ? [$this->extractor->text($generation->section->content)] : []),
        ];
    }

    /** Moves a generation only while it is active, so a late answer cannot revive a stopped one. */
    private function update(AiGeneration $generation, array $values): bool
    {
        $changed = AiGeneration::active()->whereKey($generation->id)->update($values) === 1;
        $generation->forceFill($values)->syncOriginal();

        return $changed;
    }
}

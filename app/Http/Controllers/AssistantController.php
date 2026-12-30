<?php

namespace App\Http\Controllers;

use App\Enums\AiOperation;
use App\Enums\AnalysisDepth;
use App\Enums\GenerationStatus;
use App\Enums\RunStatus;
use App\Enums\SuggestionKind;
use App\Enums\SuggestionStatus;
use App\Enums\VersionReason;
use App\Enums\WritingTone;
use App\Http\Resources\SectionResource;
use App\Models\AiGeneration;
use App\Models\AiGenerationRun;
use App\Models\AiSuggestion;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Services\AI\CostEstimator;
use App\Services\AI\GenerationService;
use App\Services\Documents\SectionService;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use App\Services\Editor\TextExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssistantController extends Controller
{
    public function __construct(private GenerationService $generations) {}

    /** The editor asks for this every few seconds while there is work, and each request also moves the work forward. */
    public function status(Request $request, Document $document, HtmlRenderer $renderer): JsonResponse
    {
        Gate::authorize('update', $document);
        $this->generations->advanceDocument($document->id, limit: 3);

        $recent = $document->generations()->with('section', 'suggestion:id,ai_generation_id')
            ->where(fn ($query) => $query->active()->orWhere('finished_at', '>', now()->subMinutes(10)))->oldest('id')->get();
        $run = $document->runs()->whereNull('dismissed_at')->first();

        return response()->json([
            'spent' => (float) $document->generations()->sum('api_cost'),
            'run' => $run ? $this->run($run) : null,
            'working' => $recent->filter(fn (AiGeneration $item) => $item->status->isActive() && $item->ai_generation_run_id === null)
                ->map(fn (AiGeneration $item) => ['id' => $item->id, 'section' => $item->document_section_id, 'label' => $item->operation->label()])->values(),
            'finished' => $recent->filter(fn (AiGeneration $item) => ! $item->status->isActive() && $item->ai_generation_run_id === null)
                ->map(fn (AiGeneration $item) => ['id' => $item->id, 'label' => $item->operation->label(), 'error' => $item->error, 'usage' => $this->usage($item), 'answered' => $item->suggestion !== null])->values(),
            'written' => $recent->filter(fn (AiGeneration $item) => $item->status === GenerationStatus::Succeeded && $item->section)
                ->map(fn (AiGeneration $item) => ['id' => $item->section->id, 'revision' => $item->section->revision])->unique('id')->values(),
            'suggestions' => $document->suggestions()->with('generation:id,operation,input_tokens,output_tokens,api_cost')->where('status', SuggestionStatus::Pending)->oldest('id')->get()
                ->map(fn (AiSuggestion $item) => [
                    'id' => $item->id,
                    'section' => $item->document_section_id,
                    'kind' => $item->kind->value,
                    'label' => $item->generation->operation->label(),
                    'html' => $renderer->render($item->content),
                    'usage' => $this->usage($item->generation),
                    ...($item->kind === SuggestionKind::Selection ? ['selection' => $item->selection, 'content' => $item->content['content']] : []),
                ]),
        ]);
    }

    public function study(Request $request, Document $document): Response
    {
        Gate::authorize('update', $document);

        $data = $request->validate([
            'perspectives' => ['required', 'array', 'max:12'],
            'perspectives.*' => ['integer', 'distinct', Rule::exists('philosophical_perspectives', 'id')->where('enabled', true)],
            'depth' => ['required', Rule::enum(AnalysisDepth::class)],
            'tone' => ['required', Rule::enum(WritingTone::class)],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'key' => ['required', 'string', 'max:60'],
        ], ['perspectives.required' => 'Elija al menos una perspectiva.']);

        $this->generations->startStudy($document, $request->user(), [
            ...$data,
            'perspectives' => array_map(intval(...), $data['perspectives']),
        ], $data['key']);

        return response()->noContent();
    }

    public function act(Request $request, Document $document, TextExtractor $extractor): Response
    {
        Gate::authorize('update', $document);

        $data = $request->validate([
            'operation' => ['required', Rule::enum(AiOperation::class)->only(AiOperation::requestable())],
            'section' => ['nullable', 'integer'],
            'question' => ['nullable', 'required_if:operation,question', 'string', 'max:1000'],
            'target_tone' => ['nullable', 'required_if:operation,tone,selection_tone', Rule::enum(WritingTone::class)],
            'selection' => ['nullable', 'array:from,to,text'],
            'selection.from' => ['required_with:selection', 'integer', 'min:0'],
            'selection.to' => ['required_with:selection', 'integer', 'gt:selection.from'],
            'selection.text' => ['required_with:selection', 'string', 'max:8000'],
            'key' => ['required', 'string', 'max:60'],
        ], [
            'question.required_if' => 'Escriba su pregunta.',
            'selection.text.max' => 'Seleccione un texto más corto, de hasta 8,000 caracteres.',
        ]);

        $operation = AiOperation::from($data['operation']);
        $section = isset($data['section']) ? $document->sections()->findOrFail($data['section']) : null;
        $this->ensureUsable($document, $operation, $section, $data, $extractor);

        $this->generations->start($document, $operation === AiOperation::Review ? null : $section, $operation, $request->user(), array_filter([
            'depth' => $document->settings['depth'] ?? AnalysisDepth::Standard->value,
            'tone' => $document->settings['tone'] ?? WritingTone::Reflective->value,
            'question' => $operation === AiOperation::Question ? $data['question'] : null,
            'target_tone' => $operation->needsTone() ? $data['target_tone'] : null,
            'selection' => $operation->usesSelection() ? $data['selection'] : null,
        ]), $data['key']);

        return response()->noContent();
    }

    /** Refuses requests that would pay for nothing. */
    private function ensureUsable(Document $document, AiOperation $operation, ?DocumentSection $section, array $data, TextExtractor $extractor): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['operation' => $message]);

        if ($operation === AiOperation::Question) {
            return;
        }

        if ($operation === AiOperation::Review) {
            $written = $document->sections->reject(fn (DocumentSection $item) => $item->showsPhrases() || $extractor->isBlank($item->content));
            $written->count() >= 2 || $fail('Para revisar la coherencia, el documento necesita al menos dos secciones con texto.');

            return;
        }

        if ($section === null || $section->showsPhrases()) {
            $fail('Elija una sección con texto propio.');
        }

        if ($operation->usesSelection() && ! isset($data['selection'])) {
            $fail('Seleccione primero el texto.');
        }

        if ($operation !== AiOperation::Generate && $extractor->text($section->content) === '') {
            $fail('Esta sección todavía no tiene texto.');
        }
    }

    public function stop(Document $document, AiGeneration $generation): Response
    {
        Gate::authorize('update', $document);
        $this->generations->cancel($generation);

        return response()->noContent();
    }

    public function stopRun(Document $document, AiGenerationRun $run): Response
    {
        Gate::authorize('update', $document);
        $this->generations->cancelRun($run);

        return response()->noContent();
    }

    public function retry(Request $request, Document $document, AiGenerationRun $run): Response
    {
        Gate::authorize('update', $document);
        $this->generations->retry($run, $request->user());

        return response()->noContent();
    }

    public function dismissRun(Document $document, AiGenerationRun $run): Response
    {
        Gate::authorize('update', $document);

        if ($run->status !== RunStatus::Running) {
            $document->runs()->whereNull('dismissed_at')->where('status', '!=', RunStatus::Running)->update(['dismissed_at' => now()]);
        }

        return response()->noContent();
    }

    /** Whole-section suggestions change the text here. For selected text the editor inserts it, so it can be undone. */
    public function accept(Request $request, Document $document, AiSuggestion $suggestion, SectionService $sections, VersionService $versions): SectionResource
    {
        Gate::authorize('update', $document);
        $data = $request->validate(['append' => ['boolean'], 'revision' => ['required', 'integer']]);

        return DB::transaction(function () use ($request, $document, $suggestion, $sections, $versions, $data) {
            $suggestion = AiSuggestion::whereKey($suggestion->id)->lockForUpdate()->firstOrFail();
            abort_unless($suggestion->status === SuggestionStatus::Pending, 409, 'Esta sugerencia ya se usó o se descartó.');
            $section = $document->sections()->findOrFail($suggestion->document_section_id);
            abort_if($section->showsPhrases(), 422, 'Las frases se cambian en «Título y frases».');

            if ($suggestion->kind === SuggestionKind::Selection) {
                $versions->snapshotSection($section, VersionReason::BeforeAi, $request->user());
            } else {
                $append = $suggestion->kind !== SuggestionKind::Replace || $request->boolean('append');
                $section = $sections->useSuggestion($section, $suggestion->content, $append, (int) $data['revision'], $request->user());
            }

            $suggestion->forceFill(['status' => SuggestionStatus::Accepted])->save();

            return new SectionResource($section);
        });
    }

    public function discard(Document $document, AiSuggestion $suggestion): Response
    {
        Gate::authorize('update', $document);
        AiSuggestion::whereKey($suggestion->id)->where('status', SuggestionStatus::Pending)->update(['status' => SuggestionStatus::Discarded]);

        return response()->noContent();
    }

    /** @return array{cost: ?float, input: int, output: int} */
    private function usage(AiGeneration $generation): array
    {
        return [
            'cost' => $generation->api_cost === null ? null : (float) $generation->api_cost,
            'input' => $generation->input_tokens,
            'output' => $generation->output_tokens,
        ];
    }

    private function run(AiGenerationRun $run): array
    {
        $cost = (float) $run->generations()->sum('api_cost');
        $spent = $cost > 0 ? ' Costó '.CostEstimator::format($cost).'.' : '';
        $steps = $this->generations->currentSteps($run);
        $sections = $steps->filter(fn (AiGeneration $step) => $step->operation !== AiOperation::Outline);
        $done = $sections->where('status', GenerationStatus::Succeeded)->count();
        $active = $steps->filter(fn (AiGeneration $step) => in_array($step->status, [GenerationStatus::Queued, GenerationStatus::Running], true));
        $titles = $active->map(fn (AiGeneration $step) => $step->section?->title)->filter();

        return [
            'id' => $run->id,
            'active' => $run->status === RunStatus::Running,
            'complete' => $run->status === RunStatus::Completed,
            'done' => $done,
            'total' => $sections->count(),
            'message' => match ($run->status) {
                RunStatus::Running => $titles->isEmpty() ? 'Preparando el análisis' : 'Escribiendo: '.$titles->join(', ', ' y '),
                RunStatus::Completed => "El estudio está listo.$spent",
                RunStatus::Cancelled => "El estudio se detuvo. Se escribieron $done de {$sections->count()} secciones.$spent",
                default => "Se escribieron $done de {$sections->count()} secciones.$spent Puede terminar las que faltan.",
            },
        ];
    }
}

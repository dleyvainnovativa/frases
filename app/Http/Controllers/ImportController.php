<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisDepth;
use App\Enums\SectionType;
use App\Enums\TemplateKind;
use App\Enums\WritingTone;
use App\Http\Resources\SectionResource;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\PhilosophicalPerspective;
use App\Services\Documents\DocumentService;
use App\Services\Documents\SectionService;
use App\Services\Imports\ChatPrompt;
use App\Services\Imports\StudyReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Brings in what ChatGPT or Claude wrote. The person carries the texts by hand,
 * so nothing here calls an outside service. Without a document it makes a new one.
 */
class ImportController extends Controller
{
    public function __construct(private ChatPrompt $prompts, private StudyReader $reader) {}

    public function create(): View
    {
        Gate::authorize('create', Document::class);

        return view('documents.import', [
            'perspectives' => PhilosophicalPerspective::enabled()->get(['id', 'name', 'slug']),
            'templates' => DocumentTemplate::available(TemplateKind::Content)->get(),
        ]);
    }

    public function studyPrompt(Request $request): array
    {
        Gate::authorize('create', Document::class);

        $data = $request->validate([
            'topic' => ['nullable', 'string', 'max:1000'],
            'template' => ['required', 'string'],
            ...$this->writingRules(),
        ]);
        $data['phrases'] = $this->phrases($request);

        if ($data['phrases'] === [] && blank($data['topic'] ?? null)) {
            throw ValidationException::withMessages(['phrases' => 'Escriba al menos una frase o el tema del estudio.']);
        }

        $template = DocumentTemplate::available(TemplateKind::Content)->where('slug', $data['template'])->firstOrFail();
        $chosen = PhilosophicalPerspective::enabled()->whereIn('id', $data['perspectives'] ?? [])->get();

        if ($chosen->isEmpty()) {
            $chosen = PhilosophicalPerspective::enabled()->whereIn('slug', $template->config['perspectives'])->get();
        }

        // An introduction and conclusions need something between them.
        if ($chosen->isEmpty() && array_diff($template->config['sections'], [SectionType::Introduction->value, SectionType::Conclusions->value]) === []) {
            throw ValidationException::withMessages(['perspectives' => 'Elija al menos una perspectiva.']);
        }

        return ['prompt' => $this->prompts->study($template, $chosen, $data)];
    }

    public function sectionsPrompt(Request $request, Document $document): array
    {
        Gate::authorize('update', $document);

        $data = $request->validate([
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::enum(SectionType::class)->except([SectionType::CentralPhrase, SectionType::PhilosophicalAnalysis, SectionType::Custom])],
            'custom' => ['nullable', 'string', 'max:255'],
            ...$this->writingRules(),
        ]);
        $data['phrases'] = $this->phrases($request);
        $sections = [
            ...PhilosophicalPerspective::enabled()->whereIn('id', $data['perspectives'] ?? [])->get()
                ->map(fn ($item) => ['type' => SectionType::PhilosophicalAnalysis, 'title' => $item->name, 'perspective' => $item]),
            ...(filled($data['custom'] ?? null) ? [['type' => SectionType::Custom, 'title' => $data['custom']]] : []),
            ...collect(SectionType::cases())->whereIn('value', $data['types'] ?? [])->map(fn (SectionType $type) => ['type' => $type, 'title' => $type->label()]),
        ];

        if ($sections === []) {
            throw ValidationException::withMessages(['types' => 'Elija al menos una sección.']);
        }

        return ['prompt' => $this->prompts->sections($document->load('phrases', 'sections'), $sections, $data)];
    }

    /** Shows what arrived before anything is stored. */
    public function review(Request $request, SectionService $sections, ?Document $document = null): array
    {
        $study = $this->read($request, $document);
        $fills = $document ? $sections->emptyMatches($document->sections, $study['sections']) : [];

        return [
            'title' => $document ? null : $study['title'] ?? 'Estudio importado',
            'description' => $document ? null : $study['description'],
            'phrases' => $study['phrases'],
            'sections' => array_map(fn (array $section, int $index) => [
                ...collect($section)->only('title', 'words', 'marks', 'cut')->all(),
                'fills' => isset($fills[$index]),
            ], $study['sections'], array_keys($study['sections'])),
            'skipped' => $study['skipped'],
            'continuation' => $study['complete'] ? null : $this->prompts->continuation($study),
        ];
    }

    public function storeDocument(Request $request, DocumentService $documents): JsonResponse
    {
        $study = $this->read($request, null);
        $this->ensureSections($study);
        $document = $documents->import($request->user(), $study);

        return response()->json(['url' => route('documents.edit', $document, absolute: false)], 201);
    }

    public function storeSections(Request $request, Document $document, DocumentService $documents): JsonResponse
    {
        $study = $this->read($request, $document);
        $this->ensureSections($study);
        $after = $request->validate(['after' => ['nullable', 'integer']])['after'] ?? null;
        $stored = $documents->importInto($document, $study['phrases'], $study['sections'], $after === null ? null : (int) $after);

        return response()->json([
            'sections' => array_map(fn (array $item) => [...(new SectionResource($item['section']))->resolve(), 'filled' => $item['filled']], $stored),
            'phrases' => view('editor.phrases', ['phrases' => $document->phrases()->get()])->render(),
        ], 201);
    }

    private function read(Request $request, ?Document $document): array
    {
        $document ? Gate::authorize('update', $document) : Gate::authorize('create', Document::class);

        $texts = $request->validate([
            'texts' => ['required', 'array', 'max:20'],
            'texts.*' => ['required', 'string', 'max:1000000'],
        ], [
            'texts.required' => 'Pegue primero la respuesta.',
            'texts.*.required' => 'Pegue primero la respuesta.',
            'texts.*.max' => 'El texto es demasiado largo.',
        ])['texts'];

        $phrases = $this->phrases($request);

        // In a document only the person adds phrases. A new study without any takes those of the answer.
        return $this->reader->read(
            array_values($texts),
            $document || $phrases !== [] ? $phrases : null,
            $document ? [$document->title, ...$document->phrases->pluck('text')] : [],
        );
    }

    /** The phrases typed on the page. Rows left completely blank are ignored. */
    private function phrases(Request $request): array
    {
        $rows = collect($request->input('phrases'))->filter(fn ($phrase) => is_array($phrase) && array_filter($phrase))->values()->all();

        return array_map(
            fn (array $phrase) => ['text' => $phrase['text'], 'author' => $phrase['author'] ?? null],
            Validator::make(['phrases' => $rows], [
                'phrases' => ['array', 'max:'.DocumentService::MAX_PHRASES],
                'phrases.*.text' => ['required', 'string', 'max:3000'],
                'phrases.*.author' => ['nullable', 'string', 'max:255'],
            ], ['phrases.*.text.required' => 'Escriba la frase o deje vacío también el autor.'], ['phrases.*.text' => 'frase', 'phrases.*.author' => 'autor'])->validate()['phrases'],
        );
    }

    private function ensureSections(array $study): void
    {
        if ($study['sections'] === []) {
            throw ValidationException::withMessages(['texts' => 'La respuesta no trae ninguna sección con texto.']);
        }
    }

    private function writingRules(): array
    {
        return [
            'perspectives' => ['nullable', 'array'],
            'perspectives.*' => ['integer'],
            'depth' => ['required', Rule::enum(AnalysisDepth::class)],
            'tone' => ['required', Rule::enum(WritingTone::class)],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

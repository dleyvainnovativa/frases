<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisDepth;
use App\Enums\AnalysisMode;
use App\Enums\DocumentStatus;
use App\Enums\RunStatus;
use App\Enums\TemplateKind;
use App\Http\Requests\DocumentRequest;
use App\Http\Resources\SectionResource;
use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentTemplate;
use App\Models\PhilosophicalPerspective;
use App\Services\AI\CostEstimator;
use App\Services\AI\OpenAIService;
use App\Services\Documents\DocumentService;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use App\Services\Editor\TextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Document::class);

        $archived = $request->boolean('archivados');

        return view('documents.index', [
            'archived' => $archived,
            'documents' => $request->user()->documents()->with('publication.version', 'phrases', 'sections')
                ->withExists(['runs as is_generating' => fn ($runs) => $runs->where('status', RunStatus::Running)])
                ->where('status', $archived ? '=' : '!=', DocumentStatus::Archived)
                ->latest('updated_at')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Document::class);

        return view('documents.form', [
            'document' => new Document,
            'modes' => AnalysisMode::cases(),
            'templates' => DocumentTemplate::available(TemplateKind::Content)->get(),
        ]);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        return redirect()->route('documents.edit', $this->documents->create($request->user(), $request->validated()));
    }

    public function edit(Document $document, OpenAIService $openAi, CostEstimator $estimator, TextExtractor $extractor): Response|RedirectResponse
    {
        Gate::authorize('view', $document);

        if (Gate::denies('update', $document)) {
            return redirect()->route('documents.preview', $document);
        }

        // no-store: going back must never reopen an old copy of the text.
        return response()->view('editor.edit', [
            'document' => $document->load('phrases', 'sections', 'assets', 'publication.version')->loadExists(['runs as is_generating' => fn ($runs) => $runs->where('status', RunStatus::Running)]),
            'sections' => SectionResource::collection($document->sections)->resolve(),
            'perspectives' => PhilosophicalPerspective::enabled()->get(['id', 'name', 'description']),
            'chosenPerspectives' => $document->perspectives()->pluck('philosophical_perspectives.id')->all(),
            'aiConfigured' => $openAi->isConfigured(),
            'estimates' => $estimator->operations(AnalysisDepth::tryFrom($document->settings['depth'] ?? '') ?? AnalysisDepth::Standard),
            'studies' => $estimator->studies($document->sections->sum(fn ($section) => mb_strlen($extractor->text($section->content)))),
            'spent' => (float) $document->generations()->sum('api_cost'),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function details(Document $document): View
    {
        Gate::authorize('update', $document);

        return view('documents.form', ['document' => $document->load('phrases'), 'modes' => AnalysisMode::cases()]);
    }

    public function update(DocumentRequest $request, Document $document): RedirectResponse
    {
        $this->documents->update($document, $request->safe()->except('template'));

        return redirect()->route('documents.edit', $document);
    }

    public function preview(Document $document, HtmlRenderer $renderer, VersionService $versions): View
    {
        Gate::authorize('view', $document);

        return view('documents.preview', [
            'document' => $document,
            'snapshot' => $versions->readable($versions->snapshotData($document)),
            'render' => $renderer->forScreen($document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => $asset->url()])->all()),
        ]);
    }

    public function duplicate(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('manage', $document);
        $this->documents->duplicate($document, $request->user());

        return redirect()->route('documents.index')->with('status', 'Se creó una copia de «'.$document->title.'».');
    }

    public function archive(Document $document): RedirectResponse
    {
        return $this->changeStatus($document, DocumentStatus::Archived, 'El documento se archivó. Puede recuperarlo en «Archivados».');
    }

    public function reactivate(Document $document): RedirectResponse
    {
        return $this->changeStatus($document, DocumentStatus::Draft, 'El documento volvió a sus borradores.');
    }

    private function changeStatus(Document $document, DocumentStatus $status, string $message): RedirectResponse
    {
        Gate::authorize('manage', $document);

        // A second click finds the change already made.
        if ($document->status !== $status) {
            abort_unless($document->status->canTransitionTo($status), 409);
            $document->forceFill(['status' => $status])->save();
        }

        return back()->with('status', $message);
    }
}

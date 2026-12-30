<?php

namespace App\Http\Controllers;

use App\Enums\VersionReason;
use App\Http\Resources\SectionResource;
use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentSection;
use App\Models\DocumentSectionVersion;
use App\Models\DocumentVersion;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VersionController extends Controller
{
    public function __construct(private VersionService $versions) {}

    public function section(Document $document, DocumentSection $section, HtmlRenderer $renderer): JsonResponse
    {
        Gate::authorize('update', $document);
        $urls = $document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => $asset->url()])->all();

        return response()->json($section->versions()->take(30)->get()->map(fn (DocumentSectionVersion $version) => [
            'id' => $version->id,
            'title' => $version->title,
            'reason' => $version->reason->label(),
            'date' => $version->created_at->format('d/m/Y H:i'),
            'html' => $renderer->render($version->content, $urls),
        ]));
    }

    public function restoreSection(Request $request, Document $document, DocumentSection $section, DocumentSectionVersion $version): SectionResource
    {
        Gate::authorize('update', $document);

        return new SectionResource($this->versions->restoreSection($version, $request->user()));
    }

    public function index(Document $document): View
    {
        Gate::authorize('update', $document);

        return view('documents.versions', ['document' => $document, 'versions' => $document->versions()->paginate(20)]);
    }

    public function store(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('update', $document);
        $this->versions->snapshotDocument($document, VersionReason::Manual, $request->user());

        return redirect()->route('documents.versions', $document)->with('status', 'La versión se guardó.');
    }

    public function restore(Request $request, Document $document, DocumentVersion $version): RedirectResponse
    {
        Gate::authorize('update', $document);
        $this->versions->restoreDocument($version, $request->user());

        return redirect()->route('documents.edit', $document)
            ->with('status', 'Se recuperó la versión del '.$version->created_at->format('d/m/Y H:i').'.');
    }
}

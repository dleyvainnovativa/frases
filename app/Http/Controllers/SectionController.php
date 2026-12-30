<?php

namespace App\Http\Controllers;

use App\Enums\SectionType;
use App\Http\Resources\SectionResource;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Services\Documents\SectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SectionController extends Controller
{
    private const MAX_CONTENT_KB = 2048;

    public function __construct(private SectionService $sections) {}

    public function show(Document $document, DocumentSection $section): SectionResource
    {
        Gate::authorize('update', $document);

        return new SectionResource($section);
    }

    public function store(Request $request, Document $document): JsonResponse
    {
        Gate::authorize('update', $document);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(SectionType::class)->except(SectionType::CentralPhrase)],
            'after' => ['nullable', 'integer'],
            'perspective' => ['nullable', 'prohibited_unless:type,'.SectionType::PhilosophicalAnalysis->value, Rule::exists('philosophical_perspectives', 'id')->where('enabled', true)],
        ]);

        return $this->created($this->sections->add($document, SectionType::from($data['type']), $data['title'], $data['after'] ?? null, perspectiveId: $data['perspective'] ?? null));
    }

    /** Content travels as a JSON string: Laravel would trim the spaces between words of an array. */
    public function update(Request $request, Document $document, DocumentSection $section): SectionResource
    {
        Gate::authorize('update', $document);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:'.self::MAX_CONTENT_KB * 1024],
            'revision' => ['required', 'integer', 'min:1'],
        ]);
        $content = json_decode($data['content'], true);

        if (! is_array($content)) {
            throw ValidationException::withMessages(['content' => 'No se pudo leer el texto de la sección.']);
        }

        $title = $data['title'] ?? 'Sin título';

        return new SectionResource($this->sections->save($section, $title, $content, (int) $data['revision'], $request->user()));
    }

    public function duplicate(Document $document, DocumentSection $section): JsonResponse
    {
        Gate::authorize('update', $document);
        abort_if($section->showsPhrases(), 422);

        return $this->created($this->sections->duplicate($section));
    }

    public function destroy(Document $document, DocumentSection $section): Response
    {
        Gate::authorize('update', $document);
        abort_if($section->showsPhrases(), 422);
        $section->delete();

        return response()->noContent();
    }

    public function restore(Document $document, int $sectionId): SectionResource
    {
        Gate::authorize('update', $document);
        $section = $document->sections()->onlyTrashed()->findOrFail($sectionId);
        $section->restore();

        return new SectionResource($section);
    }

    public function reorder(Request $request, Document $document): Response
    {
        Gate::authorize('update', $document);

        $data = $request->validate(['sections' => ['required', 'array'], 'sections.*' => ['integer', 'distinct']]);
        $this->sections->reorder($document, array_map(intval(...), $data['sections']));

        return response()->noContent();
    }

    private function created(DocumentSection $section): JsonResponse
    {
        return (new SectionResource($section))->response()->setStatusCode(201);
    }
}

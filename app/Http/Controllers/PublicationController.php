<?php

namespace App\Http\Controllers;

use App\Enums\PublicationVisibility;
use App\Models\Category;
use App\Models\Document;
use App\Services\Documents\PublicationService;
use App\Services\Documents\VersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function __construct(private PublicationService $publications) {}

    public function edit(Document $document, VersionService $versions): View
    {
        Gate::authorize('manage', $document);

        $publication = $document->publication()->with('version')->first();
        $document->setRelation('publication', $publication);

        $snapshot = $versions->snapshotData($document);

        return view('documents.publish', [
            'document' => $document,
            'publication' => $publication,
            'hasChanges' => $publication !== null && $this->publications->hasChanges($document),
            'lastReview' => $document->reviews()->with('reviewer')->first(),
            'marks' => $this->publications->unverifiedMarks($snapshot),
            'emptySections' => count($snapshot['sections']) - count($versions->readable($snapshot)['sections']),
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
        ]);
    }

    /** Administrators publish at once. Everyone else asks for a review. */
    public function store(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('update', $document);
        $settings = $this->settings($request);

        if (Gate::allows('publishDirectly', $document)) {
            $this->publications->publish($document, $request->user(), $settings);

            return $this->back($document, 'El documento se publicó.');
        }

        $this->publications->requestReview($document, $request->user(), $settings);

        return $this->back($document, 'El documento se envió a revisión.');
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('manage', $document);
        $this->publications->updateSettings($document->publication()->firstOrFail(), $this->settings($request));

        return $this->back($document, 'Los cambios se guardaron.');
    }

    public function withdraw(Document $document): RedirectResponse
    {
        Gate::authorize('manage', $document);
        $this->publications->withdraw($document);

        return $this->back($document, 'El documento volvió a sus borradores.');
    }

    private function settings(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'visibility' => ['required', Rule::enum(PublicationVisibility::class)],
            'allows_pdf' => ['required', 'boolean'],
        ], attributes: ['category_id' => 'categoría', 'visibility' => 'quién puede verlo']);

        return [
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
            'visibility' => $data['visibility'],
            'allows_pdf' => $request->boolean('allows_pdf'),
        ];
    }

    private function back(Document $document, string $message): RedirectResponse
    {
        return redirect()->route('publication.edit', $document)->with('status', $message);
    }
}

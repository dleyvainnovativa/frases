<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Models\DocumentAsset;
use App\Models\DocumentReview;
use App\Services\Documents\PublicationService;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private PublicationService $publications) {}

    public function index(): View
    {
        Gate::authorize('reviewDocuments');

        return view('reviews.index', [
            'reviews' => DocumentReview::with('user', 'version')->whereHas('document')->where('status', ReviewStatus::Pending)->oldest()->paginate(20),
        ]);
    }

    public function show(DocumentReview $review, HtmlRenderer $renderer, VersionService $versions): View|RedirectResponse
    {
        Gate::authorize('reviewDocuments');

        if ($review->status !== ReviewStatus::Pending || ! $review->document) {
            return redirect()->route('reviews.index')->with('status', 'Ese documento ya no está en revisión.');
        }

        $snapshot = $versions->readable($review->version->snapshot);

        return view('reviews.show', [
            'review' => $review,
            'document' => $review->document,
            'snapshot' => $snapshot,
            'marks' => $this->publications->unverifiedMarks($snapshot),
            'render' => $renderer->forScreen($review->document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => $asset->url()])->all()),
        ]);
    }

    public function approve(Request $request, DocumentReview $review): RedirectResponse
    {
        Gate::authorize('decide', $review);
        $this->publications->approve($review, $request->user());

        return redirect()->route('reviews.index')->with('status', 'El documento se aprobó y se publicó.');
    }

    public function requestChanges(Request $request, DocumentReview $review): RedirectResponse
    {
        Gate::authorize('decide', $review);
        $data = $request->validate(['comment' => ['required', 'string', 'max:3000']], ['comment.required' => 'Escriba qué hay que cambiar.']);
        $this->publications->requestChanges($review, $request->user(), $data['comment']);

        return redirect()->route('reviews.index')->with('status', 'El documento volvió a quien lo escribió, con sus comentarios.');
    }
}

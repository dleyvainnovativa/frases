<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\PublicationVisibility;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentPublication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Everybody's documents and articles. */
class ContentController extends Controller
{
    public function documents(Request $request): View
    {
        Gate::authorize('administer');
        $status = DocumentStatus::tryFrom((string) $request->string('estado'));

        return view('admin.documents', [
            'search' => $this->search($request),
            'status' => $status,
            'statuses' => DocumentStatus::cases(),
            'documents' => Document::with('user', 'publication')
                ->when($this->search($request), fn ($query, $search) => $query->where(fn ($query) => $query
                    ->where('title', 'like', $this->pattern($search))
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', $this->pattern($search)))))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('updated_at')->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function publications(Request $request): View
    {
        Gate::authorize('administer');
        $visibility = PublicationVisibility::tryFrom((string) $request->string('visibilidad'));

        return view('admin.publications', [
            'search' => $this->search($request),
            'visibility' => $visibility,
            'visibilities' => PublicationVisibility::cases(),
            'publications' => DocumentPublication::with('document.user', 'category')->whereHas('document')
                ->when($this->search($request), fn ($query, $search) => $query->where('title', 'like', $this->pattern($search)))
                ->when($visibility, fn ($query) => $query->where('visibility', $visibility))
                ->latest('published_at')->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    private function search(Request $request): string
    {
        return $request->string('buscar')->trim()->limit(100, '')->value();
    }

    private function pattern(string $search): string
    {
        return '%'.addcslashes($search, '%_\\').'%';
    }
}

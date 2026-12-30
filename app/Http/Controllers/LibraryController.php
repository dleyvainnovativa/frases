<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DocumentAsset;
use App\Models\DocumentPublication;
use App\Models\PhilosophicalPerspective;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use App\Services\Exports\DocumentPdf;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public pages. They read only from publications, never from drafts. */
class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $search = Str::limit(trim((string) $request->string('buscar')), 100, '');
        $category = Category::where('slug', (string) $request->string('categoria'))->first();
        $perspective = PhilosophicalPerspective::where('slug', (string) $request->string('perspectiva'))->first();
        $query = DocumentPublication::listed()->with('category', 'perspectives', 'document.user');

        // Every word must appear. The database ignores accents and capitals.
        foreach (array_slice(preg_split('/\s+/', $search, flags: PREG_SPLIT_NO_EMPTY), 0, 8) as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($match) => $match->where('title', 'like', $pattern)->orWhere('excerpt', 'like', $pattern)->orWhere('search_text', 'like', $pattern));
        }

        return view('library.index', [
            'search' => $search,
            'category' => $category,
            'perspective' => $perspective,
            'publications' => $query
                ->when($category, fn ($query) => $query->whereBelongsTo($category))
                ->when($perspective, fn ($query) => $query->whereHas('perspectives', fn ($match) => $match->whereKey($perspective->id)))
                ->latest('first_published_at')->latest('id')->paginate(12)->withQueryString(),
            'categories' => Category::whereHas('publications', fn ($query) => $query->listed())->orderBy('position')->orderBy('name')->get(),
            'perspectives' => PhilosophicalPerspective::whereHas('publications', fn ($query) => $query->listed())->orderBy('position')->get(),
        ]);
    }

    public function show(DocumentPublication $publication, HtmlRenderer $renderer, VersionService $versions): View
    {
        $this->ensureVisible($publication);
        $publication->load('version', 'category', 'perspectives', 'document.user', 'document.assets');
        $images = $publication->document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => route('library.image', [$publication, $asset], absolute: false)]);
        $snapshot = $versions->readable($publication->version->snapshot);

        return view('library.show', [
            'publication' => $publication,
            'snapshot' => $snapshot,
            'sections' => $sections = $this->sections($snapshot, $renderer->forScreen($images->all())),
            'minutes' => max(1, (int) round(str_word_count(Str::ascii(strip_tags(implode(' ', array_column($sections, 'html'))))) / 200)),
            'author' => $publication->document->user,
            'related' => $this->related($publication),
        ]);
    }

    /** @return array<array{id: string, title: string, phrases: ?array, html: string, dropCap: bool}> The ids are what the index links to */
    private function sections(array $snapshot, Closure $render): array
    {
        $used = ['contenido', 'indice', 'indice-titulo', 'en-este-estudio', 'perspectivas', 'relacionados'];
        $sections = [];
        $hasText = false;

        foreach ($snapshot['sections'] as $section) {
            $title = trim($section['title']);
            $base = Str::slug($title) ?: 'seccion';
            for ($id = $base, $number = 2; in_array($id, $used, true); $number++) {
                $id = "$base-$number";
            }
            $used[] = $id;
            $isPhrase = $section['type'] === 'central_phrase';
            $html = $isPhrase ? '' : (string) $render($section['content']);
            // A large first letter needs a paragraph long enough to flow around it.
            preg_match('~^<p[^>]*>(.*?)</p>~su', $html, $first);
            $sections[] = [
                'id' => $id,
                'title' => $title,
                'phrases' => $isPhrase ? $snapshot['phrases'] : null,
                'html' => $html,
                'dropCap' => ! $isPhrase && ! $hasText && mb_strlen(strip_tags($first[1] ?? '')) > 250,
            ];
            $hasText = $hasText || ! $isPhrase;
        }

        return $sections;
    }

    public function pdf(DocumentPublication $publication, DocumentPdf $pdf): Response
    {
        $this->ensureVisible($publication);
        abort_unless($publication->allows_pdf, 404);

        return PrintController::respond($pdf->fromPublishedVersion($publication->version), $publication->title, download: true);
    }

    /** Only images that the published version shows, never others from the draft. */
    public function image(DocumentPublication $publication, DocumentAsset $asset): StreamedResponse
    {
        $this->ensureVisible($publication);
        abort_unless($asset->document_id === $publication->document_id && in_array($asset->id, $publication->version->assetIds(), true), 404);

        return Storage::disk($asset->disk)->response($asset->path, headers: [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemap(): Response
    {
        return response()->view('library.sitemap', [
            'publications' => DocumentPublication::listed()->latest('published_at')->limit(5000)->get(['id', 'slug', 'published_at']),
        ])->header('Content-Type', 'application/xml');
    }

    private function ensureVisible(DocumentPublication $publication): void
    {
        abort_unless($publication->isVisible() && $publication->document !== null, 404);
    }

    /** Studies that share the most perspectives, then those of the same category. */
    private function related(DocumentPublication $publication)
    {
        $perspectives = $publication->perspectives->modelKeys();

        return DocumentPublication::listed()->with('document.user', 'category')->whereKeyNot($publication->id)
            ->where(fn ($query) => $query
                ->whereHas('perspectives', fn ($match) => $match->whereKey($perspectives))
                ->when($publication->category_id, fn ($query, $id) => $query->orWhere('category_id', $id)))
            ->withCount(['perspectives as shared' => fn ($query) => $query->whereKey($perspectives)])
            ->orderByDesc('shared')->latest('first_published_at')->limit(3)->get();
    }
}

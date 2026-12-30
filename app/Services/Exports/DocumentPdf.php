<?php

namespace App\Services\Exports;

use App\Enums\PaperSize;
use App\Enums\TemplateKind;
use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentTemplate;
use App\Models\DocumentVersion;
use App\Services\Documents\VersionService;
use App\Services\Editor\HtmlRenderer;
use Illuminate\Support\Facades\Storage;

/** Turns a document, or one of its versions, into a PDF with the look the author chose. */
class DocumentPdf
{
    /** The size menu's normal text is 14 points. Each style decides how large that prints. */
    private const NORMAL_SIZE = 14;

    public function __construct(
        private PdfService $pdf,
        private HtmlRenderer $renderer,
        private ImagePreparer $images,
        private VersionService $versions,
    ) {}

    public function fromDraft(Document $document): string
    {
        return $this->render($document, (new DocumentVersion)->forceFill(['snapshot' => $this->versions->snapshotData($document)]));
    }

    /** The version of an article never changes, so its PDF is made once per version and style. */
    public function fromPublishedVersion(DocumentVersion $version): string
    {
        $style = $this->style($this->versions->readable($version->snapshot)['print']['style']);
        $folder = "publications/$version->document_id";
        // An administrator can change the style, and then the PDF is made again.
        $path = "$folder/$version->id-".substr(sha1(json_encode($style)), 0, 10).'.pdf';

        if (! Storage::exists($path)) {
            $pdf = $this->render($version->document, $version);
            Storage::delete(Storage::files($folder));
            Storage::put($path, $pdf);
        }

        return Storage::get($path);
    }

    private function render(Document $document, DocumentVersion $version): string
    {
        $snapshot = $this->versions->readable($version->snapshot);
        $print = $snapshot['print'];
        $style = $this->style($print['style']);
        $images = $document->assets->mapWithKeys(fn (DocumentAsset $asset) => [$asset->id => fn () => $this->images->dataUri($asset)]);
        $used = $version->assetIds();
        $images = $images->only($used)->map(fn ($image) => $image())->filter()->all();
        $point = $style['size'] / self::NORMAL_SIZE;

        $html = view('exports.document', [
            'document' => $snapshot,
            'author' => $document->user->name,
            'style' => $style,
            'cover' => $print['cover'],
            'contents' => $print['contents'],
            'render' => fn (array $content) => $this->renderer->render($content, $images, headingOffset: 2, point: $point),
        ])->render();

        return $this->pdf->render($html, PaperSize::from($print['paper']), $style, $snapshot['title'], $document->user->name, $print['cover']);
    }

    /** A style that no longer exists falls back to the first one. */
    private function style(string $slug): array
    {
        $templates = DocumentTemplate::where('kind', TemplateKind::Visual)->orderBy('position')->get();

        return ($templates->firstWhere('slug', $slug) ?? $templates->firstOrFail())->config;
    }
}

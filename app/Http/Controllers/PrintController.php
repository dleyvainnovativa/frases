<?php

namespace App\Http\Controllers;

use App\Enums\PaperSize;
use App\Enums\TemplateKind;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Services\Exports\DocumentPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrintController extends Controller
{
    public function show(Document $document): View
    {
        Gate::authorize('view', $document);

        return view('documents.print', [
            'document' => $document,
            'print' => $document->printSettings(),
            'styles' => DocumentTemplate::available(TemplateKind::Visual)->get(),
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $print = $request->validate([
            'style' => ['required', Rule::exists('document_templates', 'slug')->where('kind', TemplateKind::Visual->value)->where('enabled', true)],
            'paper' => ['required', Rule::enum(PaperSize::class)],
            'cover' => ['required', 'boolean'],
            'contents' => ['required', 'boolean'],
        ], attributes: ['style' => 'estilo', 'paper' => 'tamaño de hoja']);

        $document->update(['settings' => [...$document->settings ?? [], 'print' => [
            ...$print, 'cover' => $request->boolean('cover'), 'contents' => $request->boolean('contents'),
        ]]]);

        return redirect()->route('documents.print', $document);
    }

    public function pdf(Request $request, Document $document, DocumentPdf $pdf): Response
    {
        Gate::authorize('view', $document);

        return self::respond($pdf->fromDraft($document), $document->title, $request->boolean('descargar'));
    }

    public static function respond(string $bytes, string $title, bool $download): Response
    {
        $name = (Str::slug($title) ?: 'documento').'.pdf';

        return response($bytes, headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline')."; filename=\"$name\"",
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

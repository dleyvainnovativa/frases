<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TemplateKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\TemplateRequest;
use App\Models\DocumentTemplate;
use App\Models\PhilosophicalPerspective;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('administer');
        $templates = DocumentTemplate::orderBy('position')->orderBy('id')->get();

        return view('admin.templates.index', [
            'styles' => $templates->where('kind', TemplateKind::Visual),
            'types' => $templates->where('kind', TemplateKind::Content),
        ]);
    }

    /** A new template starts as a copy of the first one of its kind. */
    public function create(TemplateKind $kind): View
    {
        Gate::authorize('administer');
        $first = DocumentTemplate::where('kind', $kind)->orderBy('position')->firstOrFail();

        return $this->form(new DocumentTemplate([
            'kind' => $kind, 'name' => '', 'description' => '', 'config' => $first->config, 'enabled' => true,
            'position' => DocumentTemplate::where('kind', $kind)->max('position') + 1,
        ]));
    }

    public function store(TemplateRequest $request, TemplateKind $kind): RedirectResponse
    {
        $base = Str::limit(Str::slug($request->validated('name')), 50, '') ?: 'plantilla';
        $slug = $base;

        for ($number = 2; DocumentTemplate::where('kind', $kind)->where('slug', $slug)->exists(); $number++) {
            $slug = "$base-$number";
        }

        DocumentTemplate::create([...$request->template(), 'kind' => $kind, 'slug' => $slug]);

        return redirect()->route('admin.templates.index')->with('status', 'La plantilla se creó.');
    }

    public function edit(DocumentTemplate $template): View
    {
        Gate::authorize('administer');

        return $this->form($template);
    }

    /** The slug stays, because documents refer to their style by it. */
    public function update(TemplateRequest $request, DocumentTemplate $template): RedirectResponse
    {
        $template->update($request->template());

        return redirect()->route('admin.templates.index')->with('status', 'Los cambios se guardaron.');
    }

    private function form(DocumentTemplate $template): View
    {
        return view('admin.templates.form', [
            'template' => $template,
            'config' => $template->config,
            'perspectives' => PhilosophicalPerspective::enabled()->get(),
            'styles' => DocumentTemplate::available(TemplateKind::Visual)->get(),
        ]);
    }
}

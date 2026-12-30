<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerspectiveRequest;
use App\Models\PhilosophicalPerspective;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PerspectiveController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', PhilosophicalPerspective::class);

        return view('admin.perspectives.index', ['perspectives' => PhilosophicalPerspective::orderBy('position')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', PhilosophicalPerspective::class);

        return view('admin.perspectives.form', ['perspective' => new PhilosophicalPerspective([
            'objectives' => [], 'recommended_sources' => [], 'enabled' => true, 'position' => PhilosophicalPerspective::max('position') + 1,
        ])]);
    }

    public function store(PerspectiveRequest $request): RedirectResponse
    {
        PhilosophicalPerspective::create([...$request->perspective(), 'slug' => $this->slug($request->validated('name'))]);

        return redirect()->route('admin.perspectives.index')->with('status', 'La perspectiva se creó.');
    }

    public function edit(PhilosophicalPerspective $perspective): View
    {
        Gate::authorize('update', $perspective);

        return view('admin.perspectives.form', ['perspective' => $perspective]);
    }

    /** The version rises only when what the AI reads changes. */
    public function update(PerspectiveRequest $request, PhilosophicalPerspective $perspective): RedirectResponse
    {
        $perspective->fill($request->perspective());

        if ($perspective->isDirty(['name', 'ai_instructions', 'objectives', 'recommended_sources'])) {
            $perspective->prompt_version++;
        }

        $perspective->save();

        return redirect()->route('admin.perspectives.index')->with('status', 'Los cambios se guardaron.');
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'perspectiva';
        $slug = $base;

        for ($number = 2; PhilosophicalPerspective::where('slug', $slug)->exists(); $number++) {
            $slug = "$base-$number";
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        return view('admin.categories.index', ['categories' => Category::withCount('publications')->orderBy('position')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.form', ['category' => new Category(['position' => Category::max('position') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);
        $data = $this->validated($request);
        Category::create([...$data, 'slug' => $this->slug($data['name'])]);

        return redirect()->route('admin.categories.index')->with('status', 'La categoría se creó.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.form', ['category' => $category]);
    }

    /** The address stays the same, so shared links keep working. */
    public function update(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);
        $category->update($this->validated($request));

        return redirect()->route('admin.categories.index')->with('status', 'Los cambios se guardaron.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'La categoría se eliminó. Sus estudios siguen publicados, sin categoría.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'position' => ['required', 'integer', 'min:1', 'max:999'],
        ], attributes: ['name' => 'nombre', 'description' => 'descripción', 'position' => 'orden']);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'categoria';
        $slug = $base;

        for ($number = 2; Category::where('slug', $slug)->exists(); $number++) {
            $slug = "$base-$number";
        }

        return $slug;
    }
}

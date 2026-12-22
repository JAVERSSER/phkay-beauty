<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The categories of the shop, in the order the home page and the filters show them. */
class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/categories/index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('position')
                ->orderBy('id')
                ->get(['id', 'name', 'slug', 'description', 'position']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Category::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['name']),
            // At the end of the list.
            'position' => (int) Category::query()->max('position') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "The category {$data['name']} was added."]);

        return back();
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        // The slug stays, so links to the category that people saved keep working.
        $category->update($this->validated($request, $category));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The category was saved.']);

        return back();
    }

    /** One place up or down in the list. */
    public function move(Request $request, Category $category): RedirectResponse
    {
        $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        DB::transaction(function () use ($request, $category): void {
            $ids = Category::query()->orderBy('position')->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $from = (int) array_search($category->id, $ids, true);
            $to = $request->input('direction') === 'up' ? $from - 1 : $from + 1;

            if (! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            // Numbered again from 1, because older categories may all have the same position.
            foreach ($ids as $index => $id) {
                Category::query()->whereKey($id)->update(['position' => $index + 1]);
            }
        });

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Products need a category, and old orders still point to those products.
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => 'Move its products to another category first.']);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The category was deleted.']);

        return back();
    }

    /** @return array{name: string, description: string} */
    private function validated(Request $request, ?Category $category = null): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'There is already a category with this name.']);

        return [
            'name' => trim($request->string('name')->toString()),
            // The home page shows it under the name. It may stay empty.
            'description' => trim($request->string('description')->toString()),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        // Names written only in Khmer may give an empty slug.
        $base = Str::slug($name) ?: 'category';
        $slug = $base;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}

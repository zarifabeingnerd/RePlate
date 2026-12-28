<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => FoodCategory::withCount('listings')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        FoodCategory::create($this->validated($request));

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, FoodCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('success', 'Category updated.');
    }

    public function destroy(FoodCategory $category): RedirectResponse
    {
        if ($category->listings()->withTrashed()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('success', 'Category is in use, so it was deactivated instead of deleted.');
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?FoodCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('food_categories', 'name')->ignore($category)],
            'icon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'],
            'kg_per_serving' => ['required', 'numeric', 'min:0.05', 'max:10'],
            'co2_per_kg' => ['required', 'numeric', 'min:0', 'max:50'],
            'max_shelf_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
        ]);

        return $data + ['slug' => Str::slug($data['name']), 'is_active' => $request->boolean('is_active')];
    }
}

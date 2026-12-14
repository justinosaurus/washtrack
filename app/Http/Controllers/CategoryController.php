<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('orders')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Category::query()->create([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'price_per_kg' => round((float) $validated['price_per_kg'], 2),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Laundry category created successfully.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();

        $category->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'price_per_kg' => round((float) $validated['price_per_kg'], 2),
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', "Category '{$category->name}' updated. Existing orders retain their snapshot pricing.");
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $stateLabel = $category->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('categories.index')
            ->with('success', "Category '{$category->name}' has been {$stateLabel}.");
    }
}

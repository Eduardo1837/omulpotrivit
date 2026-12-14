<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {
    }

    public function index()
    {
        $categories = $this->categoryService->getAllCategories();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = $this->categoryService->getAllCategories();

        return view('admin.categories.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $this->categoryService->createCategory($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(int|string $id)
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            abort(404);
        }

        $categories = $this->categoryService->getParentCandidatesFor($id);

        return view('admin.categories.edit', compact('category', 'categories'));
    }

    public function update(Request $request, int|string $id)
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $id,
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id|not_in:' . $id,
        ]);

        if (!$this->categoryService->updateCategory($id, $validated)) {
            return back()->withInput()->with('error', 'Invalid category parent hierarchy.');
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(int|string $id)
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            abort(404);
        }

        if (!$this->categoryService->deleteCategory($id)) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'Cannot delete a category that still has listings.');
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }
}

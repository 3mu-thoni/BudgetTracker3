<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::forUser($request->user()->id)
            ->withCount('transactions')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'type'  => 'required|in:income,expense',
            'icon'  => 'nullable|string|max:50',
            'color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $data['user_id'] = $request->user()->id;
        Category::create($data);

        return back()->with('success', 'Category created.');
    }

    public function edit(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        $categories = Category::forUser($request->user()->id)->orderBy('name')->get();
        return view('categories.edit', compact('category', 'categories'));
    }

    public function update(Request $request, Category $category)
    {
        $this->authorize('update', $category);

        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'type'  => 'required|in:income,expense',
            'icon'  => 'nullable|string|max:50',
            'color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $category->update($data);
        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);

        if ($category->transactions()->exists()) {
            return back()->with('error', 'Cannot delete a category that has transactions.');
        }

        $category->delete();
        return back()->with('success', 'Category deleted.');
    }
}
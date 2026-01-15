<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;

class CategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index()
    {
        $categories = Category::all();

        return response()->json($categories);
    }

    /**
     * Store a newly created category.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($validated);

        activity()
            ->performedOn($category)
            ->causedBy(auth()->user())
            ->log("Catégorie '{$category->name}' créée.");

        return response()->json($category, 201);
    }

    /**
     * Display the specified category.
     */
    public function show($id)
    {
        $category = Category::findOrFail($id);

        activity()
            ->performedOn($category)
            ->causedBy(auth()->user())
            ->log("Catégorie '{$category->name}' consultée.");

        return response()->json($category);
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $id,
            'description' => 'nullable|string',
        ]);

        $category->update($validated);

        activity()
            ->performedOn($category)
            ->causedBy(auth()->user())
            ->log("Catégorie '{$category->name}' mise à jour.");

        return response()->json($category);
    }

    /**
     * Remove the specified category.
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $name = $category->name;
        $category->delete();

        activity()
            ->causedBy(auth()->user())
            ->log("Catégorie '{$name}' supprimée.");

        return response()->json(['message' => 'Category deleted successfully']);
    }
}

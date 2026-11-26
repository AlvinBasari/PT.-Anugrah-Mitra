<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('items')->orderBy('name')->paginate(15);

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:categories,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $category = Category::create($validated);

        ActivityLog::record('created', 'Category', "Menambah kategori {$category->name} ({$category->code})", $category->id);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:categories,code,' . $category->id],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $category->update($validated);

        ActivityLog::record('updated', 'Category', "Memperbarui kategori {$category->name}", $category->id);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.');
        }

        $name = $category->name;
        $category->delete();

        ActivityLog::record('deleted', 'Category', "Menghapus kategori {$name}");

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}

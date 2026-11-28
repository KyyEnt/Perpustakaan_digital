<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query()->orderBy('nama_kategori');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where('nama_kategori', 'like', "%{$search}%");
        }

        $categories = $query->paginate(10)->withQueryString();

        return view('master.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
        ]);

        Category::query()->create($validated);

        return redirect()->route('categories.index')->with('success', 'Data kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
        ]);

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Data kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Data kategori berhasil dihapus.');
    }
}
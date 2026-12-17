<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $categories = Category::when($search, function ($query, $search) {
                $query->where('nama_kategori', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Kirim daftar nama kategori (lowercase) ke view agar bisa dicek langsung saat mengetik
        $existingCategories = Category::pluck('nama_kategori')
            ->map(fn ($name) => mb_strtolower(trim($name)))
            ->values();

        return view('master.categories.index', compact('categories', 'search', 'existingCategories'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'nama_kategori' => trim((string) $request->nama_kategori),
        ]);

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nama_kategori'),
            ],
        ], [
            'nama_kategori.unique' => 'Kategori ini sudah ada.',
        ]);

        Category::create($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $request->merge([
            'nama_kategori' => trim((string) $request->nama_kategori),
        ]);

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nama_kategori')->ignore($category->id),
            ],
        ], [
            'nama_kategori.unique' => 'Kategori ini sudah ada.',
        ]);

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Author::query()->orderBy('nama_penulis');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where('nama_penulis', 'like', "%{$search}%");
        }

        $authors = $query->paginate(10)->withQueryString();

        return view('master.authors.index', compact('authors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_penulis' => ['required', 'string', 'max:150'],
        ]);

        Author::query()->create($validated);

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil ditambahkan.');
    }

    public function update(Request $request, Author $author): RedirectResponse
    {
        $validated = $request->validate([
            'nama_penulis' => ['required', 'string', 'max:150'],
        ]);

        $author->update($validated);

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil diperbarui.');
    }

    public function destroy(Author $author): RedirectResponse
    {
        $author->delete();

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil dihapus.');
    }
}
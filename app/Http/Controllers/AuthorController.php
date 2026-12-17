<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthorController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $authors = Author::when($search, function ($query, $search) {
                $query->where('nama_penulis', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('master.authors.index', compact('authors', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_penulis' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('authors', 'email')->whereNull('deleted_at'),
            ],
        ], [
            'email.unique' => 'Email penulis ini sudah terdaftar.',
        ]);

        Author::create($validated);

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil ditambahkan.');
    }

    public function update(Request $request, Author $author)
    {
        $validated = $request->validate([
            'nama_penulis' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('authors', 'email')
                    ->ignore($author->id)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'email.unique' => 'Email penulis ini sudah digunakan penulis lain.',
        ]);

        $author->update($validated);

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil diperbarui.');
    }

    public function destroy(Author $author)
    {
        $author->delete();

        return redirect()->route('authors.index')->with('success', 'Data penulis berhasil dihapus.');
    }
}
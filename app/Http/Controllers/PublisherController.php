<?php

namespace App\Http\Controllers;

use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublisherController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $publishers = Publisher::when($search, function ($query, $search) {
                $query->where('nama_penerbit', 'like', "%{$search}%")
                      ->orWhere('alamat', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('master.publishers.index', compact('publishers', 'search'));
    }

    public function store(Request $request)
    {
        // Ubah string kosong menjadi null agar constraint unique di DB aman untuk data opsional
        $request->merge([
            'alamat' => $request->filled('alamat') ? trim($request->alamat) : null,
        ]);

        $validated = $request->validate([
            'nama_penerbit' => ['required', 'string', 'max:150'],
            'alamat' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('publishers', 'alamat')->whereNull('deleted_at'),
            ],
        ], [
            'alamat.unique' => 'Alamat penerbit ini sudah terdaftar pada penerbit lain.',
        ]);

        Publisher::create($validated);

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil ditambahkan.');
    }

    public function update(Request $request, Publisher $publisher)
    {
        $request->merge([
            'alamat' => $request->filled('alamat') ? trim($request->alamat) : null,
        ]);

        $validated = $request->validate([
            'nama_penerbit' => ['required', 'string', 'max:150'],
            'alamat' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('publishers', 'alamat')
                    ->ignore($publisher->id)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'alamat.unique' => 'Alamat penerbit ini sudah digunakan penerbit lain.',
        ]);

        $publisher->update($validated);

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil diperbarui.');
    }

    public function destroy(Publisher $publisher)
    {
        $publisher->delete();

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil dihapus.');
    }
}
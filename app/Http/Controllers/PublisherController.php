<?php

namespace App\Http\Controllers;

use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublisherController extends Controller
{
    public function index(Request $request): View
    {
        $query = Publisher::query()->orderBy('nama_penerbit');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where('nama_penerbit', 'like', "%{$search}%");
        }

        $publishers = $query->paginate(10)->withQueryString();

        return view('master.publishers.index', compact('publishers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_penerbit' => ['required', 'string', 'max:150'],
        ]);

        Publisher::query()->create($validated);

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil ditambahkan.');
    }

    public function update(Request $request, Publisher $publisher): RedirectResponse
    {
        $validated = $request->validate([
            'nama_penerbit' => ['required', 'string', 'max:150'],
        ]);

        $publisher->update($validated);

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil diperbarui.');
    }

    public function destroy(Publisher $publisher): RedirectResponse
    {
        $publisher->delete();

        return redirect()->route('publishers.index')->with('success', 'Data penerbit berhasil dihapus.');
    }
}
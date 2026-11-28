<?php

namespace App\Http\Controllers;

use App\Models\Rack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RackController extends Controller
{
    public function index(Request $request): View
    {
        $query = Rack::query()->orderBy('kode_rak');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_rak', 'like', "%{$search}%")
                    ->orWhere('nama_rak', 'like', "%{$search}%")
                    ->orWhere('deskripsi_lokasi', 'like', "%{$search}%");
            });
        }

        $racks = $query->paginate(10)->withQueryString();

        return view('master.racks.index', compact('racks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_rak' => ['required', 'string', 'max:100', Rule::unique('rak_buku', 'kode_rak')],
            'nama_rak' => ['required', 'string', 'max:100'],
            'deskripsi_lokasi' => ['nullable', 'string'],
        ]);

        Rack::query()->create([
            'kode_rak' => $validated['kode_rak'],
            'nama_rak' => $validated['nama_rak'],
            'deskripsi_lokasi' => $validated['deskripsi_lokasi'] ?? null,
        ]);

        return redirect()->route('racks.index')->with('success', 'Data rak buku berhasil ditambahkan.');
    }

    public function update(Request $request, Rack $rack): RedirectResponse
    {
        $validated = $request->validate([
            'kode_rak' => ['required', 'string', 'max:100', Rule::unique('rak_buku', 'kode_rak')->ignore($rack->id)],
            'nama_rak' => ['required', 'string', 'max:100'],
            'deskripsi_lokasi' => ['nullable', 'string'],
        ]);

        $rack->update([
            'kode_rak' => $validated['kode_rak'],
            'nama_rak' => $validated['nama_rak'],
            'deskripsi_lokasi' => $validated['deskripsi_lokasi'] ?? null,
        ]);

        return redirect()->route('racks.index')->with('success', 'Data rak buku berhasil diperbarui.');
    }

    public function destroy(Rack $rack): RedirectResponse
    {
        $rack->delete();

        return redirect()->route('racks.index')->with('success', 'Data rak buku berhasil dihapus.');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Rack;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RackController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $racks = Rack::when($search, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_rak', 'like', "%{$search}%")
                    ->orWhere('nama_rak', 'like', "%{$search}%")
                    ->orWhere('deskripsi_lokasi', 'like', "%{$search}%");
            });
        })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $existingRackCodes = Rack::pluck('kode_rak')
            ->map(fn($code) => Str::upper(trim((string) $code)))
            ->filter()
            ->unique()
            ->values();

        $existingCodes = $existingRackCodes;

        return view('master.racks.index', compact(
            'racks',
            'search',
            'existingRackCodes',
            'existingCodes'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_rak' => ['required', 'string', 'max:100'],
            'deskripsi_lokasi' => ['nullable', 'string'],
        ]);

        $validated['nama_rak'] = trim($validated['nama_rak']);
        $validated['deskripsi_lokasi'] = isset($validated['deskripsi_lokasi'])
            ? trim($validated['deskripsi_lokasi'])
            : null;
        $validated['kode_rak'] = $this->generateRackCode($validated['nama_rak']);

        Rack::create($validated);

        return redirect()
            ->route('racks.index')
            ->with('success', "Rak berhasil ditambahkan dengan kode {$validated['kode_rak']}.");
    }

    public function update(Request $request, Rack $rack)
    {
        $validated = $request->validate([
            'nama_rak' => ['required', 'string', 'max:100'],
            'deskripsi_lokasi' => ['nullable', 'string'],
        ]);

        $newNamaRak = trim($validated['nama_rak']);
        $validated['nama_rak'] = $newNamaRak;
        $validated['deskripsi_lokasi'] = isset($validated['deskripsi_lokasi'])
            ? trim($validated['deskripsi_lokasi'])
            : null;

        if (Str::lower(trim((string) $rack->nama_rak)) !== Str::lower($newNamaRak)) {
            $validated['kode_rak'] = $this->generateRackCode($newNamaRak, $rack->id);
        } else {
            $validated['kode_rak'] = $rack->kode_rak;
        }

        $rack->update($validated);

        return redirect()
            ->route('racks.index')
            ->with('success', "Data rak berhasil diperbarui ({$validated['kode_rak']}).");
    }

    public function destroy(Rack $rack)
    {
        $rack->delete();

        return redirect()
            ->route('racks.index')
            ->with('success', 'Data rak berhasil dihapus.');
    }

    /**
     * Format: RAK-<INISIAL_3_HURUF>-<URUTAN_3_DIGIT>
     * - 1 kata: 3 huruf pertama
     * - 2 kata: huruf ke-1 kata 1 + huruf ke-1 kata 2 + huruf ke-3 kata 2
     * - >= 3 kata: huruf ke-1 dari 3 kata pertama
     */
    private function generateRackCode(string $namaRak, ?int $ignoreId = null): string
    {
        $initials = $this->buildThreeLetterInitial($namaRak);
        $prefix = "RAK-{$initials}-";

        $existingCodes = Rack::where('kode_rak', 'like', $prefix . '%')
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->pluck('kode_rak');

        $maxSeq = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^RAK-' . preg_quote($initials, '/') . '-(\d+)$/i', trim((string) $code), $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextNumber = $maxSeq + 1;

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    private function buildThreeLetterInitial(string $namaRak): string
    {
        $cleaned = preg_replace('/[^A-Za-z\s]/', ' ', $namaRak) ?? '';
        $words = preg_split('/\s+/', trim($cleaned), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (empty($words)) {
            return 'RAK';
        }

        if (count($words) === 1) {
            $word = Str::upper($words[0]);
            return Str::padRight(Str::substr($word, 0, 3), 3, 'X');
        }

        if (count($words) === 2) {
            $w1 = Str::upper($words[0]);
            $w2 = Str::upper($words[1]);
            $firstChar = Str::substr($w1, 0, 1);
            $secondChar = Str::substr($w2, 0, 1);
            $thirdChar = Str::length($w2) >= 3
                ? Str::substr($w2, 2, 1)
                : (Str::length($w2) >= 2 ? Str::substr($w2, 1, 1) : Str::substr($w1, 1, 1));

            return Str::padRight($firstChar . $secondChar . $thirdChar, 3, 'X');
        }

        $initials = '';
        foreach (array_slice($words, 0, 3) as $word) {
            $initials .= Str::upper(Str::substr($word, 0, 1));
        }

        return Str::padRight($initials, 3, 'X');
    }
}

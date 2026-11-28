<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Ebook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EbookController extends Controller
{
    public function index(Request $request): View
    {
        $query = Ebook::query()
            ->with('book')
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->whereHas('book', function ($q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('format_file')) {
            $query->where('format_file', (string) $request->string('format_file'));
        }

        $ebooks = $query->paginate(10)->withQueryString();
        $books = Book::query()->orderBy('judul')->get();

        return view('ebooks.index', compact('ebooks', 'books'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_buku' => ['required', 'integer', Rule::exists('books', 'id')],
            'format_file' => ['required', Rule::in(['pdf', 'epub', 'mobi'])],
            'file_ebook' => ['required', 'file', 'max:51200'],
        ]);

        $uploadedFile = $request->file('file_ebook');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());

        if ($extension !== $validated['format_file']) {
            return back()
                ->withErrors(['file_ebook' => "Ekstensi file (.{$extension}) tidak sesuai dengan format {$validated['format_file']}."])
                ->withInput();
        }

        $path = $uploadedFile->store('ebooks', 'public');
        $sizeMb = round($uploadedFile->getSize() / 1048576, 2);

        Ebook::query()->create([
            'id_buku' => (int) $validated['id_buku'],
            'file_ebook' => $path,
            'format_file' => $validated['format_file'],
            'ukuran_file' => max($sizeMb, 0.01),
        ]);

        return redirect()->route('ebooks.index')->with('success', 'File e-book berhasil diunggah.');
    }

    public function download(Ebook $ebook): StreamedResponse|RedirectResponse
    {
        if (! Storage::disk('public')->exists($ebook->file_ebook)) {
            return back()->withErrors(['file_ebook' => 'File e-book tidak ditemukan di penyimpanan.']);
        }

        $downloadName = str($ebook->book?->judul ?? 'ebook')->slug() . '.' . $ebook->format_file;

        return Storage::disk('public')->download($ebook->file_ebook, $downloadName);
    }

    public function destroy(Ebook $ebook): RedirectResponse
    {
        if ($ebook->file_ebook && Storage::disk('public')->exists($ebook->file_ebook)) {
            Storage::disk('public')->delete($ebook->file_ebook);
        }

        $ebook->delete();

        return redirect()->route('ebooks.index')->with('success', 'Data e-book berhasil dihapus.');
    }
}
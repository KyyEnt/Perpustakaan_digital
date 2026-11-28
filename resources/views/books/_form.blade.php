@php
    $selectedAuthors = old('author_ids', isset($book) ? $book->authors->pluck('id')->all() : []);
    $selectedCategories = old('category_ids', isset($book) ? $book->categories->pluck('id')->all() : []);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <x-input-label for="judul" value="Judul Buku" />
        <x-text-input id="judul" name="judul" type="text" class="mt-1 block w-full"
                      :value="old('judul', $book->judul ?? '')" required />
        <x-input-error :messages="$errors->get('judul')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="isbn" value="ISBN" />
        <x-text-input id="isbn" name="isbn" type="text" class="mt-1 block w-full"
                      :value="old('isbn', $book->isbn ?? '')" required />
        <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="publisher_id" value="Penerbit" />
        <select id="publisher_id" name="publisher_id" required
                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">-- Pilih Penerbit --</option>
            @foreach ($publishers as $publisher)
                <option value="{{ $publisher->id }}"
                    @selected(old('publisher_id', $book->publisher_id ?? '') == $publisher->id)>
                    {{ $publisher->nama_penerbit }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('publisher_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="tahun_terbit" value="Tahun Terbit" />
        <x-text-input id="tahun_terbit" name="tahun_terbit" type="number" min="1901" max="{{ date('Y') }}"
                      class="mt-1 block w-full" :value="old('tahun_terbit', $book->tahun_terbit ?? date('Y'))" required />
        <x-input-error :messages="$errors->get('tahun_terbit')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="edisi" value="Edisi (Opsional)" />
        <x-text-input id="edisi" name="edisi" type="text" class="mt-1 block w-full"
                      :value="old('edisi', $book->edisi ?? '')" />
        <x-input-error :messages="$errors->get('edisi')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="jumlah_halaman" value="Jumlah Halaman" />
        <x-text-input id="jumlah_halaman" name="jumlah_halaman" type="number" min="1"
                      class="mt-1 block w-full" :value="old('jumlah_halaman', $book->jumlah_halaman ?? '')" required />
        <x-input-error :messages="$errors->get('jumlah_halaman')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="bahasa" value="Bahasa" />
        <x-text-input id="bahasa" name="bahasa" type="text" class="mt-1 block w-full"
                      :value="old('bahasa', $book->bahasa ?? 'Indonesia')" />
        <x-input-error :messages="$errors->get('bahasa')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="total_stok" value="Total Stok" />
        <x-text-input id="total_stok" name="total_stok" type="number" min="0"
                      class="mt-1 block w-full" :value="old('total_stok', $book->total_stok ?? 0)" required />
        <x-input-error :messages="$errors->get('total_stok')" class="mt-2" />
    </div>

    @isset($book)
        <div>
            <x-input-label for="stok_tersedia" value="Stok Tersedia" />
            <x-text-input id="stok_tersedia" name="stok_tersedia" type="number" min="0"
                          class="mt-1 block w-full" :value="old('stok_tersedia', $book->stok_tersedia)" required />
            <x-input-error :messages="$errors->get('stok_tersedia')" class="mt-2" />
        </div>
    @endisset

    <div>
        <x-input-label for="cover_image" :value="isset($book) ? 'Ganti Cover Buku (Opsional)' : 'Cover Buku'" />
        <input id="cover_image" name="cover_image" type="file" accept="image/*"
               {{ isset($book) ? '' : 'required' }}
               class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
        <x-input-error :messages="$errors->get('cover_image')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="author_ids" value="Penulis (Pilih satu atau lebih)" />
        <select id="author_ids" name="author_ids[]" multiple required size="4"
                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" @selected(in_array($author->id, $selectedAuthors))>
                    {{ $author->nama_penulis }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('author_ids')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="category_ids" value="Kategori (Pilih satu atau lebih)" />
        <select id="category_ids" name="category_ids[]" multiple required size="4"
                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(in_array($category->id, $selectedCategories))>
                    {{ $category->nama_kategori }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('category_ids')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="sinopsis" value="Sinopsis" />
        <textarea id="sinopsis" name="sinopsis" rows="4"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('sinopsis', $book->sinopsis ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('sinopsis')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <a href="{{ route('books.index') }}"
       class="inline-flex items-center px-4 py-2 bg-gray-100 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase hover:bg-gray-200">
        Batal
    </a>
    <x-primary-button>
        {{ isset($book) ? 'Simpan Perubahan' : 'Simpan Buku' }}
    </x-primary-button>
</div>
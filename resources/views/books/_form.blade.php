@php
    $selectedAuthors = collect(old('author_ids', isset($book) ? $book->authors->pluck('id')->all() : []))
        ->map(fn ($id) => (string) $id)
        ->values();
    $selectedCategories = collect(old('category_ids', isset($book) ? $book->categories->pluck('id')->all() : []))
        ->map(fn ($id) => (string) $id)
        ->values();

    $authorsList = $authors->map(fn ($a) => [
        'id' => (string) $a->id,
        'name' => (string) $a->nama_penulis,
    ])->values();

    $categoriesList = $categories->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => (string) $c->nama_kategori,
    ])->values();
@endphp

<div class="space-y-6">
    <!-- Informasi Utama & Metadata Buku -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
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
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">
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

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <x-input-label for="tahun_terbit" value="Tahun Terbit" />
                <x-text-input id="tahun_terbit" name="tahun_terbit" type="number" min="1901" max="{{ date('Y') }}"
                              class="mt-1 block w-full text-sm" :value="old('tahun_terbit', $book->tahun_terbit ?? date('Y'))" required />
                <x-input-error :messages="$errors->get('tahun_terbit')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="edisi" value="Edisi (Opsional)" />
                <x-text-input id="edisi" name="edisi" type="text" class="mt-1 block w-full text-sm"
                              :value="old('edisi', $book->edisi ?? '')" />
                <x-input-error :messages="$errors->get('edisi')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="jumlah_halaman" value="Halaman" />
                <x-text-input id="jumlah_halaman" name="jumlah_halaman" type="number" min="1"
                              class="mt-1 block w-full text-sm" :value="old('jumlah_halaman', $book->jumlah_halaman ?? '')" required />
                <x-input-error :messages="$errors->get('jumlah_halaman')" class="mt-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 {{ isset($book) ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-3">
            <div>
                <x-input-label for="bahasa" value="Bahasa" />
                <x-text-input id="bahasa" name="bahasa" type="text" class="mt-1 block w-full text-sm"
                              :value="old('bahasa', $book->bahasa ?? 'Indonesia')" />
                <x-input-error :messages="$errors->get('bahasa')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="total_stok" value="Total Stok" />
                <x-text-input id="total_stok" name="total_stok" type="number" min="0"
                              class="mt-1 block w-full text-sm" :value="old('total_stok', $book->total_stok ?? 0)" required />
                <x-input-error :messages="$errors->get('total_stok')" class="mt-2" />
            </div>

            @isset($book)
                <div>
                    <x-input-label for="stok_tersedia" value="Stok Tersedia" />
                    <x-text-input id="stok_tersedia" name="stok_tersedia" type="number" min="0"
                                  class="mt-1 block w-full text-sm" :value="old('stok_tersedia', $book->stok_tersedia)" required />
                    <x-input-error :messages="$errors->get('stok_tersedia')" class="mt-2" />
                </div>
            @endisset
        </div>

        <div>
            <x-input-label for="cover_image" :value="isset($book) ? 'Ganti Cover Buku (Opsional)' : 'Cover Buku'" />
            <div class="mt-1 flex items-center gap-3">
                @if (isset($book) && $book->cover_image)
                    <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->judul }}"
                         class="h-12 w-9 shrink-0 rounded border border-slate-200 object-cover">
                @endif
                <input id="cover_image" name="cover_image" type="file" accept="image/*"
                       {{ isset($book) ? '' : 'required' }}
                       class="block w-full text-xs sm:text-sm text-gray-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer" />
            </div>
            <x-input-error :messages="$errors->get('cover_image')" class="mt-2" />
        </div>
    </div>

    <!-- Pemilih Penulis & Kategori Interaktif -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- Penulis -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3"
             x-data="{
                 items: @js($authorsList),
                 selected: @js($selectedAuthors),
                 search: '',
                 get filtered() {
                     const q = this.search.trim().toLowerCase();
                     if (!q) return this.items;
                     return this.items.filter((i) => i.name.toLowerCase().includes(q));
                 },
                 toggle(id) {
                     if (this.selected.includes(id)) {
                         this.selected = this.selected.filter((x) => x !== id);
                     } else {
                         this.selected.push(id);
                     }
                 }
             }">
            <div class="flex items-center justify-between gap-2">
                <x-input-label value="Penulis (Bisa pilih lebih dari satu)" />
                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 border border-indigo-200/70"
                      x-text="`${selected.length} dipilih`"></span>
            </div>

            <template x-for="id in selected" :key="'author-' + id">
                <input type="hidden" name="author_ids[]" :value="id">
            </template>

            <input type="text"
                   x-model="search"
                   placeholder="Cari nama penulis..."
                   class="w-full rounded-lg border-gray-300 bg-white text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">

            <div class="max-h-36 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 flex flex-wrap gap-1.5">
                <template x-for="author in filtered" :key="author.id">
                    <button type="button"
                            @click="toggle(author.id)"
                            :class="selected.includes(author.id)
                                ? 'bg-indigo-600 text-white border-indigo-600'
                                : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50'"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition cursor-pointer">
                        <span x-text="author.name"></span>
                        <span x-show="selected.includes(author.id)" class="font-bold">✓</span>
                    </button>
                </template>
                <p x-show="filtered.length === 0" class="w-full py-4 text-center text-xs text-slate-400">
                    Penulis tidak ditemukan.
                </p>
            </div>
            <x-input-error :messages="$errors->get('author_ids')" class="mt-1" />
        </div>

        <!-- Kategori -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3"
             x-data="{
                 items: @js($categoriesList),
                 selected: @js($selectedCategories),
                 search: '',
                 get filtered() {
                     const q = this.search.trim().toLowerCase();
                     if (!q) return this.items;
                     return this.items.filter((i) => i.name.toLowerCase().includes(q));
                 },
                 toggle(id) {
                     if (this.selected.includes(id)) {
                         this.selected = this.selected.filter((x) => x !== id);
                     } else {
                         this.selected.push(id);
                     }
                 }
             }">
            <div class="flex items-center justify-between gap-2">
                <x-input-label value="Kategori (Bisa pilih lebih dari satu)" />
                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 border border-indigo-200/70"
                      x-text="`${selected.length} dipilih`"></span>
            </div>

            <template x-for="id in selected" :key="'cat-' + id">
                <input type="hidden" name="category_ids[]" :value="id">
            </template>

            <input type="text"
                   x-model="search"
                   placeholder="Cari nama kategori..."
                   class="w-full rounded-lg border-gray-300 bg-white text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">

            <div class="max-h-36 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 flex flex-wrap gap-1.5">
                <template x-for="category in filtered" :key="category.id">
                    <button type="button"
                            @click="toggle(category.id)"
                            :class="selected.includes(category.id)
                                ? 'bg-indigo-600 text-white border-indigo-600'
                                : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50'"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition cursor-pointer">
                        <span x-text="category.name"></span>
                        <span x-show="selected.includes(category.id)" class="font-bold">✓</span>
                    </button>
                </template>
                <p x-show="filtered.length === 0" class="w-full py-4 text-center text-xs text-slate-400">
                    Kategori tidak ditemukan.
                </p>
            </div>
            <x-input-error :messages="$errors->get('category_ids')" class="mt-1" />
        </div>
    </div>

    <!-- Sinopsis -->
    <div>
        <x-input-label for="sinopsis" value="Sinopsis" />
        <textarea id="sinopsis" name="sinopsis" rows="4"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">{{ old('sinopsis', $book->sinopsis ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('sinopsis')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <a href="{{ route('books.index') }}"
       class="inline-flex items-center px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase hover:bg-gray-200 transition">
        Batal
    </a>
    <x-primary-button>
        {{ isset($book) ? 'Simpan Perubahan' : 'Simpan Buku' }}
    </x-primary-button>
</div>
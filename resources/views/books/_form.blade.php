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

<style>
    .book-form-glass {
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1.5px solid rgba(115, 115, 115, 0.45);
        box-shadow:
            0 12px 28px -14px rgba(15, 23, 42, 0.16),
            inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
    }

    .book-form-input {
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1.5px solid rgba(82, 82, 82, 0.45);
        color: #0a0a0a;
    }

    .book-form-input:focus {
        background: rgba(255, 255, 255, 1);
        border-color: #0a0a0a;
        --tw-ring-color: rgba(10, 10, 10, 0.18);
    }

    .book-form-dropzone {
        background: rgba(255, 255, 255, 0.65);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 2px dashed rgba(64, 64, 64, 0.55);
    }

    .book-form-dropzone:hover {
        background: rgba(255, 255, 255, 0.92);
        border-color: #0a0a0a;
    }
</style>

<div class="space-y-5">

    <!-- ========================================= -->
    <!-- BARIS 1: INFORMASI UTAMA & COVER BUKU -->
    <!-- ========================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KIRI (8 Kolom): Informasi Utama Buku -->
        <div class="lg:col-span-8 book-form-glass rounded-2xl p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-3 border-b border-neutral-300/90 pb-4">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-neutral-950 text-white shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 6.5c-2.2-1.4-5.1-1.7-8-1v13c2.9-.7 5.8-.4 8 1m0-13c2.2-1.4 5.1-1.7 8-1v13c-2.9-.7-5.8-.4-8 1m0-13v13"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-neutral-950">Informasi Utama Buku</h3>
                    <p class="text-xs text-neutral-600">Masukkan identitas dasar dan metadata buku. Tanda <span class="font-bold text-rose-600">*</span> menandakan wajib diisi.</p>
                </div>
            </div>

            <!-- JUDUL -->
            <div>
                <label for="judul" class="block text-xs font-semibold text-neutral-900">
                    Judul Buku <span class="text-rose-600 font-bold">*</span>
                </label>
                <x-text-input
                    id="judul"
                    name="judul"
                    type="text"
                    class="book-form-input mt-1.5 block w-full rounded-xl text-sm placeholder:text-neutral-400"
                    :value="old('judul', $book->judul ?? '')"
                    placeholder="Masukkan judul buku..."
                    required
                />
                <x-input-error :messages="$errors->get('judul')" class="mt-1" />
            </div>

            <!-- ISBN (OPSIONAL) & PENERBIT -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="isbn" class="block text-xs font-semibold text-neutral-900">
                        ISBN (Opsional, angka & tanda hubung)
                    </label>
                    <x-text-input
                        id="isbn"
                        name="isbn"
                        type="text"
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm font-mono placeholder:font-sans placeholder:text-neutral-400"
                        :value="old('isbn', $book->isbn ?? '')"
                        placeholder="Opsional, contoh: 978-602-..."
                        maxlength="20"
                        oninput="this.value = this.value.replace(/[^0-9-]/g, '')"
                    />
                    <x-input-error :messages="$errors->get('isbn')" class="mt-1" />
                </div>

                <div>
                    <label for="publisher_id" class="block text-xs font-semibold text-neutral-900">
                        Penerbit <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <select
                        id="publisher_id"
                        name="publisher_id"
                        required
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm font-medium focus:outline-none transition cursor-pointer"
                    >
                        <option value="">-- Pilih Penerbit --</option>
                        @foreach ($publishers as $publisher)
                            <option value="{{ $publisher->id }}" @selected(old('publisher_id', $book->publisher_id ?? '') == $publisher->id)>
                                {{ $publisher->nama_penerbit }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('publisher_id')" class="mt-1" />
                </div>
            </div>

            <!-- TAHUN, EDISI, HALAMAN, BAHASA -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <label for="tahun_terbit" class="block text-xs font-semibold text-neutral-900">
                        Tahun <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <x-text-input
                        id="tahun_terbit"
                        name="tahun_terbit"
                        type="number"
                        min="1901"
                        max="{{ date('Y') }}"
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm font-mono"
                        :value="old('tahun_terbit', $book->tahun_terbit ?? date('Y'))"
                        required
                    />
                    <x-input-error :messages="$errors->get('tahun_terbit')" class="mt-1" />
                </div>

                <div>
                    <label for="edisi" class="block text-xs font-semibold text-neutral-900">
                        Edisi
                    </label>
                    <x-text-input
                        id="edisi"
                        name="edisi"
                        type="text"
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm placeholder:text-neutral-400"
                        :value="old('edisi', $book->edisi ?? '')"
                        placeholder="Opsional"
                    />
                    <x-input-error :messages="$errors->get('edisi')" class="mt-1" />
                </div>

                <div>
                    <label for="jumlah_halaman" class="block text-xs font-semibold text-neutral-900">
                        Halaman <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <x-text-input
                        id="jumlah_halaman"
                        name="jumlah_halaman"
                        type="number"
                        min="1"
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm font-mono placeholder:font-sans placeholder:text-neutral-400"
                        :value="old('jumlah_halaman', $book->jumlah_halaman ?? '')"
                        placeholder="Jumlah"
                        required
                    />
                    <x-input-error :messages="$errors->get('jumlah_halaman')" class="mt-1" />
                </div>

                <div>
                    <label for="bahasa" class="block text-xs font-semibold text-neutral-900">
                        Bahasa
                    </label>
                    <x-text-input
                        id="bahasa"
                        name="bahasa"
                        type="text"
                        class="book-form-input mt-1.5 block w-full rounded-xl text-sm placeholder:text-neutral-400"
                        :value="old('bahasa', $book->bahasa ?? 'Indonesia')"
                        placeholder="Bahasa"
                    />
                    <x-input-error :messages="$errors->get('bahasa')" class="mt-1" />
                </div>
            </div>
        </div>

        <!-- KANAN (4 Kolom): Upload Cover Buku (Opsional) -->
        <aside
            class="lg:col-span-4 book-form-glass rounded-2xl p-5 sm:p-6"
            x-data="{
                preview: @js(isset($book) && $book->cover_image ? asset('storage/' . $book->cover_image) : null),
                fileName: '',
                updatePreview(event) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    if (this.preview && this.preview.startsWith('blob:')) {
                        URL.revokeObjectURL(this.preview);
                    }
                    this.fileName = file.name;
                    this.preview = URL.createObjectURL(file);
                }
            }"
        >
            <div class="flex items-center justify-between gap-2 mb-4">
                <h3 class="text-sm font-semibold text-neutral-950">Cover Buku</h3>
                <span class="rounded-full bg-neutral-950 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white">
                    Opsional
                </span>
            </div>

            <label
                for="cover_image"
                class="book-form-dropzone group relative flex min-h-[235px] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl text-center transition"
            >
                <template x-if="preview">
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-white/80 backdrop-blur-sm p-2">
                        <img :src="preview" alt="Cover" class="max-h-[185px] max-w-full rounded-xl object-contain border border-neutral-300 shadow-sm">
                        <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-neutral-950 px-3 py-1 text-xs font-semibold text-white shadow-xs group-hover:bg-neutral-800 transition">
                            Ganti Cover
                        </span>
                    </div>
                </template>

                <div x-show="!preview" class="flex flex-col items-center px-4 py-6">
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white border border-neutral-300 text-neutral-900 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <rect x="4" y="3" width="16" height="18" rx="2" stroke-width="1.8"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 8h8M8 12h5m-5 5 2-2 2 2 2-3 2 3"/>
                        </svg>
                    </div>
                    <h4 class="text-xs font-semibold text-neutral-900">Upload Sampul Buku</h4>
                    <p class="mt-1 text-[11px] text-neutral-600">JPG, PNG, atau WEBP (Opsional)</p>
                    <span class="mt-3 inline-flex items-center rounded-full bg-neutral-950 px-3.5 py-1.5 text-[11px] font-semibold text-white group-hover:bg-neutral-800 transition">
                        Telusuri File
                    </span>
                </div>

                <input
                    id="cover_image"
                    name="cover_image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="updatePreview($event)"
                    class="sr-only"
                />
            </label>

            <p x-show="fileName" x-text="fileName" class="mt-2 truncate text-xs font-medium text-neutral-800 text-center"></p>
            <x-input-error :messages="$errors->get('cover_image')" class="mt-1" />
        </aside>

    </div>


    <!-- ========================================= -->
    <!-- BARIS 2: PENULIS, KATEGORI, DAN SINOPSIS -->
    <!-- ========================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        <!-- KOTAK 1: PENULIS -->
        <div
            class="book-form-glass rounded-2xl p-5 sm:p-6 space-y-4"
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
            }"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-neutral-950">
                        Penulis Buku <span class="text-rose-600 font-bold">*</span>
                    </h3>
                    <p class="text-[11px] text-neutral-600">Pilih satu atau beberapa penulis.</p>
                </div>
                <span class="rounded-full bg-neutral-950 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-white" x-text="`${selected.length} dipilih`"></span>
            </div>

            <template x-for="id in selected" :key="'author-' + id">
                <input type="hidden" name="author_ids[]" :value="id">
            </template>

            <input
                type="text"
                x-model="search"
                placeholder="Cari penulis..."
                class="book-form-input w-full rounded-full px-3.5 py-2 text-xs placeholder:text-neutral-400 focus:outline-none transition"
            >

            <div class="flex max-h-40 flex-wrap gap-1.5 overflow-y-auto rounded-2xl border border-neutral-300/90 bg-white/75 p-3">
                <template x-for="author in filtered" :key="author.id">
                    <button
                        type="button"
                        @click="toggle(author.id)"
                        :class="selected.includes(author.id)
                            ? 'bg-neutral-950 text-white border-neutral-950 shadow-2xs'
                            : 'bg-white text-neutral-800 border-neutral-300 hover:border-neutral-900 hover:bg-neutral-100'"
                        class="inline-flex items-center gap-1 rounded-full border px-3 py-1.5 text-[11px] font-medium transition cursor-pointer"
                    >
                        <span x-text="author.name"></span>
                        <span x-show="selected.includes(author.id)" class="font-bold">✓</span>
                    </button>
                </template>
                <p x-show="filtered.length === 0" class="w-full py-4 text-center text-xs text-neutral-500">Penulis tidak ditemukan.</p>
            </div>
            <x-input-error :messages="$errors->get('author_ids')" class="mt-1" />
        </div>

        <!-- KOTAK 2: KATEGORI -->
        <div
            class="book-form-glass rounded-2xl p-5 sm:p-6 space-y-4"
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
            }"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-neutral-950">
                        Kategori Buku <span class="text-rose-600 font-bold">*</span>
                    </h3>
                    <p class="text-[11px] text-neutral-600">Pilih kategori yang sesuai.</p>
                </div>
                <span class="rounded-full bg-neutral-950 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-white" x-text="`${selected.length} dipilih`"></span>
            </div>

            <template x-for="id in selected" :key="'cat-' + id">
                <input type="hidden" name="category_ids[]" :value="id">
            </template>

            <input
                type="text"
                x-model="search"
                placeholder="Cari kategori..."
                class="book-form-input w-full rounded-full px-3.5 py-2 text-xs placeholder:text-neutral-400 focus:outline-none transition"
            >

            <div class="flex max-h-40 flex-wrap gap-1.5 overflow-y-auto rounded-2xl border border-neutral-300/90 bg-white/75 p-3">
                <template x-for="category in filtered" :key="category.id">
                    <button
                        type="button"
                        @click="toggle(category.id)"
                        :class="selected.includes(category.id)
                            ? 'bg-neutral-950 text-white border-neutral-950 shadow-2xs'
                            : 'bg-white text-neutral-800 border-neutral-300 hover:border-neutral-900 hover:bg-neutral-100'"
                        class="inline-flex items-center gap-1 rounded-full border px-3 py-1.5 text-[11px] font-medium transition cursor-pointer"
                    >
                        <span x-text="category.name"></span>
                        <span x-show="selected.includes(category.id)" class="font-bold">✓</span>
                    </button>
                </template>
                <p x-show="filtered.length === 0" class="w-full py-4 text-center text-xs text-neutral-500">Kategori tidak ditemukan.</p>
            </div>
            <x-input-error :messages="$errors->get('category_ids')" class="mt-1" />
        </div>

        <!-- KOTAK 3: SINOPSIS -->
        <div class="book-form-glass rounded-2xl p-5 sm:p-6 space-y-4 flex flex-col justify-between">
            <div>
                <label for="sinopsis" class="block text-sm font-semibold text-neutral-950">Sinopsis Buku</label>
                <p class="text-[11px] text-neutral-600 mt-0.5">Ringkasan atau gambaran isi buku (Opsional).</p>
            </div>

            <textarea
                id="sinopsis"
                name="sinopsis"
                rows="5"
                placeholder="Tuliskan sinopsis buku di sini..."
                class="book-form-input block w-full rounded-2xl p-3 text-xs placeholder:text-neutral-400 focus:outline-none transition"
            >{{ old('sinopsis', $book->sinopsis ?? '') }}</textarea>

            <x-input-error :messages="$errors->get('sinopsis')" class="mt-1" />
        </div>

    </div>


    <!-- ========================================= -->
    <!-- TOMBOL AKSI AKHIR -->
    <!-- ========================================= -->
    <div class="book-form-glass rounded-2xl px-5 py-4 flex flex-col-reverse sm:flex-row items-center justify-end gap-3">
        <a
            href="{{ route('books.index') }}"
            class="inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-neutral-400 bg-white px-5 py-2.5 text-xs font-semibold text-neutral-800 transition hover:bg-neutral-100 hover:text-neutral-950"
        >
            Batal
        </a>

        <button
            type="submit"
            class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-neutral-950 px-6 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 active:scale-[0.99] cursor-pointer"
        >
            {{ isset($book) ? 'Simpan Perubahan' : 'Simpan Identitas Buku' }}
        </button>
    </div>

</div>
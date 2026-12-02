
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

<div class="space-y-8">

    <!-- ========================================= -->
    <!-- IDENTITAS BUKU + COVER -->
    <!-- ========================================= -->

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_280px] gap-6 lg:gap-8 items-start">

        <!-- KOLOM KIRI: INFORMASI BUKU -->
        <div class="min-w-0 space-y-6">

            <div class="flex items-center gap-3 border-b border-slate-200 pb-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 6.5c-2.2-1.4-5.1-1.7-8-1v13c2.9-.7 5.8-.4 8 1m0-13c2.2-1.4 5.1-1.7 8-1v13c-2.9-.7-5.8-.4-8 1m0-13v13"/>
                    </svg>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-800">
                        Informasi Buku
                    </h3>
                    <p class="text-xs text-slate-500">
                        Lengkapi identitas dan metadata buku.
                    </p>
                </div>
            </div>

            <div class="space-y-5">

                <!-- JUDUL -->
                <div>
                    <x-input-label for="judul" value="Judul Buku" />

                    <x-text-input
                        id="judul"
                        name="judul"
                        type="text"
                        class="mt-1.5 block w-full rounded-xl"
                        :value="old('judul', $book->judul ?? '')"
                        placeholder="Masukkan judul buku..."
                        required
                    />

                    <x-input-error :messages="$errors->get('judul')" class="mt-2" />
                </div>

                <!-- ISBN DAN PENERBIT -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div>
                        <x-input-label for="isbn" value="ISBN" />

                        <x-text-input
                            id="isbn"
                            name="isbn"
                            type="text"
                            class="mt-1.5 block w-full rounded-xl"
                            :value="old('isbn', $book->isbn ?? '')"
                            placeholder="Contoh: 978-..."
                            required
                        />

                        <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="publisher_id" value="Penerbit" />

                        <select
                            id="publisher_id"
                            name="publisher_id"
                            required
                            class="mt-1.5 block w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">-- Pilih Penerbit --</option>

                            @foreach ($publishers as $publisher)
                                <option
                                    value="{{ $publisher->id }}"
                                    @selected(old('publisher_id', $book->publisher_id ?? '') == $publisher->id)
                                >
                                    {{ $publisher->nama_penerbit }}
                                </option>
                            @endforeach
                        </select>

                        <x-input-error :messages="$errors->get('publisher_id')" class="mt-2" />
                    </div>

                </div>

                <!-- TAHUN, EDISI, HALAMAN -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <div>
                        <x-input-label for="tahun_terbit" value="Tahun Terbit" />

                        <x-text-input
                            id="tahun_terbit"
                            name="tahun_terbit"
                            type="number"
                            min="1901"
                            max="{{ date('Y') }}"
                            class="mt-1.5 block w-full rounded-xl text-sm"
                            :value="old('tahun_terbit', $book->tahun_terbit ?? date('Y'))"
                            required
                        />

                        <x-input-error :messages="$errors->get('tahun_terbit')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="edisi" value="Edisi (Opsional)" />

                        <x-text-input
                            id="edisi"
                            name="edisi"
                            type="text"
                            class="mt-1.5 block w-full rounded-xl text-sm"
                            :value="old('edisi', $book->edisi ?? '')"
                            placeholder="Edisi"
                        />

                        <x-input-error :messages="$errors->get('edisi')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="jumlah_halaman" value="Jumlah Halaman" />

                        <x-text-input
                            id="jumlah_halaman"
                            name="jumlah_halaman"
                            type="number"
                            min="1"
                            class="mt-1.5 block w-full rounded-xl text-sm"
                            :value="old('jumlah_halaman', $book->jumlah_halaman ?? '')"
                            placeholder="Halaman"
                            required
                        />

                        <x-input-error :messages="$errors->get('jumlah_halaman')" class="mt-2" />
                    </div>

                </div>

                <!-- BAHASA -->
                <div>
                    <x-input-label for="bahasa" value="Bahasa" />

                    <x-text-input
                        id="bahasa"
                        name="bahasa"
                        type="text"
                        class="mt-1.5 block w-full rounded-xl"
                        :value="old('bahasa', $book->bahasa ?? 'Indonesia')"
                        placeholder="Bahasa buku..."
                    />

                    <x-input-error :messages="$errors->get('bahasa')" class="mt-2" />
                </div>

            </div>
        </div>


        <!-- ========================================= -->
        <!-- KOLOM KANAN: COVER BUKU -->
        <!-- ========================================= -->

        <aside
            class="w-full rounded-2xl border border-slate-200 bg-gradient-to-b from-slate-50 to-white p-4 shadow-sm"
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

            <!-- HEADER COVER -->
            <div class="mb-4">
                <div class="flex items-center justify-between gap-2">

                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Cover Buku
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Tampilan sampul buku.
                        </p>
                    </div>

                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-indigo-600">
                        {{ isset($book) ? 'Opsional' : 'Wajib' }}
                    </span>

                </div>
            </div>

            <!-- AREA UPLOAD -->
            <label
                for="cover_image"
                class="group relative flex min-h-[320px] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-white text-center transition duration-300 hover:border-indigo-400 hover:bg-indigo-50/40 focus-within:ring-2 focus-within:ring-indigo-500 focus-within:ring-offset-2"
            >

                <!-- PREVIEW COVER -->
                <template x-if="preview">

                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-slate-100 p-3">

                        <img
                            :src="preview"
                            alt="Pratinjau cover buku"
                            class="max-h-[265px] max-w-full rounded-lg object-contain shadow-lg"
                        >

                        <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-sm transition group-hover:bg-indigo-600 group-hover:text-white">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 5v14m-7-7h14"/>
                            </svg>

                            Ganti Cover

                        </span>

                    </div>

                </template>


                <!-- TAMPILAN KETIKA BELUM ADA COVER -->
                <div x-show="!preview" class="flex flex-col items-center px-5 py-8">

                    <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500 transition duration-300 group-hover:scale-110 group-hover:bg-indigo-100">

                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <rect x="4" y="3" width="16" height="18" rx="2" stroke-width="1.7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                  d="M8 8h8M8 12h5m-5 5 2-2 2 2 2-3 2 3"/>
                        </svg>

                    </div>

                    <h4 class="text-sm font-bold text-slate-700">
                        Upload Cover Buku
                    </h4>

                    <p class="mt-2 max-w-[190px] text-xs leading-relaxed text-slate-400">
                        Pilih gambar sampul buku dari perangkat Anda.
                    </p>

                    <span class="mt-5 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-indigo-200 transition duration-300 group-hover:-translate-y-0.5 group-hover:bg-indigo-700">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 16V4m0 0L8 8m4-4 4 4M4 16v4h16v-4"/>
                        </svg>

                        Telusuri File

                    </span>

                </div>


                <!-- INPUT FILE -->
                <input
                    id="cover_image"
                    name="cover_image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="updatePreview($event)"
                    {{ isset($book) ? '' : 'required' }}
                    class="sr-only"
                />

            </label>


            <!-- INFORMASI FILE -->
            <div class="mt-4 rounded-xl bg-slate-100/80 p-3">

                <div class="flex items-start gap-2">

                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 11v5m0-8h.01"/>
                    </svg>

                    <div>
                        <p class="text-xs font-semibold text-slate-700">
                            Format gambar
                        </p>

                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
                            Gunakan JPG, PNG, atau WEBP. Disarankan menggunakan gambar dengan orientasi potret.
                        </p>
                    </div>

                </div>

            </div>

            <!-- NAMA FILE -->
            <p
                x-show="fileName"
                x-text="fileName"
                class="mt-3 truncate text-xs font-medium text-indigo-600"
                aria-live="polite"
            ></p>

            <x-input-error :messages="$errors->get('cover_image')" class="mt-2" />

        </aside>

    </div>


    <!-- ========================================= -->
    <!-- PENULIS DAN KATEGORI -->
    <!-- ========================================= -->

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

        <!-- PENULIS -->
        <div
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4"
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
                    <h3 class="text-sm font-bold text-slate-800">
                        Penulis Buku
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        Pilih satu atau beberapa penulis.
                    </p>
                </div>

                <span
                    class="rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700"
                    x-text="`${selected.length} dipilih`"
                ></span>

            </div>

            <template x-for="id in selected" :key="'author-' + id">
                <input type="hidden" name="author_ids[]" :value="id">
            </template>

            <input
                type="text"
                x-model="search"
                placeholder="Cari nama penulis..."
                class="w-full rounded-xl border-slate-300 bg-slate-50 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >

            <div class="flex max-h-40 flex-wrap gap-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3">

                <template x-for="author in filtered" :key="author.id">

                    <button
                        type="button"
                        @click="toggle(author.id)"
                        :class="selected.includes(author.id)
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-2 text-xs font-semibold transition"
                    >

                        <span x-text="author.name"></span>

                        <span x-show="selected.includes(author.id)" class="font-bold">
                            ✓
                        </span>

                    </button>

                </template>

                <p
                    x-show="filtered.length === 0"
                    class="w-full py-4 text-center text-xs text-slate-400"
                >
                    Penulis tidak ditemukan.
                </p>

            </div>

            <x-input-error :messages="$errors->get('author_ids')" class="mt-1" />

        </div>


        <!-- KATEGORI -->
        <div
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4"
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
                    <h3 class="text-sm font-bold text-slate-800">
                        Kategori Buku
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        Pilih kategori yang sesuai.
                    </p>
                </div>

                <span
                    class="rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700"
                    x-text="`${selected.length} dipilih`"
                ></span>

            </div>

            <template x-for="id in selected" :key="'cat-' + id">
                <input type="hidden" name="category_ids[]" :value="id">
            </template>

            <input
                type="text"
                x-model="search"
                placeholder="Cari nama kategori..."
                class="w-full rounded-xl border-slate-300 bg-slate-50 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >

            <div class="flex max-h-40 flex-wrap gap-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3">

                <template x-for="category in filtered" :key="category.id">

                    <button
                        type="button"
                        @click="toggle(category.id)"
                        :class="selected.includes(category.id)
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-2 text-xs font-semibold transition"
                    >

                        <span x-text="category.name"></span>

                        <span x-show="selected.includes(category.id)" class="font-bold">
                            ✓
                        </span>

                    </button>

                </template>

                <p
                    x-show="filtered.length === 0"
                    class="w-full py-4 text-center text-xs text-slate-400"
                >
                    Kategori tidak ditemukan.
                </p>

            </div>

            <x-input-error :messages="$errors->get('category_ids')" class="mt-1" />

        </div>

    </div>


    <!-- ========================================= -->
    <!-- SINOPSIS -->
    <!-- ========================================= -->

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

        <div class="mb-3 flex items-center gap-3">

            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">

                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                </svg>

            </div>

            <div>
                <h3 class="text-sm font-bold text-slate-800">
                    Sinopsis Buku
                </h3>

                <p class="text-xs text-slate-500">
                    Tambahkan ringkasan atau gambaran isi buku.
                </p>
            </div>

        </div>

        <textarea
            id="sinopsis"
            name="sinopsis"
            rows="5"
            placeholder="Tuliskan sinopsis buku di sini..."
            class="block w-full rounded-xl border-slate-300 bg-slate-50 text-sm shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
        >{{ old('sinopsis', $book->sinopsis ?? '') }}</textarea>

        <x-input-error :messages="$errors->get('sinopsis')" class="mt-2" />

    </div>


    <!-- ========================================= -->
    <!-- TOMBOL AKSI -->
    <!-- ========================================= -->

    <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3 border-t border-slate-200 pt-6">

        <a
            href="{{ route('books.index') }}"
            class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-xs font-bold uppercase tracking-wide text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
        >
            Batal
        </a>

        <x-primary-button class="w-full sm:w-auto justify-center rounded-xl px-6 py-3">
            {{ isset($book) ? 'Simpan Perubahan' : 'Simpan Identitas Buku' }}
        </x-primary-button>

    </div>

</div>

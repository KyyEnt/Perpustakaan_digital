<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tambah Member Baru
            </h2>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a
                    href="{{ route('admin.users.index', ['tab' => 'member']) }}"
                    class="inline-flex items-center gap-2 rounded-full border border-neutral-400 bg-white px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-neutral-100 hover:text-neutral-950"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </x-slot>

    <style>
        .member-form-glass {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .member-form-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .member-form-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }
    </style>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <form method="POST" action="{{ route('admin.users.store-member') }}" autocomplete="off" class="space-y-5">
                @csrf

                <!-- Bagian 1: Identitas & Status Akun -->
                <div class="member-form-glass rounded-2xl p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-3 border-b border-neutral-300/90 pb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-neutral-950 text-white shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-neutral-950">Informasi Akun & Identitas Member</h3>
                            <p class="text-xs text-neutral-600">Masukkan data akun dan keanggotaan perpustakaan. Tanda <span class="font-bold text-rose-600">*</span> menandakan wajib diisi.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama" class="block text-xs font-semibold text-neutral-900">
                                Nama Lengkap <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <input
                                id="nama"
                                type="text"
                                name="nama"
                                value="{{ old('nama') }}"
                                placeholder="Masukkan nama lengkap member..."
                                autocomplete="off"
                                required
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            />
                            @error('nama')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-neutral-900">
                                Email <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="contoh@email.com"
                                autocomplete="off"
                                required
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            />
                            @error('email')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="no_kartu_member" class="block text-xs font-semibold text-neutral-900">
                                Nomor Kartu Member (Otomatis)
                            </label>
                            <input
                                id="no_kartu_member"
                                type="text"
                                name="no_kartu_member"
                                value="{{ $suggestedCardNumber ?? '' }}"
                                readonly
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm font-mono bg-neutral-100/90 text-neutral-700 cursor-not-allowed focus:outline-none"
                            />
                            <p class="mt-1 text-[11px] text-neutral-600">Dibuat otomatis oleh sistem.</p>
                            @error('no_kartu_member')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold text-neutral-900">
                                Status Akun <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <select
                                id="status"
                                name="status"
                                required
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm font-medium focus:outline-none transition cursor-pointer"
                            >
                                <option value="active" @selected(old('status', 'active') === 'active')>Aktif (active)</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif (inactive)</option>
                            </select>
                            @error('status')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Profil Keanggotaan & Kontak -->
                <div class="member-form-glass rounded-2xl p-5 sm:p-6 space-y-5">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-950">Profil & Ketentuan Peminjaman</h3>
                        <p class="text-xs text-neutral-600">Lengkapi detail kontak, alamat, dan batas pinjam buku member.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="jenis_kelamin" class="block text-xs font-semibold text-neutral-900">
                                Jenis Kelamin
                            </label>
                            <select
                                id="jenis_kelamin"
                                name="jenis_kelamin"
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm font-medium focus:outline-none transition cursor-pointer"
                            >
                                <option value="">-- Pilih --</option>
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki (L)</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan (P)</option>
                            </select>
                            @error('jenis_kelamin')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="limit_pinjam_buku" class="block text-xs font-semibold text-neutral-900">
                                Limit Pinjam Buku
                            </label>
                            <input
                                id="limit_pinjam_buku"
                                type="number"
                                name="limit_pinjam_buku"
                                min="1"
                                max="50"
                                value="{{ old('limit_pinjam_buku', 3) }}"
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm font-mono focus:outline-none transition"
                            />
                            @error('limit_pinjam_buku')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telp" class="block text-xs font-semibold text-neutral-900">
                                No. Telepon
                            </label>
                            <input
                                id="no_telp"
                                type="text"
                                name="no_telp"
                                value="{{ old('no_telp') }}"
                                placeholder="08xxxxxxxxxx"
                                autocomplete="off"
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm font-mono placeholder:font-sans placeholder:text-neutral-400 focus:outline-none transition"
                            />
                            @error('no_telp')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold text-neutral-900">
                            Alamat
                        </label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="2"
                            placeholder="Tuliskan alamat lengkap member..."
                            autocomplete="off"
                            class="member-form-input mt-1.5 w-full rounded-xl p-3 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                        >{{ old('alamat') }}</textarea>
                        @error('alamat')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Bagian 3: Keamanan Akun -->
                <div class="member-form-glass rounded-2xl p-5 sm:p-6 space-y-5">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-950">Keamanan Akun</h3>
                        <p class="text-xs text-neutral-600">Tetapkan password awal untuk login akun member.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-neutral-900">
                                Password <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                required
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            />
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-neutral-900">
                                Konfirmasi Password <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                required
                                class="member-form-input mt-1.5 w-full rounded-xl text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            />
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi Akhir -->
                <div class="member-form-glass rounded-2xl px-5 py-4 flex flex-col-reverse sm:flex-row items-center justify-end gap-3">
                    <a
                        href="{{ route('admin.users.index', ['tab' => 'member']) }}"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-neutral-400 bg-white px-5 py-2.5 text-xs font-semibold text-neutral-800 transition hover:bg-neutral-100 hover:text-neutral-950"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-neutral-950 px-6 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 active:scale-[0.99] cursor-pointer"
                    >
                        Simpan Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
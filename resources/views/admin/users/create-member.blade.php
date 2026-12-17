<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tambah Member Baru
        </h2>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-xs rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

                <form method="POST" action="{{ route('admin.users.store-member') }}" class="p-6 space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Lengkap <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="nama"
                                type="text"
                                name="nama"
                                value="{{ old('nama') }}"
                                required
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                            @error('nama')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Email <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                            @error('email')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="no_kartu_member" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nomor Kartu Member
                            </label>
                            <input
                                id="no_kartu_member"
                                type="text"
                                name="no_kartu_member"
                                value="{{ old('no_kartu_member', $suggestedCardNumber ?? '') }}"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm font-mono"
                            />
                            @error('no_kartu_member')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Status Akun <span class="text-rose-600">*</span>
                            </label>
                            <select
                                id="status"
                                name="status"
                                required
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            >
                                <option value="active" @selected(old('status', 'active') === 'active')>Aktif (active)</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif (inactive)</option>
                            </select>
                            @error('status')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="jenis_kelamin" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Jenis Kelamin
                            </label>
                            <select
                                id="jenis_kelamin"
                                name="jenis_kelamin"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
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
                            <label for="limit_pinjam_buku" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Limit Pinjam Buku
                            </label>
                            <input
                                id="limit_pinjam_buku"
                                type="number"
                                name="limit_pinjam_buku"
                                min="1"
                                max="50"
                                value="{{ old('limit_pinjam_buku', 3) }}"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                            @error('limit_pinjam_buku')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telp" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                No. Telepon
                            </label>
                            <input
                                id="no_telp"
                                type="text"
                                name="no_telp"
                                value="{{ old('no_telp') }}"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                            @error('no_telp')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Alamat
                        </label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="2"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        >{{ old('alamat') }}</textarea>
                        @error('alamat')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Password <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Konfirmasi Password <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                        <a
                            href="{{ route('admin.users.index', ['tab' => 'member']) }}"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition cursor-pointer"
                        >
                            Simpan Member
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
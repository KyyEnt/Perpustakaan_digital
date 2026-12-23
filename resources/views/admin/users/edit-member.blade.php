<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Edit Akun Member
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.users.index', ['tab' => 'member']) }}"
           class="inline-flex items-center gap-2 rounded-full bg-white border border-neutral-400 px-4 py-2 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 active:scale-[0.99] transition">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali</span>
        </a>
    </x-slot>

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .master-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .master-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .master-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }
    </style>

    <div class="py-7 sm:py-9">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div data-flash-alert="1" class="master-glass-card p-4 rounded-2xl border-rose-500/50 text-rose-900 text-xs sm:text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="master-glass-card rounded-2xl p-6 sm:p-7 text-neutral-950 space-y-6">
                <div class="pb-4 border-b border-neutral-300/80">
                    <h3 class="text-base font-bold text-neutral-950">Informasi Akun Member</h3>
                    <p class="text-xs text-neutral-500 mt-0.5">
                        Perbarui data akun, keanggotaan, dan batas peminjaman member. Tanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                    </p>
                </div>

                <form id="form-edit-member" method="POST" action="{{ route('admin.users.update', $user) }}" autocomplete="off" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="is_member" value="1">

                    <div>
                        <label for="nama" class="block text-xs font-semibold text-neutral-800">
                            Nama Lengkap <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <x-text-input id="nama" name="nama" type="text"
                                      :value="old('nama', $user->nama)" placeholder="Masukkan nama lengkap member"
                                      class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                        @error('nama')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-neutral-800">
                            Email <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <x-text-input id="email" name="email" type="email"
                                      :value="old('email', $user->email)" placeholder="contoh@perpustakaan.id"
                                      class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="no_kartu_member" class="block text-xs font-semibold text-neutral-800">
                                Nomor Kartu Member (Otomatis)
                            </label>
                            <input id="no_kartu_member" name="no_kartu_member" type="text"
                                   value="{{ old('no_kartu_member', $suggestedCardNumber ?? $user->member?->no_kartu_member) }}" readonly
                                   class="mt-1.5 block w-full rounded-xl border border-neutral-300/90 bg-white/75 py-2.5 px-3.5 text-sm font-mono font-semibold text-neutral-700 cursor-not-allowed focus:outline-none" />
                            <p class="mt-1 text-[11px] text-neutral-500">
                                Format <span class="font-mono">MBR-YYYY-001</span>, otomatis reset ke <span class="font-mono">001</span> tiap ganti tahun.
                            </p>
                            @error('no_kartu_member')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold text-neutral-800">
                                Status Akun <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <select id="status" name="status" required
                                    class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm font-medium text-neutral-950 focus:outline-none cursor-pointer">
                                <option value="active" @selected(old('status', $user->status ?? 'active') === 'active')>Aktif</option>
                                <option value="inactive" @selected(old('status', $user->status ?? 'active') === 'inactive')>Nonaktif</option>
                            </select>
                            @error('status')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                       <div>
                            <label for="jenis_kelamin" class="block text-xs font-semibold text-neutral-800">
                                Jenis Kelamin <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <select id="jenis_kelamin" name="jenis_kelamin" required
                                    class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm font-medium text-neutral-950 focus:outline-none cursor-pointer">
                                <option value="">-- Pilih --</option>
                                <option value="L" @selected(old('jenis_kelamin', $user->member?->jenis_kelamin) === 'L')>Laki-laki (L)</option>
                                <option value="P" @selected(old('jenis_kelamin', $user->member?->jenis_kelamin) === 'P')>Perempuan (P)</option>
                            </select>
                            @error('jenis_kelamin')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="limit_pinjam_buku" class="block text-xs font-semibold text-neutral-800">
                                Limit Pinjam Buku <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <input id="limit_pinjam_buku" name="limit_pinjam_buku" type="number" min="1" max="50"
                                   value="{{ old('limit_pinjam_buku', $user->member?->limit_pinjam_buku ?? 3) }}" required
                                   class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm font-mono focus:outline-none" />
                            @error('limit_pinjam_buku')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telp" class="block text-xs font-semibold text-neutral-800">
                                No. Telepon
                            </label>
                            <input id="no_telp" name="no_telp" type="text"
                                   value="{{ old('no_telp', $user->member?->no_telp) }}" placeholder="08xxxxxxxxxx"
                                   class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm font-mono placeholder:font-sans placeholder:text-neutral-400 focus:outline-none" />
                            @error('no_telp')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold text-neutral-800">
                            Alamat
                        </label>
                        <textarea id="alamat" name="alamat" rows="2" placeholder="Tuliskan alamat lengkap member"
                                  class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none">{{ old('alamat', $user->member?->alamat) }}</textarea>
                        @error('alamat')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-neutral-800">
                                Password Baru (Opsional)
                            </label>
                            <x-text-input id="password" name="password" type="password"
                                          placeholder="Kosongkan jika tidak diganti"
                                          class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" />
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-neutral-800">
                                Konfirmasi Password Baru
                            </label>
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                                          placeholder="Ulangi password baru"
                                          class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-300/80 flex justify-end gap-2.5">
                        <a href="{{ route('admin.users.index', ['tab' => 'member']) }}"
                           class="px-4 py-2.5 rounded-full bg-white border border-neutral-400 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 transition">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__editMemberPageInitialized) return;
            window.__editMemberPageInitialized = true;

            function cleanupBeforeCache() {
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());
                if (typeof Swal !== 'undefined' && Swal.isVisible()) Swal.close();
            }

            function initEditMemberPage() {
                const form = document.getElementById('form-edit-member');
                if (!form || form.dataset.bound) return;
                form.dataset.bound = '1';

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (typeof Swal === 'undefined') {
                        if (confirm('Simpan perubahan data member ini?')) form.submit();
                        return;
                    }

                    Swal.fire({
                        title: 'Simpan perubahan member?',
                        text: 'Pastikan data nama, email, dan status akun sudah benar.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0a0a0a',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Simpan',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) form.submit();
                    });
                });
            }

            document.addEventListener('turbo:load', initEditMemberPage);
            document.addEventListener('DOMContentLoaded', initEditMemberPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>
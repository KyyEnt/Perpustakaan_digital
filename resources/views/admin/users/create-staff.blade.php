<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Tambah Akun Petugas
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}"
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
                    <h3 class="text-base font-bold text-neutral-950">Informasi Akun Petugas</h3>
                    <p class="text-xs text-neutral-500 mt-0.5">
                        Lengkapi data akun dan status akses untuk petugas perpustakaan. Tanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                    </p>
                </div>

                <form id="form-create-staff" method="POST" action="{{ route('admin.users.staff.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="role_id" value="{{ old('role_id', $petugasRoleId ?? 2) }}">

                    <div>
                        <label for="nama" class="block text-xs font-semibold text-neutral-800">
                            Nama Lengkap <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <x-text-input id="nama" name="nama" type="text"
                                      :value="old('nama')" placeholder="Masukkan nama lengkap petugas"
                                      class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-neutral-800">
                            Email <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <x-text-input id="email" name="email" type="email"
                                      :value="old('email')" placeholder="contoh@perpustakaan.id"
                                      class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label value="Role / Jabatan" class="text-xs font-semibold text-neutral-800" />
                            <div class="mt-1.5 flex items-center justify-between rounded-xl border border-neutral-300/90 bg-white/75 px-3.5 py-2.5 text-sm">
                                <span class="font-semibold text-neutral-950">Petugas</span>
                                <span class="rounded-full bg-neutral-950 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-white">
                                    Role ID: {{ $petugasRoleId ?? 2 }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold text-neutral-800">
                                Status Akun <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <select id="status" name="status" required
                                    class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm font-medium text-neutral-950 focus:outline-none cursor-pointer">
                                <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-neutral-800">
                                Password <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <x-text-input id="password" name="password" type="password"
                                          placeholder="Minimal 8 karakter"
                                          class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-neutral-800">
                                Konfirmasi Password <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                                          placeholder="Ulangi password"
                                          class="master-glass-input mt-1.5 block w-full rounded-xl py-2.5 px-3.5 text-sm placeholder:text-neutral-400 focus:outline-none" required />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-300/80 flex justify-end gap-2.5">
                        <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}"
                           class="px-4 py-2.5 rounded-full bg-white border border-neutral-400 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 transition">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Simpan Petugas</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__createStaffPageInitialized) return;
            window.__createStaffPageInitialized = true;

            function cleanupBeforeCache() {
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());
                if (typeof Swal !== 'undefined' && Swal.isVisible()) Swal.close();
            }

            function initCreateStaffPage() {
                const form = document.getElementById('form-create-staff');
                if (!form || form.dataset.bound) return;
                form.dataset.bound = '1';

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (typeof Swal === 'undefined') {
                        if (confirm('Simpan akun petugas baru ini?')) form.submit();
                        return;
                    }

                    Swal.fire({
                        title: 'Simpan akun petugas?',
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

            document.addEventListener('turbo:load', initCreateStaffPage);
            document.addEventListener('DOMContentLoaded', initCreateStaffPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>
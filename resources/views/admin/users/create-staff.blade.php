<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tambah Akun Petugas
            </h2>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-slate-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-slate-700/20 hover:bg-slate-800 active:scale-[0.99] transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </x-slot>

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }
    </style>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-xl border border-slate-200/80 p-6">
                @if ($errors->any())
                    <div data-flash-alert="1" class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="form-create-staff" method="POST" action="{{ route('admin.users.staff.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="role_id" value="{{ old('role_id', $petugasRoleId ?? 2) }}">

                    <div>
                        <x-input-label for="nama" value="Nama Lengkap" />
                        <x-text-input id="nama" name="nama" type="text"
                                      :value="old('nama')" placeholder="Masukkan nama lengkap petugas"
                                      class="mt-1 block w-full" required />
                    </div>

                    <div>
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" name="email" type="email"
                                      :value="old('email')" placeholder="contoh@perpustakaan.id"
                                      class="mt-1 block w-full" required />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label value="Role / Jabatan" />
                            <div class="mt-1 flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm">
                                <span class="font-semibold text-slate-800">Petugas</span>
                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-xs font-semibold text-indigo-700">
                                    Role ID: {{ $petugasRoleId ?? 2 }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="status" value="Status Akun" />
                            <select id="status" name="status" required
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">
                                <option value="active" @selected(old('status', 'active') === 'active')>Aktif (active)</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif (inactive)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="password" value="Password" />
                            <x-text-input id="password" name="password" type="password"
                                          placeholder="Minimal 8 karakter" class="mt-1 block w-full" required />
                        </div>

                        <div>
                            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                                          placeholder="Ulangi password" class="mt-1 block w-full" required />
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2.5">
                        <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}"
                           class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition cursor-pointer">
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
                        confirmButtonColor: '#4f46e5',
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
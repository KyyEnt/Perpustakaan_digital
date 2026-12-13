<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Akun Admin & Petugas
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

                <form id="form-edit-staff" method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="is_member" value="0">

                    <div>
                        <x-input-label for="nama" value="Nama Lengkap" />
                        <x-text-input id="nama" name="nama" type="text"
                                      :value="old('nama', $user->nama)" class="mt-1 block w-full" required />
                    </div>

                    <div>
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" name="email" type="email"
                                      :value="old('email', $user->email)" class="mt-1 block w-full" required />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="role_id" value="Role / Jabatan" />
                            <select id="role_id" name="role_id" required
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">
                                @foreach ($staffRoles as $role)
                                    <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id) === (int) $role->id)>
                                        {{ strtoupper($role->role) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="status" value="Status Akun" />
                            <select id="status" name="status" required
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">
                                <option value="active" @selected(old('status', $user->status ?? 'active') === 'active')>Aktif</option>
                                <option value="inactive" @selected(old('status', $user->status ?? 'active') === 'inactive')>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="password" value="Password Baru (Opsional)" />
                        <x-text-input id="password" name="password" type="password"
                                      placeholder="Kosongkan jika tidak ingin mengganti password" class="mt-1 block w-full" />
                    </div>

                    <div class="pt-3 flex justify-end gap-2.5">
                        <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}"
                           class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </a>
                        <x-primary-button class="cursor-pointer">Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__editStaffPageInitialized) return;
            window.__editStaffPageInitialized = true;

            function cleanupBeforeCache() {
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());
                if (typeof Swal !== 'undefined' && Swal.isVisible()) Swal.close();
            }

            function initEditStaffPage() {
                const form = document.getElementById('form-edit-staff');
                if (!form || form.dataset.bound) return;
                form.dataset.bound = '1';

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (typeof Swal === 'undefined') {
                        if (confirm('Simpan perubahan akun ini?')) form.submit();
                        return;
                    }

                    Swal.fire({
                        title: 'Simpan perubahan akun?',
                        text: 'Perubahan data admin atau petugas akan disimpan.',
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

            document.addEventListener('turbo:load', initEditStaffPage);
            document.addEventListener('DOMContentLoaded', initEditStaffPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>
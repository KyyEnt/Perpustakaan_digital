<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Persetujuan Pendaftaran Member') }}
        </h2>
    </x-slot>

    @php
        $successMessage = session('success');
        $errorMessage = session('error');
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }
    </style>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if ($successMessage)
                    <div data-flash-alert="1" class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        {{ $successMessage }}
                    </div>
                @endif

                @if ($errorMessage)
                    <div data-flash-alert="1" class="mb-4 bg-rose-100 border border-rose-400 text-rose-700 px-4 py-3 rounded">
                        {{ $errorMessage }}
                    </div>
                @endif

                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Telp / Alamat</th>
                            <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($registrations as $reg)
                            @php
                                $memberInfo = $reg->member;
                                $noTelp = $memberInfo?->no_telp ?? $reg->no_telp ?? '-';
                                $alamat = $memberInfo?->alamat ?? $reg->alamat ?? '-';
                                $noKartu = $memberInfo?->no_kartu_member ?? null;
                            @endphp
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900">{{ $reg->nama }}</div>
                                    @if ($noKartu)
                                        <div class="text-xs font-mono text-gray-500">{{ $noKartu }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $reg->email }}</td>
                                <td class="px-6 py-4">
                                    {{ $noTelp }} <br>
                                    <span class="text-xs text-gray-500">{{ $alamat }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-3">
                                    <form action="{{ route('admin.member.approve', $reg->id) }}"
                                          method="POST"
                                          class="inline form-approve-member"
                                          data-member-name="{{ $reg->nama }}">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-900 font-bold cursor-pointer">Setujui</button>
                                    </form>
                                    <form action="{{ route('admin.member.reject', $reg->id) }}"
                                          method="POST"
                                          class="inline form-reject-member"
                                          data-member-name="{{ $reg->nama }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900 font-bold cursor-pointer">Tolak</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-gray-500">Tidak ada pendaftaran baru yang menunggu persetujuan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__memberApprovalsPageInitialized) return;
            window.__memberApprovalsPageInitialized = true;
            window.__shownFlashKeys = window.__shownFlashKeys || new Set();

            function showFlashOnce(message, title = 'Berhasil!', icon = 'success', confirmColor = '#16a34a') {
                if (!message || typeof Swal === 'undefined') return;
                const key = `${icon}:${title}:${message}`;
                if (window.__shownFlashKeys.has(key)) return;
                window.__shownFlashKeys.add(key);

                Swal.fire({
                    title,
                    text: message,
                    icon,
                    confirmButtonColor: confirmColor,
                    confirmButtonText: 'OK'
                }).then(() => {
                    setTimeout(() => window.__shownFlashKeys.delete(key), 1500);
                });
            }

            function cleanupBeforeCache() {
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());
                if (typeof Swal !== 'undefined' && Swal.isVisible()) Swal.close();
            }

            function initMemberApprovalsPage() {
                document.querySelectorAll('.form-approve-member').forEach((form) => {
                    if (form.dataset.bound) return;
                    form.dataset.bound = '1';
                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const memberName = form.dataset.memberName || 'pendaftar ini';
                        if (typeof Swal === 'undefined') {
                            if (confirm(`Setujui pendaftaran ${memberName}?`)) form.submit();
                            return;
                        }

                        Swal.fire({
                            title: `Setujui ${memberName}?`,
                            text: 'Pendaftaran member akan disetujui dan akun diaktifkan.',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#16a34a',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, Setujui',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) form.submit();
                        });
                    });
                });

                document.querySelectorAll('.form-reject-member').forEach((form) => {
                    if (form.dataset.bound) return;
                    form.dataset.bound = '1';
                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const memberName = form.dataset.memberName || 'pendaftar ini';
                        if (typeof Swal === 'undefined') {
                            if (confirm(`Yakin ingin menolak pendaftaran ${memberName}?`)) form.submit();
                            return;
                        }

                        Swal.fire({
                            title: `Tolak Pendaftaran ${memberName}?`,
                            text: 'Pendaftaran member ini akan ditolak dan dihapus.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#e11d48',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, Tolak',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) form.submit();
                        });
                    });
                });

                const successEl = document.querySelector('[data-flash-alert="1"].bg-green-100');
                const flashSuccess = successEl ? successEl.textContent.trim() : @json($successMessage);
                if (flashSuccess) {
                    showFlashOnce(flashSuccess, 'Berhasil!', 'success', '#16a34a');
                }

                const errorEl = document.querySelector('[data-flash-alert="1"].bg-rose-100');
                const flashError = errorEl ? errorEl.textContent.trim() : @json($errorMessage);
                if (flashError) {
                    showFlashOnce(flashError, 'Gagal!', 'error', '#e11d48');
                }
            }

            document.addEventListener('turbo:load', initMemberApprovalsPage);
            document.addEventListener('DOMContentLoaded', initMemberApprovalsPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>
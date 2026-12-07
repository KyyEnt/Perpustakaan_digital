<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard Anggota / Member') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                <h3 class="text-lg font-medium mb-4">Halo, Selamat Datang di Perpustakaan Digital!</h3>
                <p class="text-gray-600 mb-6">Silakan jelajahi katalog buku atau periksa riwayat peminjaman Anda.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <a href="{{ route('member.books.index') }}" class="p-4 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100">
                        <h4 class="font-semibold text-indigo-800">Katalog Buku</h4>
                        <p class="text-sm text-gray-600">Lihat daftar buku dan ketersediaan stok.</p>
                    </a>
                    <a href="{{ route('member.loans.history') }}" class="p-4 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100">
                        <h4 class="font-semibold text-amber-800">Riwayat Peminjaman Saya</h4>
                        <p class="text-sm text-gray-600">Cek status buku yang sedang atau pernah dipinjam.</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
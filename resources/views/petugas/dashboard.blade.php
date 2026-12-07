<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard Petugas') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                <h3 class="text-lg font-medium mb-4">Selamat Datang, Petugas Perpustakaan!</h3>
                <p class="text-gray-600 mb-6">Gunakan menu di bawah atau navigasi untuk mengelola operasional perpustakaan:</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="{{ route('petugas.loans.index') }}" class="p-4 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100">
                        <h4 class="font-semibold text-blue-800">Peminjaman Buku</h4>
                        <p class="text-sm text-gray-600">Catat dan pantau transaksi peminjaman.</p>
                    </a>
                    <a href="{{ route('petugas.returns.index') }}" class="p-4 bg-green-50 border border-green-200 rounded-lg hover:bg-green-100">
                        <h4 class="font-semibold text-green-800">Pengembalian Buku</h4>
                        <p class="text-sm text-gray-600">Proses pengembalian dan denda buku.</p>
                    </a>
                    <a href="{{ route('books.index') }}" class="p-4 bg-purple-50 border border-purple-200 rounded-lg hover:bg-purple-100">
                        <h4 class="font-semibold text-purple-800">Kelola Buku</h4>
                        <p class="text-sm text-gray-600">Tambah atau perbarui data buku & eksemplar.</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
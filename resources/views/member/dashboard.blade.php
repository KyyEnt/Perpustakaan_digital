<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard Anggota / Member') }}
            </h2>

            <!-- Tombol Logout di Header (Opsional) -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-medium">
                    {{ __('Keluar / Logout') }}
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                <h3 class="text-lg font-medium mb-4">Halo, Selamat Datang di Perpustakaan Digital!</h3>
                <p class="text-gray-600 mb-6">Silakan jelajahi katalog buku atau periksa riwayat peminjaman Anda.</p>

                <!-- Mengubah grid menjadi 3 kolom di layar medium ke atas -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="{{ route('member.books.index') }}" class="p-4 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition">
                        <h4 class="font-semibold text-indigo-800">Katalog Buku</h4>
                        <p class="text-sm text-gray-600">Lihat daftar buku dan ketersediaan stok.</p>
                    </a>

                    <a href="{{ route('member.loans.history') }}" class="p-4 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition">
                        <h4 class="font-semibold text-amber-800">Riwayat Peminjaman Saya</h4>
                        <p class="text-sm text-gray-600">Cek status buku yang sedang atau pernah dipinjam.</p>
                    </a>

                    <!-- Kartu Menu Logout -->
                    <form method="POST" action="{{ route('logout') }}" class="flex">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition">
                            <h4 class="font-semibold text-red-800">Keluar (Logout)</h4>
                            <p class="text-sm text-gray-600">Akhiri sesi dan keluar dari akun Anda.</p>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
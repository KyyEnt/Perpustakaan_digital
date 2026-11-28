<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Penerbit
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Tambah -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('publishers.store') }}" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <x-text-input
                        type="text"
                        name="nama_penerbit"
                        value="{{ old('nama_penerbit') }}"
                        placeholder="Nama penerbit baru..."
                        class="flex-1"
                        required
                    />
                    <x-primary-button>Tambah Penerbit</x-primary-button>
                </form>
            </div>

            <!-- Pencarian & Tabel -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('publishers.index') }}" class="flex gap-2">
                    <x-text-input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama penerbit..."
                        class="w-full sm:w-72"
                    />
                    <x-secondary-button type="submit">Cari</x-secondary-button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left w-16">#</th>
                                <th class="px-4 py-3 text-left">Nama Penerbit</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($publishers as $index => $publisher)
                                <tr>
                                    <td class="px-4 py-3 text-gray-500">{{ $publishers->firstItem() + $index }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('publishers.update', $publisher) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <x-text-input
                                                type="text"
                                                name="nama_penerbit"
                                                value="{{ old('nama_penerbit', $publisher->nama_penerbit) }}"
                                                class="w-full max-w-sm py-1.5 text-sm"
                                                required
                                            />
                                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('publishers.destroy', $publisher) }}" class="inline"
                                              onsubmit="return confirm('Hapus data penerbit ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-gray-500">
                                        Belum ada data penerbit.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($publishers->hasPages())
                    <div class="pt-2">
                        {{ $publishers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
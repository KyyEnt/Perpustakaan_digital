<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Rak Buku
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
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
                <form method="POST" action="{{ route('racks.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <x-text-input
                        type="text"
                        name="kode_rak"
                        value="{{ old('kode_rak') }}"
                        placeholder="Kode rak (mis. RK-A1)"
                        required
                    />
                    <x-text-input
                        type="text"
                        name="nama_rak"
                        value="{{ old('nama_rak') }}"
                        placeholder="Nama rak"
                        required
                    />
                    <x-text-input
                        type="text"
                        name="deskripsi_lokasi"
                        value="{{ old('deskripsi_lokasi') }}"
                        placeholder="Deskripsi lokasi (opsional)"
                    />
                    <x-primary-button class="justify-center">Tambah Rak</x-primary-button>
                </form>
            </div>

            <!-- Pencarian & Tabel -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('racks.index') }}" class="flex gap-2">
                    <x-text-input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari kode, nama, atau lokasi rak..."
                        class="w-full sm:w-80"
                    />
                    <x-secondary-button type="submit">Cari</x-secondary-button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left w-14">#</th>
                                <th class="px-4 py-3 text-left">Kode Rak</th>
                                <th class="px-4 py-3 text-left">Nama Rak</th>
                                <th class="px-4 py-3 text-left">Deskripsi Lokasi</th>
                                <th class="px-4 py-3 text-right">Simpan / Hapus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($racks as $index => $rack)
                                <tr>
                                    <td class="px-4 py-3 text-gray-500">{{ $racks->firstItem() + $index }}</td>
                                    <td colspan="4" class="px-4 py-3">
                                        <form method="POST" action="{{ route('racks.update', $rack) }}" class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                            @csrf
                                            @method('PUT')
                                            <div class="md:col-span-3">
                                                <x-text-input
                                                    type="text"
                                                    name="kode_rak"
                                                    value="{{ old('kode_rak', $rack->kode_rak) }}"
                                                    class="w-full py-1.5 text-sm"
                                                    required
                                                />
                                            </div>
                                            <div class="md:col-span-3">
                                                <x-text-input
                                                    type="text"
                                                    name="nama_rak"
                                                    value="{{ old('nama_rak', $rack->nama_rak) }}"
                                                    class="w-full py-1.5 text-sm"
                                                    required
                                                />
                                            </div>
                                            <div class="md:col-span-4">
                                                <x-text-input
                                                    type="text"
                                                    name="deskripsi_lokasi"
                                                    value="{{ old('deskripsi_lokasi', $rack->deskripsi_lokasi) }}"
                                                    class="w-full py-1.5 text-sm"
                                                />
                                            </div>
                                            <div class="md:col-span-2 flex items-center justify-end gap-2">
                                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                                    Simpan
                                                </button>
                                                <button type="submit" form="delete-rack-{{ $rack->id }}"
                                                        onclick="return confirm('Hapus rak ini?')"
                                                        class="text-rose-600 hover:text-rose-800 font-medium text-xs">
                                                    Hapus
                                                </button>
                                            </div>
                                        </form>
                                        <form id="delete-rack-{{ $rack->id }}" method="POST" action="{{ route('racks.destroy', $rack) }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                        Belum ada data rak buku.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($racks->hasPages())
                    <div class="pt-2">
                        {{ $racks->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
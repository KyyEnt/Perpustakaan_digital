<x-app-layout>
    <x-slot name="header">
    <!-- Menggunakan justify-between agar judul di kiri dan grup tombol di kanan terpisah mentok -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between w-full">
        <!-- Judul di Kiri -->
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Pengguna
        </h2>

        <!-- Container Kanan: Membungkus seluruh tombol agar tersusun rapi & mentok kanan -->
        <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
            <!-- Tombol Tab Admin & Petugas -->
            <a
                href="{{ route('admin.users.index', ['tab' => 'staff', 'search' => $search]) }}"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold uppercase tracking-wider shadow-sm active:scale-[0.99] transition {{ $tab === 'staff' ? 'bg-indigo-600 text-white shadow-indigo-600/20 hover:bg-indigo-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <span>Admin & Petugas</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'staff' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $staffUsers->total() }}
                </span>
            </a>

            <!-- Tombol Tab Member -->
            <a
                href="{{ route('admin.users.index', ['tab' => 'member', 'search' => $search]) }}"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold uppercase tracking-wider shadow-sm active:scale-[0.99] transition {{ $tab === 'member' ? 'bg-emerald-600 text-white shadow-emerald-600/20 hover:bg-emerald-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                <span>Member</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'member' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $memberUsers->total() }}
                </span>
            </a>

            <!-- Pemisah Jarak Antara Tab Biasa dengan Tombol Persetujuan (sm:ml-4 atau ml-auto) -->
            <div class="hidden sm:block sm:w-px sm:h-6 sm:bg-slate-300/60 sm:mx-1"></div>

            <!-- Tombol Persetujuan Member (Paling Kanan Mentok) -->
            <a
                href="{{ route('admin.member.requests') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-amber-500/20 hover:bg-amber-600 active:scale-[0.99] transition"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Persetujuan Member</span>
                @if(isset($pendingCount) && $pendingCount > 0)
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>
</x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-xl border border-slate-200/80 p-6 space-y-4">
                <!-- Bagian atas tabel: Form Pencarian di Kiri, Tombol Tambah Petugas di Kanan -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <x-text-input type="text" name="search" value="{{ $search }}"
                                      placeholder="{{ $tab === 'staff' ? 'Cari nama, email, atau role...' : 'Cari nama, email, no. kartu, atau telp...' }}"
                                      class="w-full sm:w-80 text-sm" />
                        <x-secondary-button type="submit">Cari</x-secondary-button>
                        @if ($search !== '')
                            <a href="{{ route('admin.users.index', ['tab' => $tab]) }}"
                               class="inline-flex items-center px-3.5 py-2 rounded-md bg-slate-100 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                Reset
                            </a>
                        @endif
                    </form>

                    @if ($tab === 'staff')
                        <a
                            href="{{ route('admin.users.staff.create') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Tambah Petugas</span>
                        </a>
                    @endif
                </div>

                @if ($tab === 'staff')
                    <!-- Halaman / Tab 1: Admin & Petugas -->
                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-left">Nama</th>
                                    <th class="px-4 py-3 text-left">Email</th>
                                    <th class="px-4 py-3 text-left">Role</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($staffUsers as $user)
                                    @php $isActive = ($user->status ?? 'active') === 'active'; @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $user->nama }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 uppercase">
                                                {{ $user->role?->role ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'staff']) }}"
                                               class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                                                Edit Staff
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-500 text-sm">
                                            Belum ada data admin atau petugas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($staffUsers->hasPages())
                        <div class="pt-2">{{ $staffUsers->links() }}</div>
                    @endif
                @else
                    <!-- Halaman / Tab 2: Member -->
                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-left">No. Kartu</th>
                                    <th class="px-4 py-3 text-left">Nama</th>
                                    <th class="px-4 py-3 text-left">Email</th>
                                    <th class="px-4 py-3 text-left">Limit Pinjam</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($memberUsers as $user)
                                    @php $isActive = ($user->status ?? 'active') === 'active'; @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">
                                            {{ $user->member?->no_kartu_member ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $user->nama }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                                        <td class="px-4 py-3 text-slate-700">
                                            <strong>{{ $user->member?->limit_pinjam_buku ?? 3 }}</strong> buku
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'member']) }}"
                                               class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                                                Edit Member
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-500 text-sm">
                                            Belum ada data member.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($memberUsers->hasPages())
                        <div class="pt-2">{{ $memberUsers->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
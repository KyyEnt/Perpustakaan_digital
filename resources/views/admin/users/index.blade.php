<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ (auth()->user()->role->role ?? '') === 'petugas' ? 'Manajemen Member' : 'Manajemen Pengguna' }}
        </h2>
    </x-slot>

    @php
        $actorRole = strtolower(auth()->user()->role->role ?? '');
        $isAdmin = $actorRole === 'admin';
        $pendingList = collect($registrations ?? [])->filter(fn ($item) => is_object($item));
        $trashedSource = $trashedUsers ?? collect();
        $trashedCollection = ($trashedSource instanceof \Illuminate\Pagination\AbstractPaginator
            ? collect($trashedSource->items())
            : collect($trashedSource))->filter(fn ($item) => is_object($item));
        $trashedTotal = method_exists($trashedSource, 'total') ? $trashedSource->total() : $trashedCollection->count();
    @endphp

    <!-- Tombol-tombol aksi dipindahkan ke kanan topbar menggunakan slot headerActions -->
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            @if ($isAdmin)
                <!-- Tombol Tab Admin & Petugas (Hanya tampil untuk Admin) -->
                <a
                    href="{{ route('admin.users.index', ['tab' => 'staff', 'search' => $search]) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold uppercase tracking-wider shadow-xs active:scale-[0.99] transition {{ $tab === 'staff' ? 'bg-indigo-600 text-white shadow-indigo-600/20 hover:bg-indigo-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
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
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold uppercase tracking-wider shadow-xs active:scale-[0.99] transition {{ $tab === 'member' ? 'bg-emerald-600 text-white shadow-emerald-600/20 hover:bg-emerald-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>Member</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'member' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                        {{ $memberUsers->total() }}
                    </span>
                </a>

                <div class="hidden sm:block sm:w-px sm:h-5 sm:bg-slate-300/60 sm:mx-0.5"></div>
            @endif

            <!-- Tombol Pop-up Persetujuan Member -->
            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-member-approval-modal'))"
                class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs shadow-amber-500/20 hover:bg-amber-600 active:scale-[0.99] transition cursor-pointer"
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
            </button>

            <!-- Tombol Pop-up Pulihkan Akun -->
            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-restore-users-modal'))"
                class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs shadow-teal-600/20 hover:bg-teal-700 active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                </svg>
                <span>Pulihkan Akun</span>
                @if($trashedTotal > 0)
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $trashedTotal }}
                    </span>
                @endif
            </button>
        </div>
    </x-slot>

    <!-- Pop-up Modal: Persetujuan Pendaftaran Member (Aksen Kuning) -->
    <div
        x-data="{
            open: false,
            showModal() {
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        }"
        @open-member-approval-modal.window="showModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-persetujuan-member-title"
    >
        <div class="w-full max-w-4xl my-auto rounded-2xl bg-white shadow-2xl border border-amber-300/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-amber-500 via-yellow-400 to-amber-300"></div>

            <div class="flex items-start justify-between gap-4 border-b border-amber-200/80 px-6 py-3.5 bg-amber-50/80">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-persetujuan-member-title" class="text-base font-bold text-amber-950">
                            Persetujuan Pendaftaran Member
                        </h3>
                        <p class="text-xs text-amber-800/80 mt-0.5">
                            Tinjau dan setujui atau tolak pendaftaran member baru yang menunggu persetujuan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-amber-800/70 hover:bg-amber-200/70 hover:text-amber-950 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <div class="overflow-x-auto rounded-xl border border-amber-200/90">
                    <table class="min-w-full divide-y divide-amber-200/80 text-sm">
                        <thead class="bg-amber-100/70 text-amber-950 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-left">No Telp / Alamat</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100 bg-white">
                            @forelse($pendingList as $reg)
                                <tr class="hover:bg-amber-50/60 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-900">{{ $reg->nama }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $reg->email }}</td>
                                    <td class="px-4 py-3 text-slate-700">
                                        {{ $reg->no_telp ?? '-' }} <br>
                                        <span class="text-xs text-slate-500">{{ $reg->alamat }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-medium space-x-2">
                                        <form action="{{ route('admin.member.approve', $reg->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-600 transition cursor-pointer">
                                                Setujui
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.member.reject', $reg->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menolak pendaftaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center rounded-lg bg-amber-50 border border-amber-300 px-3 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100 transition cursor-pointer">
                                                Tolak
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-amber-900/70 bg-amber-50/30">
                                        Tidak ada pendaftaran baru yang menunggu persetujuan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pt-3 border-t border-amber-100 flex items-center justify-end">
                    <button
                        type="button"
                        @click="closeModal()"
                        class="px-4 py-2 text-xs font-semibold text-amber-950 bg-amber-100 border border-amber-300 hover:bg-amber-200/80 rounded-xl transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Pop-up Modal: Pulihkan Akun (Aksen Teal) -->
    <div
        x-data="{
            open: false,
            showModal() {
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        }"
        @open-restore-users-modal.window="showModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-restore-users-title"
    >
        <div class="w-full max-w-4xl my-auto rounded-2xl bg-white shadow-2xl border border-teal-300/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-teal-600 via-emerald-500 to-teal-300"></div>

            <div class="flex items-start justify-between gap-4 border-b border-teal-200/80 px-6 py-3.5 bg-teal-50/80">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100 text-teal-700 ring-1 ring-teal-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-restore-users-title" class="text-base font-bold text-teal-950">
                            {{ $isAdmin ? 'Persetujuan Pemulihan Akun (Petugas & Member)' : 'Persetujuan Pemulihan Akun (Member)' }}
                        </h3>
                        <p class="text-xs text-teal-800/80 mt-0.5">
                            {{ $isAdmin
                                ? 'Tinjau dan pulihkan akun petugas atau member yang telah dihapus (soft delete).'
                                : 'Tinjau dan pulihkan akun member yang telah dihapus (soft delete).' }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-teal-800/70 hover:bg-teal-200/70 hover:text-teal-950 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <div class="overflow-x-auto rounded-xl border border-teal-200/90">
                    <table class="min-w-full divide-y divide-teal-200/80 text-sm">
                        <thead class="bg-teal-100/70 text-teal-950 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-left">Role & Dihapus</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-teal-100 bg-white">
                            @forelse($trashedCollection as $trashed)
                                @php
                                    $trashedRole = strtolower($trashed->role->role ?? 'member');
                                    $isTrashedMember = in_array($trashedRole, ['member', 'anggota'], true) || $trashed->member !== null;
                                    $canRestore = ($isAdmin && $trashedRole === 'petugas') || $isTrashedMember;
                                @endphp
                                <tr class="hover:bg-teal-50/60 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-900">{{ $trashed->nama ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $trashed->email ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">
                                        <span class="inline-flex items-center rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-bold text-teal-900 uppercase">
                                            {{ $trashedRole }}
                                        </span>
                                        <br>
                                        <span class="text-xs text-slate-500">
                                            {{ $trashed->deleted_at?->format('d M Y H:i') ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-medium">
                                        @if ($canRestore)
                                            <form action="{{ route('admin.users.restore', $trashed->id) }}"
                                                  method="POST"
                                                  class="inline form-restore-user"
                                                  data-user-name="{{ $trashed->nama ?? 'akun ini' }}"
                                                  data-user-role="{{ $trashedRole }}">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-700 transition cursor-pointer">
                                                    Pulihkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                                                Terkunci
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-teal-900/70 bg-teal-50/30">
                                        {{ $isAdmin
                                            ? 'Tidak ada akun petugas atau member yang terhapus.'
                                            : 'Tidak ada akun member yang terhapus.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($trashedSource instanceof \Illuminate\Pagination\AbstractPaginator && $trashedSource->hasPages())
                    <div class="pt-1">{{ $trashedSource->links() }}</div>
                @endif

                <div class="pt-3 border-t border-teal-100 flex items-center justify-end">
                    <button
                        type="button"
                        @click="closeModal()"
                        class="px-4 py-2 text-xs font-semibold text-teal-950 bg-teal-100 border border-teal-300 hover:bg-teal-200/80 rounded-xl transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-xs">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-4">
                    <!-- Bagian atas tabel -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            <x-text-input type="text" name="search" value="{{ $search }}"
                                          placeholder="Cari nama, email, no. kartu, atau telp..."
                                          class="w-full sm:w-80 rounded-xl text-sm" />
                            <x-secondary-button type="submit" class="rounded-xl">Cari</x-secondary-button>
                            @if ($search !== '')
                                <a href="{{ route('admin.users.index', ['tab' => $tab]) }}"
                                   class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition">
                                    Reset
                                </a>
                            @endif
                        </form>

                        @if ($isAdmin && $tab === 'staff')
                            <a
                                href="{{ route('admin.users.staff.create') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-indigo-700 active:scale-[0.99] transition"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Petugas</span>
                            </a>
                        @endif
                    </div>

                    @if ($isAdmin && $tab === 'staff')
                        <!-- Tabel Staff (Hanya Admin) -->
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Nama</th>
                                        <th class="px-4 py-3 text-left">Email</th>
                                        <th class="px-4 py-3 text-left">Role</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    @forelse ($staffUsers as $user)
                                        @php
                                            $isActive = ($user->status ?? 'active') === 'active';
                                            $roleName = strtolower($user->role->role ?? '');
                                            $isSelf = (int) auth()->id() === (int) $user->id;
                                            $canSoftDelete = $roleName === 'petugas' && ! $isSelf;
                                        @endphp
                                        <tr class="hover:bg-indigo-50/25 transition-colors">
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
                                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                                <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'staff']) }}"
                                                   class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                                                    Edit Staff
                                                </a>

                                                @if ($canSoftDelete)
                                                    <form action="{{ route('admin.users.destroy', $user->id) }}"
                                                          method="POST"
                                                          class="inline form-delete-user"
                                                          data-user-name="{{ $user->nama }}"
                                                          data-user-role="{{ $roleName }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed"
                                                          title="Akun Admin atau akun sendiri tidak dapat dihapus">
                                                        Terkunci
                                                    </span>
                                                @endif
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
                        <!-- Tabel Member (Bisa diakses Admin & Petugas) -->
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left">No. Kartu</th>
                                        <th class="px-4 py-3 text-left">Nama</th>
                                        <th class="px-4 py-3 text-left">Email</th>
                                        <th class="px-4 py-3 text-left">Limit Pinjam</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    @forelse ($memberUsers as $user)
                                        @php
                                            $isActive = ($user->status ?? 'active') === 'active';
                                            $roleName = strtolower($user->role->role ?? 'member');
                                            $isSelf = (int) auth()->id() === (int) $user->id;
                                            $canSoftDelete = $roleName !== 'admin' && ! $isSelf;
                                        @endphp
                                        <tr class="hover:bg-indigo-50/25 transition-colors">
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
                                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                                <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'member']) }}"
                                                   class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                                                    Edit Member
                                                </a>

                                                @if ($canSoftDelete)
                                                    <form action="{{ route('admin.users.destroy', $user->id) }}"
                                                          method="POST"
                                                          class="inline form-delete-user"
                                                          data-user-name="{{ $user->nama }}"
                                                          data-user-role="{{ $roleName }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed"
                                                          title="Akun Admin tidak dapat dihapus">
                                                        Terkunci
                                                    </span>
                                                @endif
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
    </div>

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                Swal.fire({
                    title: 'Berhasil!',
                    text: @js(session('success')),
                    icon: 'success',
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'OK'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    title: 'Gagal!',
                    text: @js(session('error')),
                    icon: 'error',
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'OK'
                });
            @endif

            document.querySelectorAll('.form-delete-user').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const userName = form.dataset.userName || 'akun ini';
                    const userRole = form.dataset.userRole || 'user';

                    Swal.fire({
                        title: `Hapus Akun ${userName}?`,
                        text: `Akun dengan role (${userRole}) ini akan diarsipkan menggunakan soft delete.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            document.querySelectorAll('.form-restore-user').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const userName = form.dataset.userName || 'akun ini';
                    const userRole = form.dataset.userRole || 'user';

                    Swal.fire({
                        title: `Pulihkan Akun ${userName}?`,
                        text: `Akun dengan role (${userRole}) ini akan dikembalikan ke daftar aktif.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0d9488',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Pulihkan!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
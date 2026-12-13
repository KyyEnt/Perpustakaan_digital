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

        $successMessage = session('success');
        $errorMessage = session('error');
        $flashToken = session()->getId() . ':' . md5((string) ($successMessage ?? '') . '|' . (string) ($errorMessage ?? '') . '|' . request()->fullUrl());
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        @keyframes penSoftUser {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftUser {
            0%, 82%, 100% {
                transform: rotate(0deg);
            }
            87% {
                transform: rotate(-4deg);
            }
            93% {
                transform: rotate(4deg);
            }
        }

        .anim-user-edit {
            animation: penSoftUser 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-user-delete {
            animation: trashSoftUser 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-user-edit,
        tbody tr:nth-child(2) .anim-user-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-user-edit,
        tbody tr:nth-child(3) .anim-user-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-user-edit,
        tbody tr:nth-child(4) .anim-user-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-user-edit,
        tbody tr:nth-child(5) .anim-user-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-user-edit,
        tbody tr:nth-child(6) .anim-user-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-user-edit,
        tbody tr:nth-child(7) .anim-user-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-user-edit,
        tbody tr:nth-child(8) .anim-user-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-user-edit,
        tbody tr:nth-child(n+9) .anim-user-delete {
            animation-delay: 2.8s;
        }

        .user-action-btn:hover .anim-user-edit,
        .user-action-btn:hover .anim-user-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-user-edit,
            .anim-user-delete {
                animation: none;
            }
        }
    </style>

    <!-- Tombol-tombol aksi dipindahkan ke kanan topbar menggunakan slot headerActions -->
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            @if ($isAdmin)
                <!-- Tombol Tab Admin & Petugas (Hanya tampil untuk Admin) -->
                <a
                    id="link-tab-staff"
                    href="{{ route('admin.users.index', ['tab' => 'staff', 'search' => $search]) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold uppercase tracking-wider shadow-xs active:scale-[0.99] transition {{ $tab === 'staff' ? 'bg-indigo-600 text-white shadow-indigo-600/20 hover:bg-indigo-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                    <span>Admin & Petugas</span>
                    <span id="badge-staff-total" class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'staff' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                        {{ $staffUsers->total() }}
                    </span>
                </a>

                <!-- Tombol Tab Member -->
                <a
                    id="link-tab-member"
                    href="{{ route('admin.users.index', ['tab' => 'member', 'search' => $search]) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold uppercase tracking-wider shadow-xs active:scale-[0.99] transition {{ $tab === 'member' ? 'bg-emerald-600 text-white shadow-emerald-600/20 hover:bg-emerald-700' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>Member</span>
                    <span id="badge-member-total" class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'member' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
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

            <!-- Tombol Pop-up Pulihkan Akun (Ikon Arsipkan - Tema Teal) -->
            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-restore-users-modal'))"
                title="Arsip / Pulihkan Akun"
                aria-label="Arsip / Pulihkan Akun"
                class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 p-2 text-white shadow-xs shadow-teal-600/20 hover:bg-teal-700 active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
                @if($trashedTotal > 0)
                    <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                        {{ $trashedTotal }}
                    </span>
                @endif
            </button>
        </div>
    </x-slot>

    <!-- Pop-up Modal: Persetujuan Pendaftaran Member -->
    <div
        id="member-approval-modal"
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
        @close-member-approval-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-persetujuan-member-title"
    >
        <div class="w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full shrink-0 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>

            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-persetujuan-member-title" class="text-base font-bold text-slate-900">
                            Persetujuan Pendaftaran Member
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Pendaftaran member baru yang menunggu tinjauan dan persetujuan
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gradient-to-r from-amber-50/90 to-orange-50/70 border border-amber-200/70 px-4 py-2.5">
                    <span class="text-xs font-semibold text-amber-950 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Ringkasan Pendaftaran Menunggu
                    </span>
                    <span class="text-xs font-mono font-bold text-amber-800 bg-white/90 px-3 py-1 rounded-lg border border-amber-200/60">
                        {{ $pendingList->count() }} Pendaftar
                    </span>
                </div>

                @forelse($pendingList as $reg)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-bold text-slate-900">{{ $reg->nama }}</span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                Menunggu Persetujuan
                            </span>
                        </div>

                        <p class="text-slate-700">
                            Email: <strong class="text-slate-900">{{ $reg->email }}</strong>
                            @if ($reg->no_telp)
                                <span class="font-mono text-slate-500">({{ $reg->no_telp }})</span>
                            @endif
                        </p>

                        @if ($reg->alamat)
                            <p class="text-slate-600">
                                Alamat: <span class="font-medium text-slate-800">{{ $reg->alamat }}</span>
                            </p>
                        @endif

                        <div class="pt-1 flex justify-end gap-2">
                            <form action="{{ route('admin.member.approve', $reg->id) }}"
                                  method="POST"
                                  class="inline form-approve-member"
                                  data-member-name="{{ $reg->nama }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer">
                                    <span>Setujui</span>
                                </button>
                            </form>
                            <form action="{{ route('admin.member.reject', $reg->id) }}"
                                  method="POST"
                                  class="inline form-reject-member"
                                  data-member-name="{{ $reg->nama }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                    <span>Tolak</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50 p-6 text-center text-xs text-slate-500">
                        Tidak ada pendaftaran baru yang menunggu persetujuan.
                    </div>
                @endforelse
            </div>

            <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <span></span>
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Pop-up Modal: Pulihkan Akun (Tema Teal Senada dengan Tombol Pulihkan) -->
    <div
        id="restore-users-modal"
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
        @close-restore-users-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-restore-users-title"
    >
        <div class="w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full shrink-0 bg-gradient-to-r from-teal-600 via-teal-500 to-emerald-500"></div>

            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-restore-users-title" class="text-base font-bold text-slate-900">
                            {{ $isAdmin ? 'Arsip & Pemulihan Akun (Petugas & Member)' : 'Arsip & Pemulihan Akun (Member)' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $isAdmin
                                ? 'Akun petugas atau member yang telah dihapus (soft delete) dan dapat dipulihkan'
                                : 'Akun member yang telah dihapus (soft delete) dan dapat dipulihkan' }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gradient-to-r from-teal-50/90 to-emerald-50/70 border border-teal-200/70 px-4 py-2.5">
                    <span class="text-xs font-semibold text-teal-950 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                        Ringkasan Akun Terarsip
                    </span>
                    <span class="text-xs font-mono font-bold text-teal-800 bg-white/90 px-3 py-1 rounded-lg border border-teal-200/60">
                        {{ $trashedTotal }} Akun
                    </span>
                </div>

                @forelse($trashedCollection as $trashed)
                    @php
                        $trashedRole = strtolower($trashed->role->role ?? 'member');
                        $isTrashedMember = in_array($trashedRole, ['member', 'anggota'], true) || $trashed->member !== null;
                        $canRestore = ($isAdmin && $trashedRole === 'petugas') || $isTrashedMember;
                        $initials = collect(explode(' ', trim((string) ($trashed->nama ?? 'U'))))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                            ->join('') ?: 'U';
                    @endphp
                    <div class="rounded-2xl border border-teal-200/80 bg-teal-50/35 p-4 transition hover:bg-teal-50/60">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-600/10 text-xs font-bold text-teal-800 ring-1 ring-teal-600/20">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900 truncate">{{ $trashed->nama ?? '-' }}</span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $trashedRole === 'petugas' ? 'bg-indigo-100 text-indigo-800' : 'bg-teal-100 text-teal-800' }}">
                                            {{ $trashedRole }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                                        <span class="inline-flex items-center gap-1 truncate">
                                            <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                            </svg>
                                            <span class="truncate">{{ $trashed->email ?? '-' }}</span>
                                        </span>

                                        @if ($trashed->member?->no_kartu_member)
                                            <span class="inline-flex items-center gap-1 font-mono text-[11px] text-slate-600 bg-white px-2 py-0.5 rounded-md border border-slate-200/80">
                                                {{ $trashed->member->no_kartu_member }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-[11px] text-slate-500 flex items-center gap-1 pt-0.5">
                                        <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Diarsipkan: <strong class="font-semibold text-slate-700">{{ $trashed->deleted_at?->format('d/m/Y H:i') ?? '-' }}</strong></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex sm:justify-end shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-teal-200/60">
                                @if ($canRestore)
                                    <form action="{{ route('admin.users.restore', $trashed->id) }}"
                                          method="POST"
                                          class="inline form-restore-user"
                                          data-user-name="{{ $trashed->nama ?? 'akun ini' }}"
                                          data-user-role="{{ $trashedRole }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm shadow-teal-600/20 hover:bg-teal-700 active:scale-[0.99] transition cursor-pointer">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                            </svg>
                                            <span>Pulihkan</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                                        Terkunci
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50 p-6 text-center text-xs text-slate-500">
                        {{ $isAdmin
                            ? 'Tidak ada akun petugas atau member yang terhapus.'
                            : 'Tidak ada akun member yang terhapus.' }}
                    </div>
                @endforelse

                @if ($trashedSource instanceof \Illuminate\Pagination\AbstractPaginator && $trashedSource->hasPages())
                    <div class="pt-1">{{ $trashedSource->links() }}</div>
                @endif
            </div>

            <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <span class="text-[11px] text-slate-500">
                    Akun yang dipulihkan akan langsung aktif kembali.
                </span>
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div data-flash-alert="1" class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            @if ($errorMessage)
                <div data-flash-alert="1" class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-xs">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-4">
                    <!-- Bagian atas tabel -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <form id="form-search-users" method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                            <input type="hidden" id="input-tab-users" name="tab" value="{{ $tab }}">
                            <x-text-input
                                id="input-search-users"
                                type="text"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Cari nama, email, no. kartu, atau telp..."
                                class="w-full sm:w-80 rounded-xl text-sm"
                                autocomplete="off"
                            />
                            <x-secondary-button id="btn-search-users" type="submit" class="rounded-xl">Cari</x-secondary-button>
                            <a
                                id="btn-reset-search-users"
                                href="{{ route('admin.users.index', ['tab' => $tab]) }}"
                                style="display: {{ $search !== '' ? 'inline-flex' : 'none' }};"
                                class="items-center justify-center px-4 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition"
                            >
                                Reset
                            </a>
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

                    <div id="users-table-container" class="space-y-4">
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
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'staff']) }}"
                                                           title="Edit Staff"
                                                           aria-label="Edit Staff"
                                                           class="user-action-btn inline-flex items-center justify-center rounded-lg bg-indigo-50 border border-indigo-200/80 p-2 text-indigo-700 hover:bg-indigo-100 active:scale-95 transition">
                                                            <svg class="anim-user-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            </svg>
                                                        </a>

                                                        @if ($canSoftDelete)
                                                            <form action="{{ route('admin.users.destroy', $user->id) }}"
                                                                  method="POST"
                                                                  class="inline form-delete-user"
                                                                  data-user-name="{{ $user->nama }}"
                                                                  data-user-role="{{ $roleName }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        title="Hapus"
                                                                        aria-label="Hapus"
                                                                        class="user-action-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                    <svg class="anim-user-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                                    </svg>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="inline-flex items-center justify-center rounded-lg bg-slate-100 border border-slate-200/80 p-2 text-slate-400 cursor-not-allowed"
                                                                  title="Akun Admin atau akun sendiri tidak dapat dihapus"
                                                                  aria-label="Terkunci">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                                </svg>
                                                            </span>
                                                        @endif
                                                    </div>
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
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'member']) }}"
                                                           title="Edit Member"
                                                           aria-label="Edit Member"
                                                           class="user-action-btn inline-flex items-center justify-center rounded-lg bg-emerald-50 border border-emerald-200/80 p-2 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">
                                                            <svg class="anim-user-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            </svg>
                                                        </a>

                                                        @if ($canSoftDelete)
                                                            <form action="{{ route('admin.users.destroy', $user->id) }}"
                                                                  method="POST"
                                                                  class="inline form-delete-user"
                                                                  data-user-name="{{ $user->nama }}"
                                                                  data-user-role="{{ $roleName }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        title="Hapus"
                                                                        aria-label="Hapus"
                                                                        class="user-action-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                    <svg class="anim-user-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                                    </svg>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="inline-flex items-center justify-center rounded-lg bg-slate-100 border border-slate-200/80 p-2 text-slate-400 cursor-not-allowed"
                                                                  title="Akun Admin tidak dapat dihapus"
                                                                  aria-label="Terkunci">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                                </svg>
                                                            </span>
                                                        @endif
                                                    </div>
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
    </div>

    <script>
        (function () {
            if (window.__adminUsersPageInitialized) return;
            window.__adminUsersPageInitialized = true;
            window.__shownFlashKeys = window.__shownFlashKeys || new Set();

            function showFlashOnce(token, message, title = 'Berhasil!', icon = 'success', confirmColor = '#4f46e5') {
                if (!message || typeof Swal === 'undefined') return;
                const cleanMsg = String(message).trim();
                if (!cleanMsg) return;

                const storageKey = `swal_users_${token}_${icon}`;
                if (window.__shownFlashKeys.has(storageKey) || sessionStorage.getItem(storageKey)) {
                    return;
                }

                window.__shownFlashKeys.add(storageKey);
                sessionStorage.setItem(storageKey, '1');
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());

                Swal.fire({
                    title,
                    text: cleanMsg,
                    icon,
                    confirmButtonColor: confirmColor,
                    confirmButtonText: 'OK'
                });
            }

            function confirmFormSubmit(form, options) {
                if (typeof Swal === 'undefined') {
                    if (confirm(options.fallbackText)) {
                        if (typeof options.beforeSubmit === 'function') options.beforeSubmit();
                        form.submit();
                    }
                    return;
                }

                Swal.fire({
                    target: options.target || document.body,
                    title: options.title,
                    text: options.text,
                    icon: options.icon || 'question',
                    showCancelButton: true,
                    confirmButtonColor: options.confirmColor || '#4f46e5',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        if (typeof options.beforeSubmit === 'function') options.beforeSubmit();
                        form.submit();
                    }
                });
            }

            function cleanupBeforeCache() {
                clearTimeout(window.__usersSearchTimer);
                if (window.__usersSearchController) {
                    window.__usersSearchController.abort();
                }
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());

                if (typeof Swal !== 'undefined' && Swal.isVisible()) {
                    Swal.close();
                }
            }

            function initAdminUsersPage() {
                const container = document.getElementById('users-table-container');
                if (!container) return;

                const searchForm = document.getElementById('form-search-users');
                const searchInput = document.getElementById('input-search-users');
                const tabInput = document.getElementById('input-tab-users');
                const resetBtn = document.getElementById('btn-reset-search-users');

                function bindActionForms() {
                    document.querySelectorAll('.form-delete-user').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const userName = form.dataset.userName || 'akun ini';
                            const userRole = form.dataset.userRole || 'user';

                            confirmFormSubmit(form, {
                                title: `Hapus Akun ${userName}?`,
                                text: `Akun dengan role (${userRole}) ini akan diarsipkan menggunakan soft delete.`,
                                icon: 'warning',
                                confirmColor: '#e11d48',
                                confirmText: 'Ya, Hapus!',
                                fallbackText: `Hapus Akun ${userName}?`
                            });
                        });
                    });

                    document.querySelectorAll('.form-restore-user').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const userName = form.dataset.userName || 'akun ini';
                            const userRole = form.dataset.userRole || 'user';
                            const modalEl = document.getElementById('restore-users-modal');

                            confirmFormSubmit(form, {
                                target: modalEl || document.body,
                                title: `Pulihkan Akun ${userName}?`,
                                text: `Akun dengan role (${userRole}) ini akan dikembalikan ke daftar aktif.`,
                                icon: 'question',
                                confirmColor: '#0d9488',
                                confirmText: 'Ya, Pulihkan!',
                                fallbackText: `Pulihkan Akun ${userName}?`,
                                beforeSubmit: () => {
                                    window.dispatchEvent(new CustomEvent('close-restore-users-modal'));
                                }
                            });
                        });
                    });

                    document.querySelectorAll('.form-approve-member').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const memberName = form.dataset.memberName || 'pendaftar ini';
                            const modalEl = document.getElementById('member-approval-modal');

                            confirmFormSubmit(form, {
                                target: modalEl || document.body,
                                title: `Setujui ${memberName}?`,
                                text: 'Pendaftaran member akan disetujui dan akun diaktifkan.',
                                icon: 'question',
                                confirmColor: '#4f46e5',
                                confirmText: 'Ya, Setujui',
                                fallbackText: `Setujui pendaftaran ${memberName}?`,
                                beforeSubmit: () => {
                                    window.dispatchEvent(new CustomEvent('close-member-approval-modal'));
                                }
                            });
                        });
                    });

                    document.querySelectorAll('.form-reject-member').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const memberName = form.dataset.memberName || 'pendaftar ini';
                            const modalEl = document.getElementById('member-approval-modal');

                            confirmFormSubmit(form, {
                                target: modalEl || document.body,
                                title: `Tolak Pendaftaran ${memberName}?`,
                                text: 'Pendaftaran member ini akan ditolak dan dihapus.',
                                icon: 'warning',
                                confirmColor: '#e11d48',
                                confirmText: 'Ya, Tolak',
                                fallbackText: `Tolak pendaftaran ${memberName}?`,
                                beforeSubmit: () => {
                                    window.dispatchEvent(new CustomEvent('close-member-approval-modal'));
                                }
                            });
                        });
                    });
                }

                async function performLiveSearch(customUrl = null) {
                    if (!searchForm || !searchInput) return;

                    if (window.__usersSearchController) {
                        window.__usersSearchController.abort();
                    }
                    window.__usersSearchController = new AbortController();

                    const url = customUrl
                        ? new URL(customUrl, window.location.origin)
                        : new URL(searchForm.action, window.location.origin);

                    if (!customUrl) {
                        const currentTab = tabInput ? tabInput.value : 'staff';
                        const keyword = searchInput.value.trim();

                        url.searchParams.set('tab', currentTab);
                        if (keyword) {
                            url.searchParams.set('search', keyword);
                        } else {
                            url.searchParams.delete('search');
                        }
                    }

                    const activeKeyword = url.searchParams.get('search') || '';
                    if (resetBtn) {
                        resetBtn.style.display = activeKeyword !== '' ? 'inline-flex' : 'none';
                    }

                    window.history.replaceState({}, '', url.toString());

                    try {
                        const response = await fetch(url.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: window.__usersSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');

                        const newContainer = doc.getElementById('users-table-container');
                        const currentContainer = document.getElementById('users-table-container');
                        if (newContainer && currentContainer) {
                            currentContainer.innerHTML = newContainer.innerHTML;
                        }

                        const newStaffBadge = doc.getElementById('badge-staff-total');
                        const currentStaffBadge = document.getElementById('badge-staff-total');
                        if (newStaffBadge && currentStaffBadge) {
                            currentStaffBadge.textContent = newStaffBadge.textContent;
                        }

                        const newMemberBadge = doc.getElementById('badge-member-total');
                        const currentMemberBadge = document.getElementById('badge-member-total');
                        if (newMemberBadge && currentMemberBadge) {
                            currentMemberBadge.textContent = newMemberBadge.textContent;
                        }

                        bindActionForms();
                    } catch (err) {
                        if (err.name !== 'AbortError') console.error(err);
                    }
                }

                if (searchForm && !searchForm.dataset.searchBound) {
                    searchForm.dataset.searchBound = '1';
                    searchForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        clearTimeout(window.__usersSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__usersSearchTimer);
                        window.__usersSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                if (resetBtn && !resetBtn.dataset.resetBound) {
                    resetBtn.dataset.resetBound = '1';
                    resetBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        clearTimeout(window.__usersSearchTimer);
                        if (searchInput) searchInput.value = '';
                        performLiveSearch();
                        if (searchInput) searchInput.focus();
                    });
                }

                bindActionForms();

                const flashToken = @json($flashToken);
                const successEl = document.querySelector('[data-flash-alert="1"].bg-emerald-50\\/90');
                const flashSuccess = successEl ? successEl.textContent.replace('✓', '').trim() : @json($successMessage);
                if (flashSuccess) {
                    showFlashOnce(flashToken, flashSuccess, 'Berhasil!', 'success', '#4f46e5');
                }

                const errorEl = document.querySelector('[data-flash-alert="1"].bg-rose-50\\/90');
                const flashError = errorEl ? errorEl.textContent.trim() : @json($errorMessage);
                if (flashError) {
                    showFlashOnce(flashToken, flashError, 'Gagal!', 'error', '#e11d48');
                }
            }

            document.addEventListener('turbo:load', initAdminUsersPage);
            document.addEventListener('DOMContentLoaded', initAdminUsersPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>
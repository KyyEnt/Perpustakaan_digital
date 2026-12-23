<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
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

        .master-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .master-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .master-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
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

    <!-- Tombol aksi di kanan topbar -->
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Tombol Pop-up Persetujuan Member -->
            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-member-approval-modal'))"
                class="inline-flex items-center gap-2 rounded-full bg-amber-500 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-amber-600 active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Persetujuan Member</span>
                @if(isset($pendingCount) && $pendingCount > 0)
                    <span class="rounded-full bg-white/25 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $pendingCount }}
                    </span>
                @endif
            </button>

            <!-- Tombol Pop-up Pulihkan Akun -->
            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-restore-users-modal'))"
                title="Arsip / Pulihkan Akun"
                aria-label="Arsip / Pulihkan Akun"
                class="inline-flex items-center gap-1.5 rounded-full bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-teal-700 active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
                @if($trashedTotal > 0)
                    <span class="rounded-full bg-white/25 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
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
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-persetujuan-member-title"
    >
        <div class="master-glass-card w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-persetujuan-member-title" class="text-base font-bold text-neutral-950">
                            Persetujuan Pendaftaran Member
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Pendaftaran member baru (status pending) yang menunggu tinjauan dan persetujuan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/80 border border-neutral-300/90 px-4 py-2.5">
                    <span class="text-xs font-semibold text-neutral-900 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Ringkasan Pendaftaran Menunggu
                    </span>
                    <span class="text-xs font-mono font-bold text-neutral-950 bg-white px-3 py-1 rounded-full border border-neutral-300">
                        {{ $pendingList->count() }} Pendaftar
                    </span>
                </div>

                @forelse($pendingList as $reg)
                    @php
                        $regTelp = $reg->member?->no_telp ?? null;
                        $regAlamat = $reg->member?->alamat ?? null;
                        $regNoKartu = $reg->member?->no_kartu_member ?? null;
                    @endphp
                    <div class="rounded-2xl border border-neutral-300/90 bg-white/75 p-4 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-neutral-950">{{ $reg->nama }}</span>
                                @if ($regNoKartu)
                                    <span class="font-mono text-[10px] font-semibold text-neutral-700 bg-white px-2 py-0.5 rounded-full border border-neutral-300">
                                        {{ $regNoKartu }}
                                    </span>
                                @endif
                            </div>
                            <span class="rounded-full bg-amber-100 border border-amber-300 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900">
                                Menunggu Persetujuan
                            </span>
                        </div>

                        <p class="text-neutral-700">
                            Email: <strong class="text-neutral-950">{{ $reg->email }}</strong>
                            @if ($regTelp)
                                <span class="font-mono text-neutral-600">({{ $regTelp }})</span>
                            @endif
                        </p>

                        @if ($regAlamat)
                            <p class="text-neutral-700">
                                Alamat: <span class="font-semibold text-neutral-900">{{ $regAlamat }}</span>
                            </p>
                        @endif

                        <div class="pt-1 flex justify-end gap-2">
                            <form action="{{ route('admin.member.approve', $reg->id) }}"
                                  method="POST"
                                  class="inline form-approve-member"
                                  data-member-name="{{ $reg->nama }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-4 py-1.5 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer">
                                    <span>Setujui</span>
                                </button>
                            </form>
                            <form action="{{ route('admin.member.reject', $reg->id) }}"
                                  method="POST"
                                  class="inline form-reject-member"
                                  data-member-name="{{ $reg->nama }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full bg-white border border-neutral-400 px-4 py-1.5 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 transition cursor-pointer">
                                    <span>Tolak</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-neutral-300/90 bg-white/65 p-6 text-center text-xs text-neutral-600">
                        Tidak ada pendaftaran baru yang menunggu persetujuan.
                    </div>
                @endforelse
            </div>

            <div class="shrink-0 flex flex-wrap items-center justify-end gap-2 border-t border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Pop-up Modal: Pulihkan Akun -->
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
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-restore-users-title"
    >
        <div class="master-glass-card w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-restore-users-title" class="text-base font-bold text-neutral-950">
                            {{ $isAdmin ? 'Arsip & Pemulihan Akun (Petugas & Member)' : 'Arsip & Pemulihan Akun (Member)' }}
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            {{ $isAdmin
                                ? 'Akun petugas atau member yang telah dihapus (soft delete) dan dapat dipulihkan.'
                                : 'Akun member yang telah dihapus (soft delete) dan dapat dipulihkan.' }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/80 border border-neutral-300/90 px-4 py-2.5">
                    <span class="text-xs font-semibold text-neutral-900 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                        Ringkasan Akun Terarsip
                    </span>
                    <span class="text-xs font-mono font-bold text-neutral-950 bg-white px-3 py-1 rounded-full border border-neutral-300">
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
                    <div class="rounded-2xl border border-neutral-300/90 bg-white/75 p-4 transition hover:bg-white/95">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-xs font-bold text-white">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-neutral-950 truncate">{{ $trashed->nama ?? '-' }}</span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $trashedRole === 'petugas' ? 'bg-neutral-950 text-white' : 'bg-teal-100 text-teal-900 border border-teal-300' }}">
                                            {{ $trashedRole }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-neutral-700">
                                        <span class="truncate">{{ $trashed->email ?? '-' }}</span>

                                        @if ($trashed->member?->no_kartu_member)
                                            <span class="font-mono text-[11px] font-semibold text-neutral-800 bg-white px-2 py-0.5 rounded-full border border-neutral-300">
                                                {{ $trashed->member->no_kartu_member }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-[11px] text-neutral-600 pt-0.5">
                                        Diarsipkan: <strong class="font-semibold text-neutral-900">{{ $trashed->deleted_at?->format('d/m/Y H:i') ?? '-' }}</strong>
                                    </p>
                                </div>
                            </div>

                            <div class="flex sm:justify-end shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-neutral-200">
                                @if ($canRestore)
                                    <form action="{{ route('admin.users.restore', $trashed->id) }}"
                                          method="POST"
                                          class="inline form-restore-user"
                                          data-user-name="{{ $trashed->nama ?? 'akun ini' }}"
                                          data-user-role="{{ $trashedRole }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-full bg-teal-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-teal-700 active:scale-[0.99] transition cursor-pointer">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                            </svg>
                                            <span>Pulihkan</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-neutral-200 px-3 py-1 text-xs font-semibold text-neutral-500 cursor-not-allowed">
                                        Terkunci
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-neutral-300/90 bg-white/65 p-6 text-center text-xs text-neutral-600">
                        {{ $isAdmin
                            ? 'Tidak ada akun petugas atau member yang terhapus.'
                            : 'Tidak ada akun member yang terhapus.' }}
                    </div>
                @endforelse

                @if ($trashedSource instanceof \Illuminate\Pagination\AbstractPaginator && $trashedSource->hasPages())
                    <div class="pt-1">{{ $trashedSource->links() }}</div>
                @endif
            </div>

            <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <span class="text-[11px] text-neutral-600">
                    Akun yang dipulihkan akan langsung aktif kembali.
                </span>
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <div class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div data-flash-alert="1" class="master-glass-card flex items-center gap-3 p-4 rounded-2xl border-emerald-500/50 text-emerald-900 text-xs sm:text-sm">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            @if ($errorMessage)
                <div data-flash-alert="1" class="master-glass-card p-4 rounded-2xl border-rose-500/50 text-rose-900 text-xs sm:text-sm">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="master-glass-card rounded-2xl overflow-hidden text-neutral-950">
                <div class="p-4 sm:p-6 space-y-4">
                    <!-- Bagian atas tabel -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <form id="form-search-users" method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2">
                            <input type="hidden" id="input-tab-users" name="tab" value="{{ $tab }}">
                            <div class="relative w-full sm:w-80">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                                </svg>
                                <input
                                    id="input-search-users"
                                    type="text"
                                    name="search"
                                    value="{{ $search }}"
                                    placeholder="Cari nama, email, no. kartu, atau telp..."
                                    class="master-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                                    autocomplete="off"
                                />
                            </div>
                            <button id="btn-search-users" type="submit" class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition justify-center shrink-0 cursor-pointer">
                                Cari
                            </button>
                            <a
                                id="btn-reset-search-users"
                                href="{{ route('admin.users.index', ['tab' => $tab]) }}"
                                style="display: {{ $search !== '' ? 'inline-flex' : 'none' }};"
                                class="items-center justify-center px-4 py-2 rounded-full bg-white border border-neutral-400 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 transition shrink-0"
                            >
                                Reset
                            </a>
                        </form>

                        @if ($isAdmin && $tab === 'staff')
                            <a
                                href="{{ route('admin.users.staff.create') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition shrink-0"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Petugas</span>
                            </a>
                        @else
                            <a
                                href="{{ route('admin.users.create-member') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition shrink-0"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Member</span>
                            </a>
                        @endif
                    </div>

                    <div id="users-table-container" class="space-y-4">
                        @if ($isAdmin && $tab === 'staff')
                            <!-- Tabel Staff (Hanya Admin) -->
                            <div class="overflow-x-auto rounded-xl border border-neutral-300/90 bg-white/75">
                                <table class="min-w-full divide-y divide-neutral-300 text-sm">
                                    <thead class="bg-neutral-100/90 text-neutral-700 text-xs font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Nama</th>
                                            <th class="px-4 py-3 text-left">Email</th>
                                            <th class="px-4 py-3 text-left">Role</th>
                                            <th class="px-4 py-3 text-left">Status</th>
                                            <th class="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200/90 bg-white/65">
                                        @forelse ($staffUsers as $user)
                                            @php
                                                $isActive = ($user->status ?? 'active') === 'active';
                                                $roleName = strtolower($user->role->role ?? '');
                                                $isSelf = (int) auth()->id() === (int) $user->id;
                                                $canSoftDelete = $roleName === 'petugas' && ! $isSelf;
                                            @endphp
                                            <tr class="hover:bg-white/95 transition-colors">
                                                <td class="px-4 py-3 font-semibold text-neutral-950">{{ $user->nama }}</td>
                                                <td class="px-4 py-3 text-neutral-700">{{ $user->email }}</td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center rounded-full bg-neutral-950 px-2.5 py-0.5 text-xs font-mono font-semibold text-white uppercase">
                                                        {{ $user->role?->role ?? '-' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isActive ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-rose-100 text-rose-800 border border-rose-300' }}">
                                                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'staff']) }}"
                                                           title="Edit Staff"
                                                           aria-label="Edit Staff"
                                                           class="user-action-btn inline-flex items-center justify-center rounded-full bg-white border border-neutral-400 p-2 text-neutral-800 hover:bg-neutral-100 active:scale-95 transition">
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
                                                                        class="user-action-btn inline-flex items-center justify-center rounded-full bg-rose-50 border border-rose-300 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                    <svg class="anim-user-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                                    </svg>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="inline-flex items-center justify-center rounded-full bg-neutral-100 border border-neutral-300 p-2 text-neutral-400 cursor-not-allowed"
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
                                                <td colspan="5" class="px-4 py-8 text-center text-neutral-500 text-sm">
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
                            <div class="overflow-x-auto rounded-xl border border-neutral-300/90 bg-white/75">
                                <table class="min-w-full divide-y divide-neutral-300 text-sm">
                                    <thead class="bg-neutral-100/90 text-neutral-700 text-xs font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">No. Kartu</th>
                                            <th class="px-4 py-3 text-left">Nama</th>
                                            <th class="px-4 py-3 text-left">Email</th>
                                            <th class="px-4 py-3 text-left">Limit Pinjam</th>
                                            <th class="px-4 py-3 text-left">Status</th>
                                            <th class="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200/90 bg-white/65">
                                        @forelse ($memberUsers as $user)
                                            @php
                                                $isActive = ($user->status ?? 'active') === 'active';
                                                $roleName = strtolower($user->role->role ?? 'member');
                                                $isSelf = (int) auth()->id() === (int) $user->id;
                                                $canSoftDelete = $roleName !== 'admin' && ! $isSelf;
                                            @endphp
                                            <tr class="hover:bg-white/95 transition-colors">
                                                <td class="px-4 py-3 font-mono text-xs font-semibold text-neutral-800">
                                                    {{ $user->member?->no_kartu_member ?? '-' }}
                                                </td>
                                                <td class="px-4 py-3 font-semibold text-neutral-950">{{ $user->nama }}</td>
                                                <td class="px-4 py-3 text-neutral-700">{{ $user->email }}</td>
                                                <td class="px-4 py-3 text-neutral-800">
                                                    <strong>{{ $user->member?->limit_pinjam_buku ?? 3 }}</strong> buku
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isActive ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-rose-100 text-rose-800 border border-rose-300' }}">
                                                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <a href="{{ route('admin.users.edit', ['user' => $user, 'type' => 'member']) }}"
                                                           title="Edit Member"
                                                           aria-label="Edit Member"
                                                           class="user-action-btn inline-flex items-center justify-center rounded-full bg-white border border-neutral-400 p-2 text-neutral-800 hover:bg-neutral-100 active:scale-95 transition">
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
                                                                        class="user-action-btn inline-flex items-center justify-center rounded-full bg-rose-50 border border-rose-300 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                    <svg class="anim-user-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                                    </svg>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="inline-flex items-center justify-center rounded-full bg-neutral-100 border border-neutral-300 p-2 text-neutral-400 cursor-not-allowed"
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
                                                <td colspan="6" class="px-4 py-8 text-center text-neutral-500 text-sm">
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

            function showFlashOnce(token, message, title = 'Berhasil!', icon = 'success', confirmColor = '#059669') {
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
                    confirmButtonColor: options.confirmColor || '#0a0a0a',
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
                                confirmColor: '#059669',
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
                const successEl = document.querySelector('[data-flash-alert="1"].border-emerald-500\\/50');
                const flashSuccess = successEl ? successEl.textContent.replace('✓', '').trim() : @json($successMessage);
                if (flashSuccess) {
                    showFlashOnce(flashToken, flashSuccess, 'Berhasil!', 'success', '#059669');
                }

                const errorEl = document.querySelector('[data-flash-alert="1"].border-rose-500\\/50');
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
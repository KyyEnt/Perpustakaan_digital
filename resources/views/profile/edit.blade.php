<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-bold tracking-tight text-slate-900">
                {{ __('Pengaturan Akun') }}
            </h2>
            <p class="text-xs text-slate-500">
                {{ __('Kelola informasi profil, keamanan sandi, dan preferensi akun Anda dalam satu tempat.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-6 max-w-6xl mx-auto" x-data="{ activeTab: 'profile' }">
        
        <!-- Grid Tata Letak Utama -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            
            <!-- Kolom Samping: Kartu Profil & Menu Tab Navigasi -->
            <div class="lg:col-span-1 space-y-4">
                <!-- Kartu Identitas Singkat -->
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                    <div class="flex items-center gap-3.5">
                        <div class="h-12 w-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-bold text-base shadow-md shadow-blue-600/20 shrink-0">
                            {{ mb_strtoupper(mb_substr(Auth::user()->nama ?? Auth::user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 truncate">{{ Auth::user()->nama ?? Auth::user()->name }}</h3>
                            <p class="text-xs text-slate-500 truncate">{{ Auth::user()->email }}</p>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 pt-4 text-xs text-slate-500 space-y-2.5">
                        <p class="flex items-center justify-between">
                            <span class="text-slate-500">Peran Akun:</span>
                            <span class="font-semibold uppercase tracking-wider text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg">
                                {{ Auth::user()->role?->role ?? 'Anggota' }}
                            </span>
                        </p>
                        <p class="flex items-center justify-between">
                            <span class="text-slate-500">Bergabung:</span>
                            <span class="font-medium text-slate-700">{{ Auth::user()->created_at?->format('d M Y') }}</span>
                        </p>
                    </div>
                </div>

                <!-- Menu Navigasi Samping (Tab Switcher) - Anti Animasi Mengganggu -->
                <div class="rounded-3xl border border-slate-200/80 bg-white p-2 shadow-xs space-y-1">
                    <button 
                        @click="activeTab = 'profile'"
                        :class="activeTab === 'profile' ? 'bg-blue-600 text-white shadow-sm font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-xs transition-colors duration-150 focus:outline-none cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Informasi Profil</span>
                    </button>

                    <button 
                        @click="activeTab = 'security'"
                        :class="activeTab === 'security' ? 'bg-blue-600 text-white shadow-sm font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-xs transition-colors duration-150 focus:outline-none cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Keamanan Sandi</span>
                    </button>

                    <button 
                        @click="activeTab = 'danger'"
                        :class="activeTab === 'danger' ? 'bg-rose-600 text-white shadow-sm font-semibold' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-xs transition-colors duration-150 focus:outline-none cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Zona Berbahaya</span>
                    </button>
                </div>
            </div>

            <!-- Kolom Utama: Konten Berdasarkan Tab yang Dipilih -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Tab 1: Informasi Profil -->
                <div x-show="activeTab === 'profile'" class="rounded-3xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                    <div class="border-b border-slate-100 px-6 py-4 bg-slate-50/50 flex items-center gap-3">
                        <div class="h-8 w-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Informasi Profil') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('Perbarui nama dan alamat email akun Anda.') }}</p>
                        </div>
                    </div>
                    <div class="p-6">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <!-- Tab 2: Keamanan Sandi -->
                <div x-show="activeTab === 'security'" x-cloak class="rounded-3xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                    <div class="border-b border-slate-100 px-6 py-4 bg-slate-50/50 flex items-center gap-3">
                        <div class="h-8 w-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Perbarui Kata Sandi') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('Pastikan akun Anda menggunakan kata sandi yang aman.') }}</p>
                        </div>
                    </div>
                    <div class="p-6">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <!-- Tab 3: Hapus Akun (Zona Berbahaya) -->
                <div x-show="activeTab === 'danger'" x-cloak class="rounded-3xl border border-rose-200/60 bg-rose-50/20 shadow-xs overflow-hidden">
                    <div class="border-b border-rose-100 px-6 py-4 bg-rose-50/60 flex items-center gap-3">
                        <div class="h-8 w-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-rose-900">{{ __('Hapus Akun') }}</h3>
                            <p class="text-xs text-rose-600">{{ __('Tindakan permanen yang tidak dapat dibatalkan.') }}</p>
                        </div>
                    </div>
                    <div class="p-6">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
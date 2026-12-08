<section class="space-y-4" x-data="{ confirmingUserDeletion: false }">
    <header>
        <p class="text-xs text-rose-700 leading-relaxed">
            {{ __('Setelah akun Anda dihapus, semua sumber daya dan data di dalamnya akan dihapus secara permanen. Sebelum menghapus akun, silakan unduh data atau informasi apa pun yang ingin Anda simpan.') }}
        </p>
    </header>

    <button
        type="button"
        x-on:click="confirmingUserDeletion = true"
        class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-rose-500 transition cursor-pointer"
    >
        {{ __('Hapus Akun') }}
    </button>

    <!-- Modal Konfirmasi Hapus Akun -->
    <div
        x-show="confirmingUserDeletion"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; background-color: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px);"
        class="flex items-center justify-center p-4"
    >
        <div 
            @click.outside="confirmingUserDeletion = false"
            class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl border border-slate-100 space-y-4"
        >
            <form method="post" action="{{ route('profile.destroy') }}" class="space-y-4">
                @csrf
                @method('delete')

                <h2 class="text-base font-bold text-slate-900">
                    {{ __('Apakah Anda yakin ingin menghapus akun?') }}
                </h2>

                <p class="text-xs text-slate-500 leading-relaxed">
                    {{ __('Setelah akun Anda dihapus, semua sumber daya dan data akan dihapus secara permanen. Masukkan kata sandi Anda untuk mengonfirmasi bahwa Anda ingin menghapus akun secara permanen.') }}
                </p>

                <div>
                    <x-input-label for="password" value="{{ __('Kata Sandi') }}" class="sr-only" />

                    <x-text-input
                        id="password"
                        name="password"
                        type="password"
                        class="mt-1 block w-full rounded-xl border-slate-200 text-xs shadow-xs focus:border-rose-500 focus:ring-rose-500"
                        placeholder="{{ __('Masukkan Kata Sandi') }}"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2 text-xs" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        x-on:click="confirmingUserDeletion = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                    >
                        {{ __('Batal') }}
                    </button>

                    <button
                        type="submit"
                        class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-500 transition cursor-pointer"
                    >
                        {{ __('Hapus Akun Permanen') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
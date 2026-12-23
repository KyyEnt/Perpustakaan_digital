<x-guest-layout>
    <!-- Header Form -->
    <div class="mb-6">
        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-600 mb-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
            </svg>
            <span>{{ __('Pendaftaran Anggota Baru') }}</span>
        </div>
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900">
            {{ __('Create an Account') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-500">
            {{ __('Daftar untuk mengajukan keanggotaan dan mengakses katalog koleksi buku.') }}
        </p>
    </div>

    <!-- Alert Error / Info Umum -->
    <div
        id="register-general-error"
        class="hidden mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700"
        role="alert"
    ></div>

    <div
        id="register-success-alert"
        class="hidden mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-medium text-emerald-700"
        role="status"
    ></div>

    <form id="library-register-form" method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Nama Lengkap (sesuai kolom `nama` pada tabel users) -->
        <div>
            <label for="nama" class="block text-xs font-medium text-slate-600 mb-1.5">
                {{ __('Nama Lengkap') }}
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </span>
                <input
                    id="nama"
                    type="text"
                    name="nama"
                    value="{{ old('nama', old('name')) }}"
                    placeholder="Nama lengkap anggota"
                    required
                    autofocus
                    autocomplete="name"
                    class="block w-full pl-9 pr-3 py-2.5 text-sm rounded-lg border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"
                />
            </div>
            @php $namaError = $errors->first('nama') ?: $errors->first('name'); @endphp
            <p id="error-nama" class="mt-1.5 text-xs text-rose-600 {{ $namaError ? '' : 'hidden' }}">
                {{ $namaError }}
            </p>
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-medium text-slate-600 mb-1.5">
                {{ __('Email') }}
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                    </svg>
                </span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="anggota@perpustakaan.id"
                    required
                    autocomplete="username"
                    class="block w-full pl-9 pr-3 py-2.5 text-sm rounded-lg border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"
                />
            </div>
            <p id="error-email" class="mt-1.5 text-xs text-rose-600 {{ $errors->has('email') ? '' : 'hidden' }}">
                {{ $errors->first('email') }}
            </p>
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-medium text-slate-600 mb-1.5">
                {{ __('Password') }}
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </span>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    required
                    autocomplete="new-password"
                    class="block w-full pl-9 pr-3 py-2.5 text-sm rounded-lg border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"
                />
            </div>
            <p id="error-password" class="mt-1.5 text-xs text-rose-600 {{ $errors->has('password') ? '' : 'hidden' }}">
                {{ $errors->first('password') }}
            </p>
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-medium text-slate-600 mb-1.5">
                {{ __('Confirm Password') }}
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                </span>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    placeholder="Ulangi kata sandi"
                    required
                    autocomplete="new-password"
                    class="block w-full pl-9 pr-3 py-2.5 text-sm rounded-lg border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"
                />
            </div>
            <p id="error-password_confirmation" class="mt-1.5 text-xs text-rose-600 {{ $errors->has('password_confirmation') ? '' : 'hidden' }}">
                {{ $errors->first('password_confirmation') }}
            </p>
        </div>

        <!-- Submit Button -->
        <div class="pt-1.5">
            <button
                id="register-submit-btn"
                type="submit"
                class="w-full py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-semibold shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <span id="register-btn-text">{{ __('Register') }}</span>
            </button>
        </div>

        <!-- Link ke Login -->
        <p class="pt-1 text-xs text-slate-500">
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}" data-auth-switch="login" class="font-semibold text-blue-600 hover:text-blue-700 transition-colors">
                {{ __('Log in') }}
            </a>
        </p>
    </form>

    <!-- Catatan Keanggotaan Singkat -->
    <div class="mt-7 pt-5 border-t border-slate-100 space-y-1">
        <p class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-slate-900 text-white text-[10px]">i</span>
            {{ __('Informasi Keanggotaan Perpustakaan') }}
        </p>
        <p class="text-xs text-slate-400 leading-relaxed">
            {{ __('Setelah mendaftar, akun Anda berstatus menunggu persetujuan admin atau petugas sebelum dapat digunakan.') }}
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('library-register-form');
            if (!form) return;

            const submitBtn = document.getElementById('register-submit-btn');
            const btnText = document.getElementById('register-btn-text');
            const generalError = document.getElementById('register-general-error');
            const successAlert = document.getElementById('register-success-alert');
            const namaError = document.getElementById('error-nama');
            const emailError = document.getElementById('error-email');
            const passwordError = document.getElementById('error-password');
            const confirmError = document.getElementById('error-password_confirmation');
            const caption = document.getElementById('book-caption');

            function resetMessages() {
                generalError.classList.add('hidden');
                generalError.textContent = '';
                successAlert.classList.add('hidden');
                successAlert.textContent = '';
                [namaError, emailError, passwordError, confirmError].forEach((el) => {
                    el.classList.add('hidden');
                    el.textContent = '';
                });
            }

            function restoreButton() {
                submitBtn.disabled = false;
                btnText.textContent = '{{ __('Register') }}';
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                resetMessages();

                submitBtn.disabled = true;
                btnText.textContent = '{{ __('Mendaftarkan akun...') }}';

                const formData = new FormData(form);

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                            'Accept': 'application/json, text/plain, */*',
                        },
                        body: formData,
                        credentials: 'same-origin',
                    });

                    if (response.status === 422) {
                        const data = await response.json();
                        const msgNama = data.errors?.nama?.[0] || data.errors?.name?.[0];
                        if (msgNama) {
                            namaError.textContent = msgNama;
                            namaError.classList.remove('hidden');
                        }
                        if (data.errors?.email?.[0]) {
                            emailError.textContent = data.errors.email[0];
                            emailError.classList.remove('hidden');
                        }
                        if (data.errors?.password?.[0]) {
                            passwordError.textContent = data.errors.password[0];
                            passwordError.classList.remove('hidden');
                        }
                        if (data.errors?.password_confirmation?.[0]) {
                            confirmError.textContent = data.errors.password_confirmation[0];
                            confirmError.classList.remove('hidden');
                        }
                        if (!msgNama && !data.errors?.email && !data.errors?.password && !data.errors?.password_confirmation && data.message) {
                            generalError.textContent = data.message;
                            generalError.classList.remove('hidden');
                        }
                        restoreButton();
                        return;
                    }

                    if (!response.ok) {
                        let errMessage = '{{ __('Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.') }}';
                        try {
                            const errJson = await response.json();
                            if (errJson?.message) errMessage = errJson.message;
                        } catch (_) {}
                        generalError.textContent = errMessage;
                        generalError.classList.remove('hidden');
                        restoreButton();
                        return;
                    }

                    btnText.textContent = '{{ __('Pendaftaran Berhasil!') }}';
                    successAlert.textContent = '{{ __('Pendaftaran berhasil dikirim dan menunggu persetujuan admin atau petugas.') }}';
                    successAlert.classList.remove('hidden');
                    if (caption) {
                        caption.textContent = '{{ __('Menunggu persetujuan admin/petugas...') }}';
                    }

                    setTimeout(() => {
                        window.location.href = "{{ route('login') }}";
                    }, 1000);
                } catch (err) {
                    restoreButton();
                    generalError.textContent = '{{ __('Koneksi terputus saat mengirim pendaftaran. Silakan coba lagi.') }}';
                    generalError.classList.remove('hidden');
                }
            });
        });
    </script>
</x-guest-layout>
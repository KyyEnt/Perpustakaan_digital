<x-guest-layout>
    <!-- Judul Utama -->
    <div class="mb-7">
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900">
            {{ __('Welcome to Library') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-500">
            {{ __('Masuk untuk mengakses koleksi buku dan layanan perpustakaan.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status
        class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-medium text-emerald-700"
        :status="session('status')"
    />

    <!-- Alert Error Umum -->
    <div
        id="login-general-error"
        class="hidden mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700"
        role="alert"
    ></div>

    <form id="library-login-form" method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email -->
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
                    autofocus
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
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-medium text-slate-600">
                    {{ __('Password') }}
                </label>
                @if (Route::has('password.request'))
                    <a
                        href="{{ route('password.request') }}"
                        class="text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors"
                    >
                        {{ __('Forgot password?') }}
                    </a>
                @endif
            </div>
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
                    placeholder="••••••••••"
                    required
                    autocomplete="current-password"
                    class="block w-full pl-9 pr-3 py-2.5 text-sm rounded-lg border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"
                />
            </div>
            <p id="error-password" class="mt-1.5 text-xs text-rose-600 {{ $errors->has('password') ? '' : 'hidden' }}">
                {{ $errors->first('password') }}
            </p>
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-600/20 cursor-pointer"
                >
                <span class="ms-2 text-xs text-slate-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <!-- Tombol Log in -->
        <div class="pt-1">
            <button
                id="login-submit-btn"
                type="submit"
                class="w-full py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-semibold shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <span id="login-btn-text">{{ __('Log in') }}</span>
            </button>
        </div>

        <!-- Link Register -->
        @if (Route::has('register'))
            <p class="pt-1 text-xs text-slate-500">
                {{ __("Don't have an account?") }}
                <a href="{{ route('register') }}" data-auth-switch="register" class="font-semibold text-blue-600 hover:text-blue-700 transition-colors">
                    {{ __('Sign Up!') }}
                </a>
            </p>
        @endif
    </form>

    <!-- Bagian Bantuan Ringkas di Bawah -->
    <div class="mt-8 pt-6 border-t border-slate-100 space-y-1.5">
        <p class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-slate-900 text-white text-[10px]">?</span>
            {{ __('Need help accessing your library account?') }}
        </p>
        <p class="text-xs text-slate-400 leading-relaxed">
            {{ __('Gunakan email anggota atau petugas yang terdaftar. Hubungi pustakawan jika akun belum aktif.') }}
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('library-login-form');
            if (!form || form.dataset.loginBound) return;
            form.dataset.loginBound = '1';

            const submitBtn = document.getElementById('login-submit-btn');
            const btnText = document.getElementById('login-btn-text');
            const generalError = document.getElementById('login-general-error');
            const emailError = document.getElementById('error-email');
            const passwordError = document.getElementById('error-password');
            const book3d = document.getElementById('book-3d');
            const caption = document.getElementById('book-caption');
            const bodyEl = document.getElementById('auth-body');

            function resetErrors() {
                generalError.classList.add('hidden');
                generalError.textContent = '';
                emailError.classList.add('hidden');
                emailError.textContent = '';
                passwordError.classList.add('hidden');
                passwordError.textContent = '';
            }

            function restoreButton() {
                submitBtn.disabled = false;
                btnText.textContent = '{{ __('Log in') }}';
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                resetErrors();

                submitBtn.disabled = true;
                btnText.textContent = '{{ __('Memverifikasi...') }}';

                const formData = new FormData(form);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json, text/plain, */*',
                        },
                        body: formData,
                        credentials: 'same-origin',
                    });

                    if (response.status === 422) {
                        const data = await response.json();
                        if (data.errors?.email?.[0]) {
                            emailError.textContent = data.errors.email[0];
                            emailError.classList.remove('hidden');
                        }
                        if (data.errors?.password?.[0]) {
                            passwordError.textContent = data.errors.password[0];
                            passwordError.classList.remove('hidden');
                        }
                        if (!data.errors?.email && !data.errors?.password && data.message) {
                            generalError.textContent = data.message;
                            generalError.classList.remove('hidden');
                        }
                        restoreButton();
                        return;
                    }

                    // Jika di-redirect kembali ke /login, berarti validasi gagal / status pending atau inactive
                    if (response.redirected && response.url && new URL(response.url).pathname.endsWith('/login')) {
                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const serverEmailErr = doc.getElementById('error-email')?.textContent?.trim();
                        const serverPassErr = doc.getElementById('error-password')?.textContent?.trim();

                        if (serverEmailErr) {
                            emailError.textContent = serverEmailErr;
                            emailError.classList.remove('hidden');
                        }
                        if (serverPassErr) {
                            passwordError.textContent = serverPassErr;
                            passwordError.classList.remove('hidden');
                        }
                        if (!serverEmailErr && !serverPassErr) {
                            generalError.textContent = '{{ __('Akun belum aktif atau kredensial tidak valid.') }}';
                            generalError.classList.remove('hidden');
                        }
                        restoreButton();
                        return;
                    }

                    if (!response.ok && !response.redirected) {
                        let msg = '{{ __('Terjadi kendala saat masuk. Silakan coba lagi.') }}';
                        try {
                            const errData = await response.json();
                            if (errData?.message) msg = errData.message;
                        } catch (_) {}
                        generalError.textContent = msg;
                        generalError.classList.remove('hidden');
                        restoreButton();
                        return;
                    }

                    btnText.textContent = '{{ __('Membuka buku...') }}';
                    if (caption) {
                        caption.textContent = '{{ __('Masuk ke dalam halaman perpustakaan...') }}';
                    }

                    if (book3d) {
                        book3d.classList.add('is-entering');
                    }
                    if (bodyEl) {
                        bodyEl.classList.add('portal-active');
                    }

                    const redirectUrl = response.url && !new URL(response.url).pathname.endsWith('/login')
                        ? response.url
                        : "{{ route('dashboard') }}";

                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 1200);
                } catch (err) {
                    form.submit();
                }
            });
        });
    </script>
</x-guest-layout>
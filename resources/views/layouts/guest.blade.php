@php
    $isRegisterPage = request()->routeIs('register');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Perpustakaan Digital') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --ease-cinematic: cubic-bezier(0.16, 1, 0.3, 1);
                --ease-glide: cubic-bezier(0.22, 1, 0.36, 1);
                --ease-in-out: cubic-bezier(0.65, 0, 0.35, 1);
            }

            /* Latar sama di semua halaman agar tidak ada kedipan putih saat pindah */
            html {
                background: #ffffff;
            }

            .auth-panel {
                will-change: transform, opacity;
            }

            /*
             * Sembunyikan panel sejak awal render jika halaman ini datang dari
             * tombol switch (fallback tanpa View Transitions). Kelas dipasang oleh
             * script kecil di <head>, lalu dilepas setelah animasi masuk dibuat.
             * Ini mencegah panel "berkedip" di posisi akhir sebelum animasi mulai.
             */
            .swap-incoming .auth-panel {
                opacity: 0;
            }

            /* Animasi keluar: hanya transform + opacity (ringan, tanpa blur) */
            .is-leaving .auth-panel {
                transition:
                    transform 0.48s cubic-bezier(0.5, 0, 0.75, 0),
                    opacity 0.4s ease;
            }

            .is-leaving #form-column {
                opacity: 0;
            }

            .is-leaving #visual-column {
                opacity: 0.5;
            }

            /* Garis cahaya sapuan transisi antar halaman (dianimasikan lewat JS) */
            .swap-sweep-line {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                width: 2px;
                z-index: 50;
                pointer-events: none;
                opacity: 0;
                background: linear-gradient(
                    to bottom,
                    transparent 0%,
                    rgba(59, 130, 246, 0.55) 35%,
                    rgba(99, 102, 241, 0.75) 50%,
                    rgba(59, 130, 246, 0.55) 65%,
                    transparent 100%
                );
                box-shadow: 0 0 24px 4px rgba(59, 130, 246, 0.28);
                transform: translate3d(50vw, 0, 0);
                will-change: transform, opacity;
            }

            /*
             * Transisi antar halaman utama (View Transitions lintas dokumen).
             * Di Chrome/Edge/Safari terbaru, browser sendiri yang menggeser
             * kolom form dan kolom buku bertukar posisi dengan mulus.
             * Browser lain otomatis memakai fallback JS di bawah.
             */
            @view-transition {
                navigation: auto;
            }

            @media (min-width: 1024px) {
                #form-column {
                    view-transition-name: auth-form;
                }

                #visual-column {
                    view-transition-name: auth-visual;
                }
            }

            ::view-transition-group(root) {
                animation-duration: 0.45s;
            }

            ::view-transition-group(auth-form),
            ::view-transition-group(auth-visual) {
                animation-duration: 0.95s;
                animation-timing-function: var(--ease-in-out);
            }

            .book-scene {
                perspective: 1500px;
            }

            .book-3d {
                position: relative;
                width: 240px;
                height: 310px;
                transform-style: preserve-3d;
                transform: rotateX(14deg) rotateY(-24deg) rotateZ(2deg);
                animation: bookFloat 4.8s ease-in-out infinite;
                transition: transform 1.2s var(--ease-cinematic), opacity 0.9s ease;
                will-change: transform;
            }

            .mode-register .book-3d:not(.is-entering) {
                animation-name: bookFloatRegister;
            }

            .book-scene:hover .book-3d:not(.is-entering) {
                transform: rotateX(9deg) rotateY(-10deg) translateY(-10px) scale(1.04);
            }

            /* Animasi buku mendekat & kamera masuk ke dalam halaman buku saat sukses login/register */
            .book-3d.is-entering {
                animation: none;
                transform: rotateX(0deg) rotateY(-128deg) translateZ(580px) scale(3.5) !important;
            }

            .book-cover-front,
            .book-spine,
            .book-pages-right {
                position: absolute;
                backface-visibility: hidden;
            }

            .book-cover-front {
                inset: 0;
                border-radius: 6px 18px 18px 6px;
                background: linear-gradient(145deg, #2563eb 0%, #1d4ed8 55%, #1e3a8a 100%);
                transform: translateZ(18px);
                box-shadow:
                    0 25px 50px -12px rgba(15, 23, 42, 0.28),
                    inset 0 1px 1px rgba(255, 255, 255, 0.35);
                overflow: hidden;
            }

            .book-cover-front::before {
                content: "";
                position: absolute;
                top: 0;
                bottom: 0;
                left: 16px;
                width: 2px;
                background: rgba(255, 255, 255, 0.22);
            }

            .book-spine {
                top: 0;
                left: 0;
                width: 36px;
                height: 100%;
                border-radius: 6px 0 0 6px;
                background: linear-gradient(90deg, #1e3a8a 0%, #2563eb 100%);
                transform: rotateY(-90deg) translateZ(18px);
            }

            .book-pages-right {
                top: 6px;
                right: 0;
                width: 32px;
                height: calc(100% - 12px);
                background: repeating-linear-gradient(
                    to right,
                    #f8fafc 0px,
                    #e2e8f0 2px,
                    #ffffff 4px
                );
                transform: rotateY(90deg) translateZ(206px);
                border-radius: 0 4px 4px 0;
            }

            .book-shadow {
                width: 210px;
                height: 36px;
                margin-top: 28px;
                border-radius: 9999px;
                background: radial-gradient(ellipse at center, rgba(30, 58, 138, 0.26) 0%, rgba(15, 23, 42, 0) 72%);
                filter: blur(8px);
                animation: shadowPulse 4.8s ease-in-out infinite;
                transition: opacity 0.6s ease, transform 1s ease;
            }

            .portal-active .book-shadow {
                opacity: 0;
                transform: scale(1.6);
            }

            .book-portal-overlay {
                position: fixed;
                inset: 0;
                z-index: 60;
                pointer-events: none;
                opacity: 0;
                background: radial-gradient(circle at center, #ffffff 0%, #eff6ff 55%, #dbeafe 100%);
                transform: scale(0.88);
                transition: opacity 0.85s ease-in 0.35s, transform 1.25s var(--ease-glide);
            }

            .portal-active .book-portal-overlay {
                opacity: 1;
                transform: scale(1.06);
            }

            @keyframes bookFloat {
                0%, 100% {
                    transform: rotateX(14deg) rotateY(-24deg) rotateZ(2deg) translateY(0px);
                }
                50% {
                    transform: rotateX(16deg) rotateY(-18deg) rotateZ(1deg) translateY(-12px);
                }
            }

            @keyframes bookFloatRegister {
                0%, 100% {
                    transform: rotateX(14deg) rotateY(22deg) rotateZ(-2deg) translateY(0px);
                }
                50% {
                    transform: rotateX(16deg) rotateY(16deg) rotateZ(-1deg) translateY(-12px);
                }
            }

            @keyframes shadowPulse {
                0%, 100% {
                    transform: scale(1);
                    opacity: 0.85;
                }
                50% {
                    transform: scale(0.86);
                    opacity: 0.55;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .auth-panel,
                .swap-sweep-line,
                .book-3d,
                .book-shadow,
                .book-portal-overlay {
                    animation: none !important;
                    transition-duration: 0.2s !important;
                }

                ::view-transition-group(*),
                ::view-transition-old(*),
                ::view-transition-new(*) {
                    animation-duration: 0.01s !important;
                }
            }
        </style>

        <!-- Pasang penanda lebih awal agar tidak ada kedipan saat animasi masuk (fallback) -->
        <script>
            try {
                if (sessionStorage.getItem('perpustakaan_auth_swap') && window.innerWidth >= 1024) {
                    document.documentElement.classList.add('swap-incoming');
                }
            } catch (e) {}
        </script>
    </head>
    <body
        id="auth-body"
        class="{{ $isRegisterPage ? 'mode-register' : 'mode-login' }} font-sans antialiased bg-white text-slate-900 selection:bg-blue-600 selection:text-white overflow-x-hidden"
    >
        <!-- Garis cahaya transisi saat bertukar posisi -->
        <div id="swap-sweep-line" class="swap-sweep-line" aria-hidden="true"></div>

        <!-- Overlay transisi saat layar masuk ke dalam buku -->
        <div id="book-portal-overlay" class="book-portal-overlay flex items-center justify-center" aria-hidden="true">
            <div class="text-center space-y-2">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">
                    {{ __('Membuka Halaman') }}
                </p>
                <p class="text-lg font-bold text-slate-800">
                    {{ config('app.name', 'Perpustakaan Digital') }}
                </p>
            </div>
        </div>

        <div id="auth-grid" class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Kolom Form: kiri saat login, kanan saat register -->
            <div
                id="form-column"
                class="auth-panel {{ $isRegisterPage ? 'lg:order-2' : 'lg:order-1' }} lg:col-span-5 xl:col-span-5 flex flex-col justify-between px-6 py-8 sm:px-12 lg:px-14 bg-white"
            >
                <div class="flex items-center justify-between">
                    <a href="/" class="inline-flex items-center gap-2.5 group">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <x-application-logo class="w-5 h-5 fill-current" />
                        </div>
                        <span class="text-sm font-bold tracking-tight text-slate-900">
                            {{ config('app.name', 'Perpustakaan Digital') }}
                        </span>
                    </a>

                    <a href="/" class="text-xs font-medium text-slate-500 hover:text-blue-600 transition-colors">
                        &larr; {{ __('Beranda') }}
                    </a>
                </div>

                <main class="w-full max-w-sm mx-auto my-8">
                    {{ $slot }}
                </main>

                <footer class="text-xs text-slate-400 flex items-center justify-between">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Perpustakaan Digital') }}</span>
                    <span>{{ __('Katalog & Literasi') }}</span>
                </footer>
            </div>

            <!-- Kolom Konten 3D Buku: kanan saat login, kiri saat register -->
            <div
                id="visual-column"
                class="auth-panel {{ $isRegisterPage ? 'lg:order-1' : 'lg:order-2' }} hidden lg:flex lg:col-span-7 xl:col-span-7 p-4 lg:p-6 bg-slate-100/70"
            >
                <div class="relative w-full h-full rounded-[2.75rem] bg-gradient-to-br from-slate-100 via-blue-50/70 to-indigo-100/80 border border-slate-200/70 flex flex-col items-center justify-center overflow-hidden">
                    <div class="pointer-events-none absolute w-80 h-80 rounded-full bg-blue-400/15 blur-3xl"></div>

                    <div class="book-scene relative z-10 flex flex-col items-center">
                        <div id="book-3d" class="book-3d">
                            <div class="book-cover-front p-6 flex flex-col justify-between text-white">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-blue-100/90">
                                        E-Library
                                    </span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-300/90"></span>
                                </div>

                                <div class="space-y-2">
                                    <div class="w-10 h-1 rounded-full bg-amber-300"></div>
                                    <h2 class="text-xl font-bold leading-snug tracking-tight">
                                        {{ config('app.name', 'Perpustakaan Digital') }}
                                    </h2>
                                    <p class="text-xs text-blue-100/80 leading-relaxed">
                                        {{ $isRegisterPage
                                            ? __('Bergabung dan bangun koleksi bacaan digital Anda.')
                                            : __('Jelajahi koleksi buku, jurnal, dan referensi digital.') }}
                                    </p>
                                </div>

                                <div class="pt-3 border-t border-white/15 flex items-center justify-between text-[11px] text-blue-100/80">
                                    <span>{{ $isRegisterPage ? __('Keanggotaan Baru') : __('Koleksi Terbuka') }}</span>
                                    <span>&rarr;</span>
                                </div>
                            </div>

                            <div class="book-spine"></div>
                            <div class="book-pages-right"></div>
                        </div>

                        <div class="book-shadow"></div>
                    </div>

                    <div class="relative z-10 mt-6 text-center max-w-xs">
                        <p id="book-caption" class="text-xs font-medium text-slate-500">
                            {{ $isRegisterPage
                                ? __('Buat akun anggota untuk mulai meminjam buku')
                                : __('Masuk untuk membuka ruang baca & katalog buku') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const root = document.documentElement;
                const bodyEl = document.getElementById('auth-body');
                const formCol = document.getElementById('form-column');
                const visualCol = document.getElementById('visual-column');
                const sweepLine = document.getElementById('swap-sweep-line');
                const SWAP_KEY = 'perpustakaan_auth_swap';
                const EASE_OUT = 'cubic-bezier(0.16, 1, 0.3, 1)';

                const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const isDesktop = () => window.innerWidth >= 1024;

                // Jika browser mendukung View Transitions lintas dokumen, biarkan browser
                // yang menganimasikan perpindahan (lihat @view-transition di CSS).
                const supportsCrossDocVT = 'CSSViewTransitionRule' in window;

                const safeStorage = {
                    get(key) {
                        try { return sessionStorage.getItem(key); } catch (e) { return null; }
                    },
                    set(key, value) {
                        try { sessionStorage.setItem(key, value); } catch (e) {}
                    },
                    remove(key) {
                        try { sessionStorage.removeItem(key); } catch (e) {}
                    },
                };

                const play = (el, keyframes, options) => {
                    const anim = el.animate(keyframes, { fill: 'both', easing: EASE_OUT, ...options });
                    anim.finished.then(() => anim.cancel()).catch(() => {});
                    return anim;
                };

                // 1. Masuk halus saat halaman baru tiba dari tombol switch (fallback)
                const incomingSwap = safeStorage.get(SWAP_KEY);
                if (incomingSwap) {
                    safeStorage.remove(SWAP_KEY);
                }

                if (incomingSwap && formCol && visualCol && isDesktop() && !prefersReduced) {
                    const toRegister = incomingSwap === 'to-register';
                    const travel = Math.min(window.innerWidth * 0.14, 190);

                    // Arah gerak dilanjutkan dari animasi keluar (tidak berbalik arah):
                    // ke register -> form bergerak ke kanan, buku bergerak ke kiri.
                    const fromForm = toRegister ? -travel : travel;
                    const fromVisual = toRegister ? travel : -travel;

                    play(
                        formCol,
                        [
                            { opacity: 0, transform: `translate3d(${fromForm}px, 0, 0)` },
                            { opacity: 1, offset: 0.6 },
                            { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                        ],
                        { duration: 950 }
                    );

                    play(
                        visualCol,
                        [
                            { opacity: 0.55, transform: `translate3d(${fromVisual}px, 0, 0) scale(0.98)` },
                            { opacity: 1, transform: 'translate3d(0, 0, 0) scale(1)' },
                        ],
                        { duration: 1050 }
                    );

                    if (sweepLine) {
                        sweepLine.animate(
                            [
                                {
                                    opacity: 0,
                                    transform: `translate3d(${toRegister ? '18vw' : '82vw'}, 0, 0) scaleY(0.7)`,
                                },
                                { opacity: 0.9, offset: 0.4 },
                                {
                                    opacity: 0,
                                    transform: `translate3d(${toRegister ? '82vw' : '18vw'}, 0, 0) scaleY(1)`,
                                },
                            ],
                            { duration: 1000, easing: EASE_OUT }
                        );
                    }
                }

                // Animasi sudah dibuat (keyframe awal opacity 0), aman melepas penyembunyi awal
                root.classList.remove('swap-incoming');

                // 2. Keluar halus sebelum navigasi (hanya fallback desktop)
                let isLeaving = false;

                document.querySelectorAll('a[data-auth-switch]').forEach((link) => {
                    link.addEventListener('click', (e) => {
                        const targetUrl = link.getAttribute('href');

                        if (
                            !targetUrl ||
                            e.defaultPrevented ||
                            e.button !== 0 ||
                            e.metaKey || e.ctrlKey || e.shiftKey || e.altKey
                        ) {
                            return;
                        }

                        // Browser menangani transisinya, atau perangkat tidak butuh animasi
                        if (supportsCrossDocVT || prefersReduced || !isDesktop() || !formCol || !visualCol) {
                            return;
                        }

                        e.preventDefault();
                        if (isLeaving) {
                            return;
                        }
                        isLeaving = true;

                        const isGoingToRegister = link.dataset.authSwitch === 'register';
                        safeStorage.set(SWAP_KEY, isGoingToRegister ? 'to-register' : 'to-login');

                        const outDist = Math.min(window.innerWidth * 0.14, 190);
                        bodyEl.classList.add('is-leaving');
                        formCol.style.transform = `translate3d(${isGoingToRegister ? outDist : -outDist}px, 0, 0)`;
                        visualCol.style.transform = `translate3d(${isGoingToRegister ? -outDist : outDist}px, 0, 0)`;

                        setTimeout(() => {
                            window.location.href = targetUrl;
                        }, 460);
                    });
                });

                // 3. Pulihkan tampilan jika pengguna menekan tombol Back (bfcache)
                window.addEventListener('pageshow', (e) => {
                    if (!e.persisted) {
                        return;
                    }

                    isLeaving = false;
                    bodyEl.classList.remove('is-leaving');
                    [formCol, visualCol].forEach((el) => {
                        if (el) {
                            el.style.transform = '';
                        }
                    });
                });
            });
        </script>
    </body>
</html>
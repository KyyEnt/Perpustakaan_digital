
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

        <!-- SweetAlert2 CDN -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --ease-cinematic: cubic-bezier(0.16, 1, 0.3, 1);
            }

            /*
             * App Shell
             * Tidak menggunakan transform agar modal fixed
             * tetap mengacu pada viewport browser.
             */
            .app-shell {
                opacity: 1;
                transition: opacity 0.75s var(--ease-cinematic);
            }

            /*
             * Animasi masuk halaman.
             * Menggunakan opacity saja agar tidak mengganggu
             * posisi fixed pada modal.
             */
            .app-shell.is-portal-entering {
                opacity: 0;
            }

            @media (prefers-reduced-motion: reduce) {
                .app-shell {
                    transition-duration: 0.2s !important;
                }
            }
        </style>
    </head>

    <body class="font-sans antialiased bg-slate-50 text-slate-800 selection:bg-blue-600 selection:text-white overflow-x-hidden">

        <!-- Background Decoration -->
        <div
            aria-hidden="true"
            class="pointer-events-none fixed inset-x-0 top-0 h-72 bg-gradient-to-b from-blue-500/10 via-indigo-500/5 to-transparent z-0"
        ></div>

        <div id="app-shell" class="app-shell relative z-10 min-h-screen flex flex-col">

            <!-- Navigation -->
            <div class="sticky top-0 z-40 w-full backdrop-blur-md bg-white/85 border-b border-slate-200/80 transition-colors">
                @include('layouts.navigation')
            </div>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white/90 border-b border-slate-200/70">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="text-xl font-bold tracking-tight text-slate-900">
                            {{ $header }}
                        </div>
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1 w-full max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="mt-auto border-t border-slate-200/80 bg-white/90 py-6">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs sm:text-sm text-slate-500">
                    <p>
                        &copy; {{ date('Y') }}
                        {{ config('app.name', 'Perpustakaan Digital') }}.
                        {{ __('Seluruh hak cipta dilindungi.') }}
                    </p>

                    <p class="text-xs text-slate-400">
                        {{ __('Sistem Perpustakaan Digital & Katalog') }}
                    </p>
                </div>
            </footer>

        </div>

        <!-- Page Transition Script -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const shell = document.getElementById('app-shell');

                if (!shell) return;

                const cameFromAuth =
                    sessionStorage.getItem('perpustakaan_auth_swap') !== null ||
                    document.referrer.includes('/login') ||
                    document.referrer.includes('/register');

                if (cameFromAuth) {
                    sessionStorage.removeItem('perpustakaan_auth_swap');

                    shell.style.transition = 'none';
                    shell.classList.add('is-portal-entering');

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            shell.style.transition = '';
                            shell.classList.remove('is-portal-entering');
                        });
                    });
                }
            });
        </script>

    </body>
</html>

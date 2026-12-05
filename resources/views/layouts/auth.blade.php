<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Autentikasi') &mdash; {{ config('app.name', 'Flips Hotel') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:300,400,500,600,700" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <style type="text/tailwindcss">
            @theme {
                --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
                --color-palatin: #cb8670;
                --color-palatin-dark: #b5705a;
                --color-palatin-ink: #0f0f10;
            }
        </style>
    @endif

    <style>
        .palatin-backdrop {
            background-color: #141416;
            background-image:
                radial-gradient(circle at 20% 20%, rgba(203, 134, 112, 0.18), transparent 45%),
                radial-gradient(circle at 80% 80%, rgba(203, 134, 112, 0.14), transparent 50%),
                linear-gradient(160deg, #1b1918 0%, #111214 55%, #171618 100%);
        }
    </style>
</head>
<body class="palatin-backdrop min-h-screen flex flex-col font-sans text-white antialiased selection:bg-[#cb8670]/30 selection:text-white">
    {{-- Top Navbar (The Palatin Style) --}}
    <header class="w-full border-b border-[#cb8670]/45 bg-[#0c0c0d]/95">
        <div class="mx-auto flex h-18 max-w-6xl items-center justify-between px-5 sm:px-8">
            {{-- Geometric Diamond Brand Logo --}}
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 focus:outline-none">
                <svg class="h-8 w-10 text-[#cb8670] transition group-hover:opacity-90" viewBox="0 0 44 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="7" y="7" width="16" height="16" transform="rotate(45 15 15)" />
                    <rect x="17" y="7" width="16" height="16" transform="rotate(45 25 15)" />
                </svg>
                <span class="text-lg font-light tracking-wide text-white sm:text-xl">
                    {{ config('app.name', 'Flips Hotel') }}
                </span>
            </a>

            {{-- Simple Navigation --}}
            <nav class="flex items-center gap-1 sm:gap-2 text-sm">
                <a href="{{ route('home') }}"
                   class="hidden sm:inline-block px-4 py-2 font-normal text-neutral-300 transition hover:text-white">
                    Beranda
                </a>
                <a href="{{ route('login') }}"
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('login') ? 'bg-[#cb8670] text-white' : 'text-neutral-300 hover:text-white' }}">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('register') ? 'bg-[#cb8670] text-white' : 'text-neutral-300 hover:text-white' }}">
                    Daftar
                </a>
            </nav>
        </div>
    </header>

    {{-- Centered Framed Card --}}
    <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full max-w-md border border-[#cb8670]/60 bg-[#0d0d0e]/80 p-8 sm:p-10 shadow-[0_20px_60px_rgba(0,0,0,0.45)] backdrop-blur-sm">
            {{-- Signature Centered Copper Hairline --}}
            <div class="mx-auto mb-5 h-[2px] w-12 bg-[#cb8670]"></div>

            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="mb-6 border border-emerald-400/40 bg-emerald-950/60 px-4 py-3 text-sm text-emerald-200" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('status'))
                <div class="mb-6 border border-sky-400/40 bg-sky-950/60 px-4 py-3 text-sm text-sky-200" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 border border-rose-400/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-200" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    {{-- Minimal Footer --}}
    <footer class="py-5 text-center text-xs text-neutral-500">
        &copy; {{ date('Y') }} {{ config('app.name', 'Flips Hotel') }}
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.getAttribute('data-password-toggle');
                    const input = document.getElementById(targetId);
                    if (!input) return;

                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';

                    const eyeOpen = button.querySelector('[data-eye-open]');
                    const eyeClosed = button.querySelector('[data-eye-closed]');
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.classList.toggle('hidden', isPassword);
                        eyeClosed.classList.toggle('hidden', !isPassword);
                    }
                    button.setAttribute('aria-pressed', String(isPassword));
                });
            });

            document.querySelectorAll('form[data-auth-form]').forEach((form) => {
                form.addEventListener('submit', () => {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (!submitBtn || submitBtn.disabled) return;
                    submitBtn.disabled = true;
                    const defaultLabel = submitBtn.querySelector('[data-submit-label]');
                    const loadingLabel = submitBtn.querySelector('[data-submit-loading]');
                    if (defaultLabel && loadingLabel) {
                        defaultLabel.classList.add('hidden');
                        loadingLabel.classList.remove('hidden');
                        loadingLabel.classList.add('inline-flex');
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>

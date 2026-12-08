<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Autentikasi') &mdash; {{ config('app.name', 'Flips Hotel') }}</title>

    @include('layouts.partials.styles', ['withBackdrop' => true])
</head>
<body class="palatin-backdrop min-h-screen flex flex-col font-sans text-white antialiased selection:bg-palatin/30 selection:text-white">
    {{-- Top Navbar (The Palatin Style) --}}
    <header class="w-full border-b border-palatin/45 bg-palatin-bg-dark/95">
        <div class="mx-auto flex h-18 max-w-6xl items-center justify-between px-5 sm:px-8">
            {{-- Geometric Diamond Brand Logo --}}
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 focus:outline-none">
                <svg class="h-8 w-10 text-palatin transition group-hover:opacity-90" viewBox="0 0 44 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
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
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('login') ? 'bg-palatin text-white' : 'text-neutral-300 hover:text-white' }}">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('register') ? 'bg-palatin text-white' : 'text-neutral-300 hover:text-white' }}">
                    Daftar
                </a>
            </nav>
        </div>
    </header>

    {{-- Centered Framed Card --}}
    <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full max-w-md border border-palatin/60 bg-palatin-bg-elevated/80 p-8 sm:p-10 shadow-[0_20px_60px_rgba(0,0,0,0.45)] backdrop-blur-sm">
            {{-- Signature Centered Copper Hairline --}}
            <div class="mx-auto mb-5 h-[2px] w-12 bg-palatin"></div>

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

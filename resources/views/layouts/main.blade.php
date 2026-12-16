<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Beranda') &mdash; {{ config('app.name', 'Flips Hotel') }}</title>

    @include('layouts.partials.styles')
</head>
<body class="min-h-screen flex flex-col bg-palatin-bg-light font-sans text-palatin-text-dark antialiased selection:bg-palatin/25 selection:text-palatin-text-dark">
    {{-- Sticky Top Navbar (The Palatin Style) --}}
    <header class="sticky top-0 z-50 w-full border-b border-palatin/45 bg-palatin-dark/95 text-white backdrop-blur-sm">
        <div class="mx-auto flex h-20 max-w-6xl items-center justify-between px-5 sm:px-8">
            {{-- Brand --}}
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 focus:outline-none">
                <svg class="h-8 w-10 text-palatin transition group-hover:opacity-90" viewBox="0 0 44 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="7" y="7" width="16" height="16" transform="rotate(45 15 15)" />
                    <rect x="17" y="7" width="16" height="16" transform="rotate(45 25 15)" />
                </svg>
                <span class="text-lg font-light tracking-wide text-white sm:text-xl">
                    {{ config('app.name', 'Flips Hotel') }}
                </span>
            </a>

            {{-- Desktop Center Nav --}}
            <nav class="hidden lg:flex items-center gap-1 text-sm">
                <a href="{{ route('home') }}"
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('home') ? 'bg-palatin text-white' : 'text-neutral-300 hover:text-white' }}">
                    Beranda
                </a>
                <a href="{{ route('home') }}#tentang" class="px-4 py-2 text-neutral-300 transition hover:text-white">
                    Tentang
                </a>
                <a href="{{ route('rooms.index') }}"
                   class="px-4 py-2 font-medium transition {{ request()->routeIs('rooms.*') ? 'bg-palatin text-white' : 'text-neutral-300 hover:text-white' }}">
                    Kamar
                </a>
                <a href="{{ route('home') }}#fasilitas" class="px-4 py-2 text-neutral-300 transition hover:text-white">
                    Fasilitas
                </a>
                <a href="{{ route('home') }}#kontak" class="px-4 py-2 text-neutral-300 transition hover:text-white">
                    Kontak
                </a>
            </nav>

            {{-- Desktop Right Auth / CTA --}}
            <div class="hidden lg:flex items-center gap-3 text-sm">
                @auth
                    <span class="text-neutral-300">
                        Halo, <strong class="font-medium text-white">{{ auth()->user()->name }}</strong>
                    </span>
                    @if (Route::has(auth()->user()->dashboardRouteName()))
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}"
                           class="border border-palatin/60 px-4 py-2 font-medium text-palatin transition hover:bg-palatin-button-light hover:text-white">
                            Dashboard
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="bg-palatin-button-light px-4 py-2 font-medium text-white transition hover:bg-palatin-button-dark">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="px-3.5 py-2 text-neutral-200 transition hover:text-palatin">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="bg-palatin-button-light px-5 py-2.5 font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Buat Reservasi
                    </a>
                @endauth
            </div>

            {{-- Mobile Menu Toggle --}}
            <button
                type="button"
                id="mobile-menu-toggle"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                class="inline-flex lg:hidden items-center justify-center border border-white/15 p-2 text-neutral-200 transition hover:border-palatin hover:text-white"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
        </div>

        {{-- Mobile Dropdown Nav --}}
        <div id="mobile-menu" class="hidden lg:hidden border-t border-white/10 bg-palatin-dark px-5 pb-5 pt-3">
            <nav class="flex flex-col space-y-1 text-sm">
                <a href="{{ route('home') }}" class="px-3.5 py-2.5 {{ request()->routeIs('home') ? 'bg-palatin font-medium text-white' : 'text-neutral-300 hover:bg-white/5 hover:text-white' }}">Beranda</a>
                <a href="{{ route('home') }}#tentang" class="px-3.5 py-2.5 text-neutral-300 hover:bg-white/5 hover:text-white">Tentang</a>
                <a href="{{ route('rooms.index') }}" class="px-3.5 py-2.5 {{ request()->routeIs('rooms.*') ? 'bg-palatin font-medium text-white' : 'text-neutral-300 hover:bg-white/5 hover:text-white' }}">Kamar</a>
                <a href="{{ route('home') }}#fasilitas" class="px-3.5 py-2.5 text-neutral-300 hover:bg-white/5 hover:text-white">Fasilitas</a>
                <a href="{{ route('home') }}#kontak" class="px-3.5 py-2.5 text-neutral-300 hover:bg-white/5 hover:text-white">Kontak</a>
            </nav>

            <div class="mt-4 flex flex-col gap-2 border-t border-white/10 pt-4 text-sm">
                @auth
                    <p class="px-1 text-xs text-neutral-400">Masuk sebagai <span class="text-white">{{ auth()->user()->name }}</span></p>
                    @if (Route::has(auth()->user()->dashboardRouteName()))
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}"
                           class="border border-palatin/60 px-4 py-2.5 text-center font-medium text-palatin">
                            Dashboard
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full bg-palatin-button-light px-4 py-2.5 font-medium text-white">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="border border-white/15 px-4 py-2.5 text-center text-white">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="bg-palatin-button-light px-4 py-2.5 text-center font-medium text-white">
                        Buat Reservasi
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Main Page Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Minimal Dark Footer --}}
    <footer class="border-t border-palatin/35 bg-palatin-bg-dark2 text-neutral-400">
        <div class="mx-auto max-w-6xl px-5 py-12 sm:px-8">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-3">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                        <svg class="h-7 w-9 text-palatin" viewBox="0 0 44 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="7" y="7" width="16" height="16" transform="rotate(45 15 15)" />
                            <rect x="17" y="7" width="16" height="16" transform="rotate(45 25 15)" />
                        </svg>
                        <span class="text-lg font-light tracking-wide text-white">
                            {{ config('app.name', 'Flips Hotel') }}
                        </span>
                    </a>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-neutral-400">
                        Pengalaman menginap tenang dan modern dengan layanan ramah 24 jam, kamar elegan, serta reservasi yang mudah.
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin">Navigasi</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('home') }}" class="transition hover:text-white">Beranda</a></li>
                        <li><a href="{{ route('home') }}#tentang" class="transition hover:text-white">Tentang Kami</a></li>
                        <li><a href="{{ route('rooms.index') }}" class="transition hover:text-white">Pilihan Kamar</a></li>
                        <li><a href="{{ route('home') }}#fasilitas" class="transition hover:text-white">Fasilitas</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin">Kontak</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li>Parit Tokaya, Kec. Pontianak Sel., Kota Pontianak, Kalimantan Barat 78115</li>
                        <li>Telepon: 0852-8181-7855</li>
                        <li>Email: halo@flipshotel.com</li>
                        <li>Check-in 14:00 &middot; Check-out 12:00</li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-neutral-500 sm:flex-row">
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'Flips Hotel') }}. Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('login') }}" class="transition hover:text-palatin">Masuk</a>
                    <a href="{{ route('register') }}" class="transition hover:text-palatin">Daftar</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.getElementById('mobile-menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            if (toggleBtn && mobileMenu) {
                toggleBtn.addEventListener('click', () => {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    toggleBtn.setAttribute('aria-expanded', String(!isHidden));
                });

                mobileMenu.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.add('hidden');
                        toggleBtn.setAttribute('aria-expanded', 'false');
                    });
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Portal Tamu') &mdash; {{ config('app.name', 'Flips Hotel') }}</title>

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
</head>
<body class="min-h-screen bg-[#faf8f5] font-sans text-[#141416] antialiased selection:bg-[#cb8670]/25 selection:text-[#141416]">
    @php
        $navGroups = [
            [
                'label' => 'Portal Tamu',
                'items' => [
                    [
                        'title' => 'Dashboard',
                        'route' => 'customer.dashboard',
                        'pattern' => 'customer.dashboard',
                        'icon' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
                    ],
                    [
                        'title' => 'Reservasi Saya',
                        'route' => 'customer.bookings.index',
                        'pattern' => 'customer.bookings.*',
                        'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
                    ],
                    [
                        'title' => 'Room Service',
                        'route' => 'customer.room-services.index',
                        'pattern' => 'customer.room-services.*',
                        'icon' => 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0',
                    ],
                ],
            ],
            [
                'label' => 'Akun',
                'items' => [
                    [
                        'title' => 'Edit Profile',
                        'route' => 'customer.profile.edit',
                        'pattern' => 'customer.profile.*',
                        'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
                    ],
                ],
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/60 lg:hidden"></div>

        {{-- Left Dark Onyx Sidebar --}}
        <aside id="customer-sidebar"
               class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-[#cb8670]/30 bg-[#0c0c0d] text-white transition-transform duration-200 lg:static lg:translate-x-0">
            {{-- Brand --}}
            <div class="flex h-20 items-center justify-between border-b border-white/10 px-6">
                <a href="{{ route('customer.dashboard') }}" class="inline-flex items-center gap-3 focus:outline-none">
                    <svg class="h-7 w-9 shrink-0 text-[#cb8670]" viewBox="0 0 44 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="7" y="7" width="16" height="16" transform="rotate(45 15 15)" />
                        <rect x="17" y="7" width="16" height="16" transform="rotate(45 25 15)" />
                    </svg>
                    <div>
                        <span class="block text-base font-light tracking-wide text-white leading-tight">
                            {{ config('app.name', 'Flips Hotel') }}
                        </span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-[#cb8670]">
                            Portal Tamu
                        </span>
                    </div>
                </a>

                <button id="sidebar-close" type="button" aria-label="Tutup menu"
                        class="p-1 text-neutral-400 hover:text-white lg:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.2em] text-neutral-500">
                            {{ $group['label'] }}
                        </p>
                        <ul class="mt-2.5 space-y-1">
                            @foreach ($group['items'] as $item)
                                @php
                                    $routeExists = Route::has($item['route']);
                                    $isActive = $routeExists && request()->routeIs($item['pattern']);
                                @endphp
                                <li>
                                    @if ($routeExists)
                                        <a href="{{ route($item['route']) }}"
                                           class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-[#cb8670] text-white' : 'text-neutral-300 hover:bg-white/[0.06] hover:text-white' }}">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                            </svg>
                                            <span>{{ $item['title'] }}</span>
                                        </a>
                                    @else
                                        <span class="flex items-center justify-between gap-3 px-3 py-2.5 text-sm text-neutral-500 cursor-not-allowed select-none"
                                              title="Fitur belum diaktifkan">
                                            <span class="inline-flex items-center gap-3">
                                                <svg class="h-4 w-4 shrink-0 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                                </svg>
                                                <span>{{ $item['title'] }}</span>
                                            </span>
                                            <span class="border border-white/10 px-1.5 py-0.5 text-[10px] uppercase tracking-wider text-neutral-500">
                                                Segera
                                            </span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar Footer --}}
            <div class="border-t border-white/10 p-4 space-y-2">
                <a href="{{ route('home') }}"
                   class="flex items-center gap-2.5 px-3 py-2 text-xs text-neutral-400 transition hover:bg-white/[0.06] hover:text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    <span>Lihat Beranda &amp; Kamar</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex w-full items-center gap-2.5 px-3 py-2 text-xs text-rose-300 transition hover:bg-rose-500/10 hover:text-rose-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar --}}
            <header class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-neutral-200 bg-white px-5 sm:px-8">
                <div class="flex items-center gap-4">
                    <button id="sidebar-open" type="button" aria-label="Buka menu navigasi"
                            class="border border-neutral-200 p-2 text-neutral-700 hover:border-[#cb8670] hover:text-[#141416] lg:hidden">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-lg font-medium text-[#141416] sm:text-xl">
                            @yield('page_title', 'Dashboard Tamu')
                        </h1>
                        <p class="text-xs text-neutral-500">
                            {{ now()->translatedFormat('l, d F Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:block text-right">
                        <p class="text-sm font-medium text-[#141416]">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-neutral-500">{{ auth()->user()->email }}</p>
                    </div>
                    <span class="border border-[#cb8670]/40 bg-[#cb8670]/15 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#9c5b46]">
                        Tamu
                    </span>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 p-5 sm:p-8">
                @if (session('success'))
                    <div class="mb-6 border-l-4 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 border-l-4 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('customer-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open');
            const closeBtn = document.getElementById('sidebar-close');

            const openSidebar = () => {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
            };

            const closeSidebar = () => {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            };

            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);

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
        });
    </script>
    @stack('scripts')
</body>
</html>

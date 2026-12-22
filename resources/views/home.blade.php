@extends('layouts.main')

@section('title', 'Beranda')

@section('content')
    @php
        $fallbackRooms = collect([
            (object) [
                'name' => 'Deluxe Room',
                'description' => 'Kamar modern bernuansa kayu hangat dengan tempat tidur king-size, pencahayaan lembut, dan jendela panorama kota.',
                'base_price' => 850000,
                'capacity' => 2,
                'image_url' => asset('images/home/room-deluxe.jpg'),
                'facility_names' => ['Wi-Fi Cepat', 'Sarapan', 'Smart TV'],
            ],
            (object) [
                'name' => 'Executive Suite',
                'description' => 'Ruang menginap lebih luas dengan area lounge terpisah, meja kerja ergonomis, dan pemandangan senja yang tenang.',
                'base_price' => 1450000,
                'capacity' => 3,
                'image_url' => asset('images/home/room-suite.jpg'),
                'facility_names' => ['Lounge Area', 'Bathtub', 'Akses Kolam'],
            ],
            (object) [
                'name' => 'Horizon Pool Suite',
                'description' => 'Suite unggulan dengan akses langsung menuju teras kolam renang, ruang santai privat, dan layanan kamar prioritas.',
                'base_price' => 2350000,
                'capacity' => 4,
                'image_url' => asset('images/home/hero-resort.jpg'),
                'facility_names' => ['Akses Kolam', 'Layanan 24 Jam', 'Minibar'],
            ],
        ]);

        $roomsToDisplay = $featuredRoomTypes->isNotEmpty()
            ? $featuredRoomTypes->map(function ($roomType, $index) {
                $defaultImages = [
                    asset('images/home/room-deluxe.jpg'),
                    asset('images/home/room-suite.jpg'),
                    asset('images/home/hero-resort.jpg'),
                ];

                return (object) [
                    'name' => $roomType->name,
                    'description' => $roomType->description ?: 'Kamar nyaman dengan fasilitas lengkap untuk pengalaman menginap terbaik Anda.',
                    'base_price' => (float) $roomType->base_price,
                    'capacity' => (int) $roomType->capacity,
                    'image_url' => $roomType->imageUrl() ?: $defaultImages[$index % count($defaultImages)],
                    'facility_names' => $roomType->facilities->pluck('name')->take(3)->all(),
                ];
            })
            : $fallbackRooms;

        $fallbackFacilities = [
            [
                'name' => 'Kolam Renang Infinity',
                'desc' => 'Kolam renang terbuka dengan dek kayu hangat dan kursi santai untuk melepas penat.',
            ],
            [
                'name' => 'Restoran & Lounge',
                'desc' => 'Hidangan nusantara dan internasional pilihan yang disajikan segar setiap hari.',
            ],
            [
                'name' => 'Layanan Kamar 24 Jam',
                'desc' => 'Staf resepsionis dan room service siap melayani kebutuhan Anda kapan saja.',
            ],
            [
                'name' => 'Wi-Fi Berkecepatan Tinggi',
                'desc' => 'Koneksi internet stabil di seluruh kamar, lounge, dan area kerja hotel.',
            ],
        ];

        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
    @endphp

<div id="hero-scroll-wrapper" class="relative overflow-x-clip">
    {{-- Full-Screen Hero Section (The Palatin Signature) --}}
    <section class="sticky top-0 z-0 flex h-dvh min-h-[480px] w-full items-start overflow-hidden bg-palatin-bg-elevated">
        <img
            src="{{ asset('images/home/hero-resort.jpg') }}"
            alt="{{ config('app.name', 'Flips Hotel') }} Pool Deck"
            class="absolute inset-0 h-full w-full object-cover object-center"
        >

        {{-- Overlay hitam menyeluruh --}}
        <div class="absolute inset-0 bg-black/60"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/30 via-transparent to-black/40"></div>

        {{-- Konten kiri atas --}}
        <div class="relative z-10 mx-auto w-full max-w-6xl px-5 pt-20 sm:px-8 sm:pt-32 lg:pt-40">
            <div id="hero-box" class="max-w-[22rem] origin-top-left text-left text-white will-change-transform min-[420px]:max-w-md sm:max-w-lg">
                <div class="mb-3 h-[2px] w-10 bg-palatin sm:mb-4 sm:w-12"></div>

                <h1 class="text-balance text-[22px] font-light leading-snug tracking-wide text-white min-[420px]:text-2xl sm:text-3xl lg:text-4xl">
                    Tempat Terbaik untuk Dikenang
                </h1>

                <p class="mt-3 text-xs leading-relaxed text-neutral-200 sm:text-sm">
                    Nikmati kenyamanan menginap bernuansa modern dan hangat di {{ config('app.name', 'Flips Hotel') }}. Dirancang untuk perjalanan bisnis maupun liburan santai Anda.
                </p>

                <div class="mt-5 flex flex-col gap-2.5 min-[420px]:flex-row min-[420px]:flex-wrap min-[420px]:items-center sm:mt-6 sm:gap-3">
                    <a href="#kamar"
                    class="inline-block bg-palatin-button-light px-6 py-3 text-center text-xs font-medium tracking-wide text-white transition hover:bg-palatin-button-dark sm:text-sm">
                        Jelajahi Kamar
                    </a>
                    @guest
                        <a href="{{ route('register') }}"
                        class="inline-block border border-white/40 bg-black/25 px-6 py-3 text-center text-xs font-medium tracking-wide text-white transition hover:border-palatin hover:bg-palatin-button-light sm:text-sm">
                            Daftar &amp; Pesan
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    {{-- Floating Horizontal Booking Check Bar --}}
    <section id="cek-kamar"
            class="sticky top-[80px] z-30 w-full border-b border-palatin-dark/30 bg-palatin-bg-light text-palatin-text-dark shadow-sm">
        <form id="availability-bar"
            class="mx-auto grid max-w-6xl grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-4 py-2 sm:px-8 lg:grid-cols-[1.3fr_1fr_auto] lg:gap-0 lg:py-4">

            {{-- Tanggal --}}
            <div class="min-w-0 lg:pr-8">
                <div class="hidden items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-palatin-dark lg:flex">
                    <svg class="h-4 w-4 text-palatin-dark" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M3 10h18M8 3v4M16 3v4"/>
                    </svg>
                    <label for="check_in">Tanggal</label>
                </div>
                <label for="check_in" class="sr-only lg:hidden">Check-In</label>

                <div class="flex items-center gap-1.5 lg:mt-2 lg:gap-3">
                    <input
                        id="check_in"
                        type="date"
                        min="{{ $today }}"
                        value="{{ $today }}"
                        class="w-full min-w-0 border-0 bg-transparent p-0 text-xs font-medium text-palatin-text-dark [color-scheme:light] focus:outline-none focus:ring-0 sm:text-sm lg:text-base"
                    >
                    <span class="text-palatin-dark">→</span>
                    <label for="check_out" class="sr-only">Check-Out</label>
                    <input
                        id="check_out"
                        type="date"
                        min="{{ $tomorrow }}"
                        value="{{ $tomorrow }}"
                        class="w-full min-w-0 border-0 bg-transparent p-0 text-xs font-medium text-palatin-text-dark [color-scheme:light] focus:outline-none focus:ring-0 sm:text-sm lg:text-base"
                    >
                </div>
            </div>

            {{-- Kamar & Tamu --}}
            <div class="col-start-1 row-start-2 lg:col-start-auto lg:row-start-auto lg:border-l lg:border-dotted lg:border-palatin-dark/60 lg:px-8">
                <label for="guests"
                    class="hidden text-[11px] font-semibold uppercase tracking-[0.18em] text-palatin-dark lg:block">
                    Kamar &amp; Tamu
                </label>
                <div class="relative lg:mt-2">
                    <select
                        id="guests"
                        class="block w-full appearance-none border-0 bg-transparent p-0 pr-6 text-xs font-medium text-palatin-text-dark focus:outline-none focus:ring-0 sm:text-sm lg:text-base"
                    >
                        <option value="1">1 Kamar, 1 Dewasa</option>
                        <option value="2" selected>1 Kamar, 2 Dewasa</option>
                        <option value="3">1 Kamar, 3 Dewasa</option>
                        <option value="4">1 Kamar, 4 Dewasa</option>
                    </select>
                    <svg class="pointer-events-none absolute right-0 top-1/2 h-4 w-4 -translate-y-1/2 text-palatin-text-dark"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M6 9l6 6 6-6"/>
                    </svg>
                </div>
            </div>

            {{-- Tombol --}}
            <button
                type="submit"
                class="col-start-2 row-span-2 row-start-1 rounded-full bg-palatin-button-light px-4 py-2 text-xs font-bold text-white transition hover:bg-palatin-button-dark sm:text-sm lg:col-start-auto lg:row-span-1 lg:row-start-auto lg:px-8 lg:py-3 lg:text-base"
            >
                <span class="lg:hidden">Cek</span>
                <span class="hidden lg:inline">Cek Ketersediaan</span>
            </button>
        </form>

        <p id="availability-summary"
        class="hidden border-t border-palatin/35 bg-palatin-bg-elevated px-6 py-2.5 text-xs text-neutral-300"></p>
    </section>

    {{-- About Section --}}
    <section id="tentang" class="relative z-10 bg-palatin-bg-light">
        <div class="mx-auto max-w-6xl px-5 py-20 sm:px-8 lg:py-24">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <div class="mb-5 h-[2px] w-12 bg-palatin"></div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin-dark">
                    Tentang {{ config('app.name', 'Flips Hotel') }}
                </p>
                <h2 class="mt-3 text-3xl font-light leading-snug text-palatin-text-dark sm:text-4xl">
                    Kenyamanan Minimalis dengan Sentuhan Hangat
                </h2>
                <p class="mt-5 text-sm leading-relaxed text-neutral-600 sm:text-[15px]">
                    {{ config('app.name', 'Flips Hotel') }} menghadirkan harmoni antara desain arsitektur kontemporer dan ketenangan ruang istirahat. Setiap kamar dirancang cermat agar Anda dapat beristirahat optimal, bekerja dengan nyaman, dan menikmati layanan hotel secara mudah dari perangkat Anda.
                </p>

                <div class="mt-8 grid grid-cols-3 gap-4 border-y border-neutral-200 py-6">
                    <div>
                        <p class="text-2xl font-light text-palatin-text-dark sm:text-3xl">45+</p>
                        <p class="mt-1 text-xs text-neutral-500">Kamar &amp; Suite</p>
                    </div>
                    <div>
                        <p class="text-2xl font-light text-palatin-text-dark sm:text-3xl">24/7</p>
                        <p class="mt-1 text-xs text-neutral-500">Layanan Kamar</p>
                    </div>
                    <div>
                        <p class="text-2xl font-light text-palatin-text-dark sm:text-3xl">4.9</p>
                        <p class="mt-1 text-xs text-neutral-500">Rating Tamu</p>
                    </div>
                </div>

                <div class="mt-8">
                    <a href="#kamar"
                       class="inline-block bg-palatin-button-light px-7 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Lihat Tipe Kamar
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="relative p-3 sm:p-4">
                    <div class="pointer-events-none absolute inset-y-0 right-0 left-8 border border-palatin/60"></div>
                    <img
                        src="{{ asset('images/home/room-suite.jpg') }}"
                        alt="Interior Suite {{ config('app.name', 'Flips Hotel') }}"
                        class="relative z-10 aspect-[4/3] w-full object-cover shadow-lg"
                    >
                </div>
            </div>
        </div>
        </div>
    </section>

    {{-- Rooms Section --}}
    <section id="kamar" class="relative z-10 bg-white py-20 lg:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <div class="mx-auto mb-5 h-[2px] w-12 bg-palatin"></div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin-dark">
                    Akomodasi Pilihan
                </p>
                <h2 class="mt-3 text-3xl font-light text-palatin-text-dark sm:text-4xl">
                    Pilihan Kamar &amp; Suite
                </h2>
                <p class="mt-3 text-sm text-neutral-500 sm:text-[15px]">
                    Temukan ruang menginap yang sesuai dengan kebutuhan perjalanan Anda.
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($roomsToDisplay as $room)
                    <article
                        data-room-card
                        data-capacity="{{ $room->capacity }}"
                        data-price="{{ $room->base_price }}"
                        class="group flex flex-col border border-neutral-200 bg-palatin-bg-light transition duration-300 hover:border-palatin hover:shadow-lg"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden bg-neutral-900">
                            <img
                                src="{{ $room->image_url }}"
                                alt="{{ $room->name }}"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            >
                            <div class="absolute left-0 top-5 bg-palatin px-4 py-1.5 text-xs font-medium tracking-wide text-white">
                                Rp {{ number_format($room->base_price, 0, ',', '.') }} / malam
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-baseline justify-between gap-2">
                                <h3 class="text-xl font-normal text-palatin-text-dark">
                                    {{ $room->name }}
                                </h3>
                                <span class="text-xs text-neutral-500">
                                    Maks. {{ $room->capacity }} tamu
                                </span>
                            </div>

                            <p class="mt-3 flex-1 text-sm leading-relaxed text-neutral-600">
                                {{ $room->description }}
                            </p>

                            @if (! empty($room->facility_names))
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($room->facility_names as $facilityName)
                                        <span class="border border-neutral-300/80 bg-white px-2.5 py-1 text-[11px] text-neutral-600">
                                            {{ $facilityName }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <p data-stay-estimate class="mt-4 hidden border-l-2 border-palatin pl-2.5 text-xs font-medium text-palatin-text-dark"></p>

                            <div class="mt-6 pt-4 border-t border-neutral-200/80">
                                <a href="{{ auth()->check() && Route::has(auth()->user()->dashboardRouteName()) ? route(auth()->user()->dashboardRouteName()) : route('login') }}"
                                   class="block w-full bg-palatin-bg-elevated py-2.5 text-center text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-light">
                                    Pesan Kamar
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Facilities Dark Band --}}
    <section id="fasilitas" class="relative z-10 border-y border-palatin/30 bg-palatin-bg-elevated py-20 text-white lg:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <div class="mx-auto mb-5 h-[2px] w-12 bg-palatin"></div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin">
                    Layanan &amp; Kenyamanan
                </p>
                <h2 class="mt-3 text-3xl font-light text-white sm:text-4xl">
                    Fasilitas Unggulan
                </h2>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @if ($facilities->isNotEmpty())
                    @foreach ($facilities->take(8) as $facility)
                        <div class="border border-white/10 bg-white/[0.03] p-6 transition hover:border-palatin/60">
                            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center border border-palatin/50 text-palatin">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </div>
                            <h3 class="text-base font-medium text-white">{{ $facility->name }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-neutral-400">
                                Tersedia untuk menunjang kenyamanan selama Anda menginap di {{ config('app.name', 'Flips Hotel') }}.
                            </p>
                        </div>
                    @endforeach
                @else
                    @foreach ($fallbackFacilities as $index => $item)
                        <div class="border border-white/10 bg-white/[0.03] p-6 transition hover:border-palatin/60">
                            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center border border-palatin/50 text-palatin">
                                @if ($index === 0)
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 17c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M3 13c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M7 9V5a2 2 0 1 1 4 0v4" />
                                    </svg>
                                @elseif ($index === 1)
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v7a3 3 0 0 0 6 0V3M11 3v18M17 3v18m0-12h3" />
                                    </svg>
                                @elseif ($index === 2)
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" />
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                                    </svg>
                                @endif
                            </div>
                            <h3 class="text-base font-medium text-white">{{ $item['name'] }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-neutral-400">
                                {{ $item['desc'] }}
                            </p>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    {{-- Contact & Reservation CTA Strip --}}
    <section id="kontak" class="relative z-10 bg-palatin-bg-light py-20">
        <div class="mx-auto max-w-4xl px-5 text-center sm:px-8">
            <div class="mx-auto mb-5 h-[2px] w-12 bg-palatin"></div>
            <h2 class="text-3xl font-light text-palatin-text-dark sm:text-4xl">
                Siap Menginap di {{ config('app.name', 'Flips Hotel') }}?
            </h2>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-neutral-600 sm:text-[15px]">
                Buat akun tamu sekarang untuk memesan kamar pilihan Anda, memantau status reservasi, dan menikmati penawaran terbaik langsung dari sistem kami.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @guest
                    <a href="{{ route('register') }}"
                       class="bg-palatin-button-light px-8 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Daftar Akun Tamu
                    </a>
                    <a href="{{ route('login') }}"
                       class="border border-palatin-bg-elevated/25 bg-white px-8 py-3.5 text-sm font-medium tracking-wide text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                        Masuk ke Akun
                    </a>
                @else
                    <a href="#kamar"
                       class="bg-palatin-button-light px-8 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Pilih Kamar Sekarang
                    </a>
                @endguest
            </div>
        </div>
    </section>

    {{-- Lokasi --}}
    <section id="lokasi" class="relative z-10 border-t border-palatin/30 bg-palatin-bg-dark py-20 text-white lg:py-24">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 px-5 sm:px-8 lg:grid-cols-12 lg:items-center">
            {{-- Kolom Kiri: Info Lokasi --}}
            <div class="lg:col-span-5">
                <div class="mb-5 h-[2px] w-12 bg-palatin"></div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-palatin">
                    Lokasi Kami
                </p>
                <h2 class="mt-3 text-3xl font-light tracking-wide text-white sm:text-4xl">
                    Menuju {{ config('app.name', 'Flips Hotel') }}
                </h2>

                <div class="mt-6 space-y-2 text-sm leading-relaxed text-neutral-300">
                    <p class="font-medium text-white">{{ config('app.name', 'Flips Hotel') }}</p>
                    <p>Parit Tokaya, Kec. Pontianak Sel., Kota Pontianak, Kalimantan Barat 78115</p>
                    <p>Tel: <a href="tel:+6285281817855" class="underline transition hover:text-white">0852-8181-7855</a></p>
                </div>
            </div>

            {{-- Kolom Kanan: Peta --}}
            <div class="lg:col-span-7">
                <div class="h-[380px] w-full overflow-hidden border border-palatin/40 bg-neutral-800 sm:h-[440px]">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.8157341660626!2d109.31717297447649!3d-0.06523643550940902!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e1d5990c1ed4e5f%3A0x895c21a5be3c6939!2sInstitut%20Teknologi%20%26%20Bisnis%20Sabda%20Setia!5e0!3m2!1sid!2sid!4v1797000544226!5m2!1sid!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            </div>
        </div>
    </section>
    </div>{{-- /#hero-scroll-wrapper --}}
@endsection
    
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('availability-bar');
        const checkInInput = document.getElementById('check_in');
        const checkOutInput = document.getElementById('check_out');
        const guestsInput = document.getElementById('guests');
        const summary = document.getElementById('availability-summary');
        const roomCards = document.querySelectorAll('[data-room-card]');

        if (!form || !checkInInput || !checkOutInput || !guestsInput || !summary) return;

        const formatRupiah = (amount) => 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);

        checkInInput.addEventListener('change', () => {
            if (!checkInInput.value) return;
            const nextDay = new Date(checkInInput.value);
            nextDay.setDate(nextDay.getDate() + 1);
            const minCheckOut = nextDay.toISOString().split('T')[0];
            checkOutInput.min = minCheckOut;
            if (!checkOutInput.value || checkOutInput.value <= checkInInput.value) {
                checkOutInput.value = minCheckOut;
            }
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const checkIn = new Date(checkInInput.value);
            const checkOut = new Date(checkOutInput.value);
            const guests = parseInt(guestsInput.value, 10) || 1;

            if (isNaN(checkIn.getTime()) || isNaN(checkOut.getTime()) || checkOut <= checkIn) {
                summary.textContent = 'Tanggal check-out harus setelah tanggal check-in.';
                summary.classList.remove('hidden');
                return;
            }

            const nights = Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24));
            let matchedCount = 0;

            roomCards.forEach((card) => {
                const capacity = parseInt(card.getAttribute('data-capacity') || '2', 10);
                const price = parseFloat(card.getAttribute('data-price') || '0');
                const estimateEl = card.querySelector('[data-stay-estimate]');
                const matches = capacity >= guests;

                card.classList.toggle('opacity-45', !matches);
                if (matches) {
                    matchedCount++;
                }

                if (estimateEl && price > 0) {
                    estimateEl.textContent = `Estimasi ${nights} malam: ${formatRupiah(price * nights)}`;
                    estimateEl.classList.remove('hidden');
                }
            });

            summary.textContent = `Menampilkan ${matchedCount} tipe kamar yang sesuai untuk ${guests} tamu (${nights} malam).`;
            summary.classList.remove('hidden');

            document.getElementById('kamar')?.scrollIntoView({ behavior: 'smooth' });
        });
    });


    // Efek hero box mengecil perlahan saat halaman di-scroll
    document.addEventListener('DOMContentLoaded', () => {
        const box = document.getElementById('hero-box');
        if (!box) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const MIN_SCALE = 0.8;   // ukuran terkecil (0.8 = 80%)
        const DISTANCE = 0.6;    // efek selesai setelah scroll 60% tinggi hero
        let ticking = false;

        const update = () => {
            const distance = box.parentElement.offsetHeight * DISTANCE;
            const progress = Math.min(Math.max(window.scrollY / distance, 0), 1);
            box.style.transform = `scale(${1 - progress * (1 - MIN_SCALE)})`;
            ticking = false;
        };

        window.addEventListener('scroll', () => {
            if (!ticking) {
                requestAnimationFrame(update);
                ticking = true;
            }
        }, { passive: true });

        window.addEventListener('resize', update);
        update();
    });
</script>
@endpush

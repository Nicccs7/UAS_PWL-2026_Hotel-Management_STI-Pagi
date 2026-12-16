@extends('layouts.main')

@section('title', $roomType->name)

@section('content')
    @php
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $heroImage = $roomType->imageUrl() ?: asset('images/home/room-suite.jpg');
        $bookingUrl = auth()->check() && auth()->user()->isCustomer()
            ? route('customer.bookings.create', [
                'room_type_id' => $roomType->id,
                'check_in' => $checkInDate,
                'check_out' => $checkOutDate,
                'guests' => $guests,
            ])
            : route('login');
    @endphp

    {{-- Breadcrumb Strip --}}
    <div class="border-b border-neutral-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4 text-xs text-neutral-500 sm:px-8">
            <nav class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="transition hover:text-palatin-dark">Beranda</a>
                <span>/</span>
                <a href="{{ route('rooms.index') }}" class="transition hover:text-palatin-dark">Kamar</a>
                <span>/</span>
                <span class="font-medium text-palatin-text-dark">{{ $roomType->name }}</span>
            </nav>
            <a href="{{ route('rooms.index') }}" class="font-medium text-palatin-dark hover:underline">
                &larr; Kembali ke Katalog
            </a>
        </div>
    </div>

    {{-- Main Detail Section --}}
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 lg:py-14">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
            {{-- Left Column: Image, Description, Facilities --}}
            <div class="space-y-8 lg:col-span-7">
                <div class="relative border border-neutral-200 bg-neutral-900">
                    <img
                        src="{{ $heroImage }}"
                        alt="{{ $roomType->name }}"
                        class="aspect-[16/10] w-full object-cover"
                    >
                    <div class="absolute left-0 top-6 bg-palatin px-5 py-2 text-sm font-medium tracking-wide text-white">
                        Rp {{ number_format($roomType->base_price, 0, ',', '.') }} / malam
                    </div>
                </div>

                <div class="border border-neutral-200 bg-white p-6 sm:p-8">
                    <div class="mb-4 h-[2px] w-12 bg-palatin"></div>
                    <h1 class="text-3xl font-light text-palatin-text-dark sm:text-4xl">
                        {{ $roomType->name }}
                    </h1>

                    <div class="mt-4 flex flex-wrap items-center gap-4 border-y border-neutral-100 py-3.5 text-xs text-neutral-600">
                        <span>Kapasitas maksimal: <strong class="text-palatin-text-dark">{{ $roomType->capacity }} tamu</strong></span>
                        <span>&middot;</span>
                        <span>Check-In: <strong class="text-palatin-text-dark">14:00 WIB</strong></span>
                        <span>&middot;</span>
                        <span>Check-Out: <strong class="text-palatin-text-dark">12:00 WIB</strong></span>
                    </div>

                    <div class="mt-6">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Deskripsi Kamar</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-neutral-600 sm:text-[15px]">
                            {{ $roomType->description }}
                        </p>
                    </div>

                    {{-- Facilities --}}
                    <div class="mt-8 border-t border-neutral-100 pt-6">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Fasilitas Termasuk</h2>
                        @if ($roomType->facilities->isNotEmpty())
                            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($roomType->facilities as $facility)
                                    <div class="flex items-center gap-2.5 border border-neutral-200 bg-palatin-bg-light/40 px-3.5 py-2.5 text-sm text-palatin-text-dark">
                                        <svg class="h-4 w-4 shrink-0 text-palatin-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        <span>{{ $facility->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-3 text-sm text-neutral-500">Fasilitas standar hotel bintang lima sudah termasuk dalam paket kamar ini.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Column: Sticky Availability & Booking Card --}}
            <div class="lg:col-span-5">
                <div class="sticky top-28 border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-7 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Cek Ketersediaan</p>
                    <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">
                        Rp {{ number_format($roomType->base_price, 0, ',', '.') }}
                        <span class="text-sm font-normal text-neutral-500">/ malam</span>
                    </h2>

                    {{-- Live Date Re-check Form --}}
                    <form method="GET" action="{{ route('rooms.show', $roomType->slug) }}" class="mt-5 space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="detail_check_in" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                    Check-In
                                </label>
                                <input id="detail_check_in" name="check_in_date" type="date" min="{{ $today }}"
                                       value="{{ $checkInDate }}" required
                                       class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                            </div>
                            <div>
                                <label for="detail_check_out" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                    Check-Out
                                </label>
                                <input id="detail_check_out" name="check_out_date" type="date" min="{{ $tomorrow }}"
                                       value="{{ $checkOutDate }}" required
                                       class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="detail_guests" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                Jumlah Tamu
                            </label>
                            <select id="detail_guests" name="guests"
                                    class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                                @for ($i = 1; $i <= $roomType->capacity; $i++)
                                    <option value="{{ $i }}" @selected($guests === $i)>{{ $i }} Tamu</option>
                                @endfor
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full border border-palatin-bg-elevated py-2.5 text-xs font-semibold uppercase tracking-wider text-palatin-text-dark transition hover:bg-palatin-bg-elevated hover:text-white">
                            Perbarui Ketersediaan
                        </button>
                    </form>

                    {{-- Availability Status Banner --}}
                    <div class="mt-5 border-l-4 px-4 py-3 text-xs {{ $availableCount > 0 ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-rose-600 bg-rose-50 text-rose-900' }}">
                        @if ($availableCount > 0)
                            <strong>Tersedia {{ $availableCount }} unit kamar</strong> untuk tanggal pilihan Anda.
                        @else
                            <strong>Maaf, kamar penuh</strong> pada tanggal yang dipilih. Silakan coba tanggal lain.
                        @endif
                    </div>

                    {{-- Price Breakdown --}}
                    <dl class="mt-5 space-y-2 border-y border-neutral-100 py-4 text-sm">
                        <div class="flex justify-between text-neutral-600">
                            <dt>Rp {{ number_format($roomType->base_price, 0, ',', '.') }} &times; {{ $totalNights }} malam</dt>
                            <dd class="font-medium text-palatin-text-dark">Rp {{ number_format($estimatedSubtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between pt-1 text-base font-semibold text-palatin-text-dark">
                            <dt>Estimasi Total</dt>
                            <dd class="text-palatin-dark">Rp {{ number_format($estimatedSubtotal, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    {{-- Primary Booking CTA --}}
                    <div class="mt-5 space-y-2.5">
                        @if ($availableCount > 0)
                            <a href="{{ $bookingUrl }}"
                               class="block w-full bg-palatin-button-light py-3.5 text-center text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                                {{ auth()->check() && auth()->user()->isCustomer() ? 'Pesan Kamar Ini' : 'Masuk untuk Memesan' }}
                            </a>
                            @guest
                                <p class="text-center text-xs text-neutral-500">
                                    Belum punya akun?
                                    <a href="{{ route('register') }}" class="font-medium text-palatin-dark hover:underline">Daftar tamu baru</a>
                                </p>
                            @endguest
                        @else
                            <button type="button" disabled
                                    class="w-full cursor-not-allowed bg-neutral-200 py-3.5 text-sm font-medium text-neutral-500">
                                Tidak Tersedia pada Tanggal Ini
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Other Room Types --}}
        @if ($otherRoomTypes->isNotEmpty())
            <div class="mt-16 border-t border-neutral-200 pt-12">
                <div class="mb-8 flex items-end justify-between">
                    <div>
                        <div class="mb-3 h-[2px] w-10 bg-palatin"></div>
                        <h2 class="text-2xl font-light text-palatin-text-dark">Tipe Kamar Lainnya</h2>
                    </div>
                    <a href="{{ route('rooms.index') }}" class="text-xs font-semibold uppercase tracking-wider text-palatin-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach ($otherRoomTypes as $other)
                        <a href="{{ route('rooms.show', ['slug' => $other->slug, 'check_in_date' => $checkInDate, 'check_out_date' => $checkOutDate]) }}"
                           class="group block border border-neutral-200 bg-white transition hover:border-palatin hover:shadow-md">
                            <div class="relative aspect-[4/3] overflow-hidden bg-neutral-900">
                                <img
                                    src="{{ $other->imageUrl() ?: asset('images/home/room-deluxe.jpg') }}"
                                    alt="{{ $other->name }}"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                >
                                <span class="absolute left-0 top-4 bg-palatin px-3 py-1 text-xs font-medium text-white">
                                    Rp {{ number_format($other->base_price, 0, ',', '.') }}/mlm
                                </span>
                            </div>
                            <div class="p-5">
                                <h3 class="text-lg font-normal text-palatin-text-dark group-hover:text-palatin-dark">{{ $other->name }}</h3>
                                <p class="mt-1 text-xs text-neutral-500">Maks. {{ $other->capacity }} tamu</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection

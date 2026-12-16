@extends('layouts.main')

@section('title', 'Daftar Kamar')

@section('content')
    @php
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $defaultImages = [
            asset('images/home/room-deluxe.jpg'),
            asset('images/home/room-suite.jpg'),
            asset('images/home/hero-resort.jpg'),
        ];
    @endphp

    {{-- Header Banner --}}
    <section class="relative overflow-hidden border-b border-palatin/35 bg-palatin-bg-dark py-16 text-white">
        <div class="mx-auto max-w-6xl px-5 text-center sm:px-8">
            <div class="mx-auto mb-4 h-[2px] w-12 bg-palatin"></div>
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-palatin">
                Akomodasi {{ config('app.name', 'Flips Hotel') }}
            </p>
            <h1 class="mt-3 text-3xl font-light tracking-wide text-white sm:text-4xl lg:text-5xl">
                Pilihan Kamar &amp; Suite
            </h1>
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-neutral-400">
                Cari ketersediaan tipe kamar secara langsung sesuai tanggal menginap, jumlah tamu, anggaran, dan fasilitas pilihan Anda.
            </p>
        </div>
    </section>

    {{-- Filter & Availability Form --}}
    <section class="mx-auto max-w-6xl px-5 pt-8 sm:px-8">
        <form method="GET" action="{{ route('rooms.index') }}"
              class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-5 shadow-xs sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-2">
                    <label for="check_in_date" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Check-In
                    </label>
                    <input
                        id="check_in_date"
                        name="check_in_date"
                        type="date"
                        min="{{ $today }}"
                        value="{{ old('check_in_date', $checkInDate) }}"
                        class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="check_out_date" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Check-Out
                    </label>
                    <input
                        id="check_out_date"
                        name="check_out_date"
                        type="date"
                        min="{{ $tomorrow }}"
                        value="{{ old('check_out_date', $checkOutDate) }}"
                        class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="guests" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Jumlah Tamu
                    </label>
                    <select id="guests" name="guests"
                            class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                        <option value="">Semua Kapasitas</option>
                        @foreach ([1, 2, 3, 4, 6] as $num)
                            <option value="{{ $num }}" @selected((string) ($filters['guests'] ?? '') === (string) $num)>
                                Minimal {{ $num }} Tamu
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="max_price" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Harga Maks / Malam
                    </label>
                    <input
                        id="max_price"
                        name="max_price"
                        type="number"
                        step="50000"
                        min="0"
                        value="{{ $filters['max_price'] ?? '' }}"
                        placeholder="Contoh: 1500000"
                        class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="facility_id" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Fasilitas
                    </label>
                    <select id="facility_id" name="facility_id"
                            class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                        <option value="">Semua Fasilitas</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected((string) ($filters['facility_id'] ?? '') === (string) $facility->id)>
                                {{ $facility->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="sort" class="block text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        Urutkan
                    </label>
                    <select id="sort" name="sort"
                            class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                        <option value="price_asc" @selected(($filters['sort'] ?? 'price_asc') === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga Tertinggi</option>
                        <option value="capacity_desc" @selected(($filters['sort'] ?? '') === 'capacity_desc')>Kapasitas Terbesar</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-neutral-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex-1 max-w-md">
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Cari nama tipe kamar atau kata kunci..."
                        class="w-full border border-neutral-300 bg-palatin-bg-light/50 px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
                    >
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="bg-palatin-button-light px-6 py-2 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Cari Kamar
                    </button>
                    @if (request()->query())
                        <a href="{{ route('rooms.index') }}"
                           class="border border-neutral-300 px-4 py-2 text-sm text-neutral-600 transition hover:border-palatin hover:text-palatin-text-dark">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-4 border-l-4 border-rose-500 bg-rose-50 px-4 py-2.5 text-xs text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif
        </form>
    </section>

    {{-- Result Info & Catalog Grid --}}
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 lg:py-12">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 text-sm text-neutral-600">
            <p>
                Menampilkan <strong class="text-palatin-text-dark">{{ $roomTypes->count() }}</strong> tipe kamar untuk periode
                <strong class="text-palatin-text-dark">{{ \Carbon\Carbon::parse($checkInDate)->translatedFormat('d M Y') }}</strong>
                &ndash;
                <strong class="text-palatin-text-dark">{{ \Carbon\Carbon::parse($checkOutDate)->translatedFormat('d M Y') }}</strong>
                ({{ $totalNights }} malam).
            </p>
        </div>

        @if ($roomTypes->isNotEmpty())
            <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($roomTypes as $index => $roomType)
                    @php
                        $availableCount = (int) ($roomType->available_rooms_count ?? 0);
                        $imageUrl = $roomType->imageUrl() ?: $defaultImages[$index % count($defaultImages)];
                        $estimatedTotal = (float) $roomType->base_price * $totalNights;
                        $bookingUrl = auth()->check() && auth()->user()->isCustomer()
                            ? route('customer.bookings.create', [
                                'room_type_id' => $roomType->id,
                                'check_in' => $checkInDate,
                                'check_out' => $checkOutDate,
                                'guests' => $guests,
                            ])
                            : route('login');
                    @endphp
                    <article class="group flex flex-col border border-neutral-200 bg-white transition duration-300 hover:border-palatin hover:shadow-lg">
                        <a href="{{ route('rooms.show', ['slug' => $roomType->slug, 'check_in_date' => $checkInDate, 'check_out_date' => $checkOutDate, 'guests' => $guests]) }}"
                           class="relative block aspect-[4/3] overflow-hidden bg-neutral-900">
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $roomType->name }}"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            >
                            <div class="absolute left-0 top-5 bg-palatin px-4 py-1.5 text-xs font-medium tracking-wide text-white">
                                Rp {{ number_format($roomType->base_price, 0, ',', '.') }} / malam
                            </div>
                            <div class="absolute right-3 top-5 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider {{ $availableCount > 0 ? 'bg-emerald-700/90 text-white' : 'bg-rose-700/90 text-white' }}">
                                {{ $availableCount > 0 ? "Tersedia {$availableCount}" : 'Penuh' }}
                            </div>
                        </a>

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-baseline justify-between gap-2">
                                <h2 class="text-xl font-normal text-palatin-text-dark">
                                    <a href="{{ route('rooms.show', ['slug' => $roomType->slug, 'check_in_date' => $checkInDate, 'check_out_date' => $checkOutDate, 'guests' => $guests]) }}"
                                       class="transition hover:text-palatin-dark">
                                        {{ $roomType->name }}
                                    </a>
                                </h2>
                                <span class="text-xs text-neutral-500">Maks. {{ $roomType->capacity }} tamu</span>
                            </div>

                            <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-neutral-600">
                                {{ $roomType->description }}
                            </p>

                            @if ($roomType->facilities->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($roomType->facilities->take(4) as $facility)
                                        <span class="border border-neutral-200 bg-palatin-bg-light/50 px-2.5 py-1 text-[11px] text-neutral-700">
                                            {{ $facility->name }}
                                        </span>
                                    @endforeach
                                    @if ($roomType->facilities->count() > 4)
                                        <span class="px-1.5 py-1 text-[11px] text-neutral-400">
                                            +{{ $roomType->facilities->count() - 4 }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="mt-4 border-l-2 border-palatin pl-2.5 text-xs text-neutral-600">
                                Estimasi {{ $totalNights }} malam:
                                <strong class="text-palatin-text-dark">Rp {{ number_format($estimatedTotal, 0, ',', '.') }}</strong>
                            </div>

                            <div class="mt-6 grid grid-cols-2 gap-2.5 border-t border-neutral-100 pt-4">
                                <a href="{{ route('rooms.show', ['slug' => $roomType->slug, 'check_in_date' => $checkInDate, 'check_out_date' => $checkOutDate, 'guests' => $guests]) }}"
                                   class="border border-neutral-300 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                                    Detail
                                </a>

                                @if ($availableCount > 0)
                                    <a href="{{ $bookingUrl }}"
                                       class="bg-palatin-bg-elevated py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-palatin-button-light">
                                        Pesan
                                    </a>
                                @else
                                    <span class="cursor-not-allowed bg-neutral-200 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                        Habis
                                    </span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="border border-neutral-200 bg-white px-6 py-16 text-center">
                <p class="text-base font-medium text-palatin-text-dark">Tidak ada tipe kamar yang cocok</p>
                <p class="mt-1.5 text-sm text-neutral-500">
                    Coba ubah filter pencarian, tanggal, atau kapasitas tamu untuk melihat pilihan kamar lainnya.
                </p>
                <a href="{{ route('rooms.index') }}"
                   class="mt-6 inline-block bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Tampilkan Semua Kamar
                </a>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const checkIn = document.getElementById('check_in_date');
        const checkOut = document.getElementById('check_out_date');
        checkIn?.addEventListener('change', () => {
            if (!checkIn.value || !checkOut) return;
            const next = new Date(checkIn.value);
            next.setDate(next.getDate() + 1);
            const minOut = next.toISOString().split('T')[0];
            checkOut.min = minOut;
            if (!checkOut.value || checkOut.value <= checkIn.value) {
                checkOut.value = minOut;
            }
        });
    });
</script>
@endpush
